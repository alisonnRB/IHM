<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Repositories\PollRepository;
use App\Repositories\PostRepository;

/**
 * Publicações do feed (texto, livro vinculado e enquete opcional).
 */
final class PostService
{
    public const PAGE_SIZE = 20;

    public function __construct(
        private readonly Database $database,
        private readonly PostRepository $posts,
        private readonly PollRepository $polls,
        private readonly BookService $books,
        private readonly FollowService $follows,
    ) {
    }

    /**
     * @param array<array-key, mixed> $opcoesEnquete até 4 opções {"0".."3": texto}
     */
    public function create(int $userId, string $texto, int $refLivro, string $tituloEnquete, array $opcoesEnquete): int
    {
        // Livro vinculado (opcional): precisa existir e ser visível ao autor
        if ($refLivro > 0) {
            $this->books->requireReadable($refLivro, $userId);
        } else {
            $refLivro = 0;
        }

        $opcoes = [];
        foreach ($opcoesEnquete as $chave => $opcao) {
            if (in_array((string) $chave, ['0', '1', '2', '3'], true) && is_string($opcao)) {
                $opcoes[(string) $chave] = mb_substr(trim(strip_tags($opcao)), 0, 100);
            }
        }
        $temEnquete = array_filter($opcoes, static fn (string $o): bool => $o !== '') !== [];

        if ($texto === '' && !$temEnquete && $refLivro === 0) {
            throw HttpException::unprocessable('A publicação está vazia');
        }

        return $this->database->transaction(function () use ($userId, $texto, $refLivro, $temEnquete, $tituloEnquete, $opcoes): int {
            $idEnquete = $temEnquete ? $this->polls->create($tituloEnquete, $opcoes) : 0;

            return $this->posts->create($userId, $texto, $refLivro, $idEnquete);
        });
    }

    public function delete(int $postId, int $userId): void
    {
        $post = $this->posts->find($postId) ?? throw HttpException::notFound('Publicação não encontrada');
        if ((int) $post['user_id'] !== $userId) {
            throw HttpException::forbidden();
        }

        $this->database->transaction(function () use ($postId, $post): void {
            $this->posts->delete($postId);
            if ((int) $post['enquete'] !== 0) {
                $this->polls->deleteMany([(int) $post['enquete']]);
            }
        });
    }

    /** Publicações de quem o usuário segue + as dele mesmo. @return list<array<string, mixed>>|string */
    public function followingFeed(int $userId, int $offset): array|string
    {
        return $this->page([$userId, ...$this->follows->followingIds($userId)], $offset);
    }

    /** @return list<array<string, mixed>>|string */
    public function globalFeed(int $offset): array|string
    {
        return $this->page(null, $offset);
    }

    /** @return list<array<string, mixed>>|string */
    public function byAuthor(int $authorId, int $offset): array|string
    {
        return $this->page([$authorId], $offset);
    }

    /**
     * @param list<int>|null $autores
     * @return list<array<string, mixed>>|string 'nao' quando vazio
     */
    private function page(?array $autores, int $offset): array|string
    {
        $posts = $this->posts->page($autores, self::PAGE_SIZE, $offset);

        return $posts === [] ? 'nao' : $this->hydrate($posts);
    }

    /**
     * Anexa autor, livro e enquete em poucas queries (sem N+1).
     * Formato esperado pelo frontend: infos_user, infos_link e enquete como arrays.
     *
     * @param list<array<string, mixed>> $posts
     * @return list<array<string, mixed>>
     */
    private function hydrate(array $posts): array
    {
        $users = $this->posts->usersByIds(array_column($posts, 'user_id'));
        $books = $this->posts->booksByIds(array_column($posts, 'ref_livro'));
        $polls = $this->posts->pollsByIds(array_column($posts, 'enquete'));

        foreach ($posts as &$post) {
            $post['infos_user'] = isset($users[$post['user_id']]) ? [$users[$post['user_id']]] : [];
            if ((int) $post['ref_livro'] !== 0) {
                $post['infos_link'] = isset($books[$post['ref_livro']]) ? [$books[$post['ref_livro']]] : [];
            }
            if ((int) $post['enquete'] !== 0) {
                $post['enquete'] = isset($polls[$post['enquete']]) ? [$polls[$post['enquete']]] : 0;
            }
        }

        return $posts;
    }
}
