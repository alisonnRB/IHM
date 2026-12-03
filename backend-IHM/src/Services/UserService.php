<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Repositories\UserRepository;
use App\Storage\ImageStorage;
use App\Support\I18n;
use App\Support\Validator;

final class UserService
{
    public const SEARCH_PAGE = 20;

    public function __construct(
        private readonly UserRepository $users,
        private readonly ImageStorage $images,
    ) {
    }

    /** @return array<string, mixed> */
    public function profile(int $id): array
    {
        return $this->users->findProfile($id) ?? throw HttpException::notFound('Usuário não encontrado');
    }

    public function requireExists(int $id): void
    {
        if (!$this->users->exists($id)) {
            throw HttpException::notFound('Usuário não encontrado');
        }
    }

    /** @param array<string, mixed>|null $foto */
    public function updateProfile(int $id, string $nome, ?array $foto, string $lang): string
    {
        if ($nome === '' && $foto === null) {
            throw HttpException::unprocessable(I18n::t('nothing_changed', $lang));
        }
        if ($nome !== '') {
            $this->users->updateName($id, Validator::name($nome));
        }
        if ($foto !== null) {
            $nova = $this->images->store(ImageStorage::PERFIL, $foto);
            $antiga = $this->users->findAccount($id)['fotoPerfil'] ?? null;
            $this->users->updatePhoto($id, $nova);
            $this->images->delete(ImageStorage::PERFIL, is_string($antiga) ? $antiga : null);
        }

        return I18n::t('profile_updated', $lang);
    }

    /** @param array<array-key, mixed> $selecionados posições na lista de gêneros (base 0) */
    public function updateGenres(int $id, array $selecionados): void
    {
        $this->users->updateGenres($id, array_slice(Validator::genreIds($selecionados, 0), 0, 20));
    }

    /** @return list<array<string, mixed>>|string lista ou 'nao'/'naoM' quando vazia */
    public function search(string $nome, int $offset): array|string
    {
        $users = $this->users->search($nome, self::SEARCH_PAGE, $offset);

        return $users !== [] ? $users : ($offset === 0 ? 'nao' : 'naoM');
    }
}
