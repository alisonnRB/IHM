<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Repositories\AccountRepository;
use App\Repositories\BookRepository;
use App\Repositories\CommentRepository;
use App\Repositories\FavoriteRepository;
use App\Repositories\FollowRepository;
use App\Repositories\LikeRepository;
use App\Repositories\PollRepository;
use App\Repositories\PostRepository;
use App\Repositories\UserRepository;
use App\Storage\ChapterStorage;
use App\Storage\ImageStorage;
use App\Auth\KeycloakAdmin;

/**
 * Exclusão completa de uma conta: dados em transação, contadores de terceiros
 * recalculados e arquivos removidos somente após o commit.
 */
final class AccountService
{
    /** Segundos desde o último login para permitir excluir a conta. */
    private const REAUTH_MAX_AGE = 600;

    public function __construct(
        private readonly Database $database,
        private readonly AccountRepository $accounts,
        private readonly UserRepository $users,
        private readonly BookRepository $books,
        private readonly PostRepository $posts,
        private readonly PollRepository $polls,
        private readonly LikeRepository $likes,
        private readonly CommentRepository $comments,
        private readonly FavoriteRepository $favorites,
        private readonly FollowRepository $follows,
        private readonly ChapterStorage $chapters,
        private readonly ImageStorage $images,
        private readonly KeycloakAdmin $keycloak,
    ) {
    }

    /**
     * Exclui a conta no provedor OIDC e todos os dados locais.
     * Exige autenticação recente (claim auth_time): o frontend refaz o login com max_age=0.
     *
     * @param array<string, mixed> $claims
     */
    public function delete(int $userId, array $claims): void
    {
        $authTime = (int) ($claims['auth_time'] ?? 0);
        if ($authTime < time() - self::REAUTH_MAX_AGE) {
            throw HttpException::forbidden('reauth_required');
        }

        $conta = $this->users->findAccount($userId) ?? throw HttpException::unauthorized();
        // Primeiro no provedor: se falhar, nada é apagado e o usuário pode tentar de novo
        $this->keycloak->deleteUser((string) $conta['oidc_sub']);
        $this->deleteLocalData($userId, (string) $conta['oidc_sub'], $conta['fotoPerfil']);
    }

    private function deleteLocalData(int $userId, string $sub, ?string $foto): void
    {
        $livros = $this->books->ownedBy($userId);
        $bookIds = array_map('intval', array_column($livros, 'id'));
        $publis = $this->posts->ownedBy($userId);
        $postIds = array_map('intval', array_column($publis, 'id'));
        $pollIds = array_values(array_filter(array_map('intval', array_column($publis, 'enquete'))));

        // Conteúdo de terceiros cujo contador muda com a exclusão
        $livrosCurtidos = $this->likes->likedBookIds($userId);
        $comentsCurtidos = $this->likes->likedCommentIds($userId);
        $livrosFavoritos = $this->favorites->bookIdsOf($userId);
        $seguidos = $this->follows->followingIds($userId);
        $votados = $this->polls->votedPollIds($userId);

        $this->database->transaction(function () use ($userId, $sub, $bookIds, $postIds, $pollIds): void {
            $this->polls->deleteMany($pollIds);
            $this->accounts->deleteEverything($userId, $sub, $bookIds, $postIds);
        });

        $this->database->transaction(function () use ($livrosCurtidos, $livrosFavoritos, $comentsCurtidos, $seguidos, $votados): void {
            foreach ($this->accounts->existing('livro_publi', array_values(array_unique([...$livrosCurtidos, ...$livrosFavoritos]))) as $id) {
                $this->books->recountLikes($id);
                $this->books->recountFavorites($id);
            }
            foreach ($this->accounts->existing('comentarios', $comentsCurtidos) as $id) {
                $this->comments->recountLikes($id);
            }
            foreach ($this->accounts->existing('usuarios', $seguidos) as $id) {
                $this->users->recountFollowers($id);
            }
            foreach ($this->accounts->existing('enquete', $votados) as $id) {
                $this->polls->recount($id);
            }
        });

        foreach ($livros as $livro) {
            $this->chapters->deleteBook((int) $livro['id']);
            $this->images->delete(ImageStorage::CAPAS, $livro['imagem']);
        }
        $this->images->delete(ImageStorage::PERFIL, is_string($foto) ? $foto : null);
    }
}
