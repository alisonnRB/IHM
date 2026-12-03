<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;

final class BookRepository extends Repository
{
    /** Campos exibidos em listas/cartões. */
    private const CARD = 'id, user_id, nome, imagem, genero, sinopse, classificacao, curtidas, favoritos, visus';

    /** Colunas que o service pode atualizar (lista branca para o SET dinâmico). */
    private const UPDATABLE = ['tempo', 'publico', 'finalizado', 'nome', 'classificacao', 'tema', 'genero', 'tags', 'imagem'];

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->one(
            'SELECT id, user_id, nome, imagem, genero, texto, sinopse, classificacao, pronto,
                    publico, finalizado, tema, tags, curtidas, favoritos, visus
               FROM livro_publi WHERE id = ?',
            [$id]
        );
    }

    /** @param list<int> $generos */
    public function create(int $userId, string $nome, string $capa, array $generos, string $classificacao): int
    {
        $this->run(
            "INSERT INTO livro_publi (user_id, nome, imagem, tempo, genero, texto, pronto, sinopse, classificacao)
             VALUES (?, ?, ?, NOW(), ?, '{}', '{}', '', ?)",
            [$userId, $nome, $capa, json_encode($generos), $classificacao]
        );

        return $this->lastId();
    }

    /** @param array<string, scalar> $campos */
    public function update(int $id, array $campos): void
    {
        $campos = array_intersect_key($campos, array_flip(self::UPDATABLE));
        if ($campos === []) {
            return;
        }
        $set = implode(', ', array_map(static fn (string $c): string => "{$c} = ?", array_keys($campos)));
        $this->run("UPDATE livro_publi SET {$set} WHERE id = ?", [...array_values($campos), $id]);
    }

    public function updateSynopsis(int $id, string $html): void
    {
        $this->run('UPDATE livro_publi SET sinopse = ? WHERE id = ?', [$html, $id]);
    }

    /**
     * @param array<int, string> $titulos {capitulo: titulo}
     * @param array<int, int>|null $prontos {capitulo: 1|0}
     */
    public function updateChapters(int $id, array $titulos, ?array $prontos = null): void
    {
        $texto = json_encode((object) $titulos, JSON_UNESCAPED_UNICODE);
        if ($prontos === null) {
            $this->run('UPDATE livro_publi SET texto = ? WHERE id = ?', [$texto, $id]);

            return;
        }
        $this->run('UPDATE livro_publi SET texto = ?, pronto = ? WHERE id = ?', [$texto, json_encode((object) $prontos), $id]);
    }

    /** @param array<int, int> $prontos */
    public function updatePublished(int $id, array $prontos): void
    {
        $this->run('UPDATE livro_publi SET pronto = ? WHERE id = ?', [json_encode((object) $prontos), $id]);
    }

    /** Remove o livro e tudo que referencia ele (chamado dentro de transação). */
    public function delete(int $id): void
    {
        $this->run("DELETE FROM comentarios WHERE id_ref = ? AND tipo = 'livro'", [$id]);
        $this->run("DELETE FROM curtidas WHERE id_ref = ? AND tipo = 'livro'", [$id]);
        $this->run('DELETE FROM favoritos WHERE id_livro = ?', [$id]);
        $this->run('DELETE FROM reporte WHERE livro = ?', [$id]);
        $this->run('UPDATE feed_publi SET ref_livro = 0 WHERE ref_livro = ?', [$id]);
        $this->run('DELETE FROM livro_publi WHERE id = ?', [$id]);
    }

    /**
     * Livros de um autor, mais recentes primeiro (um livro recém-criado, ainda sem curtidas,
     * precisa aparecer no topo do perfil e da prévia).
     *
     * @return list<array<string, mixed>>
     */
    public function byAuthor(int $authorId, bool $includePrivate, int $limit, int $offset): array
    {
        return $this->many(
            'SELECT ' . self::CARD . ' FROM livro_publi WHERE user_id = ?' . ($includePrivate ? '' : ' AND publico = 1') .
            " ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}",
            [$authorId]
        );
    }

    /** @return list<array<string, mixed>> */
    public function favoritesOf(int $userId, int $limit): array
    {
        return $this->many(
            'SELECT l.id, l.user_id, l.nome, l.imagem, l.genero, l.sinopse, l.classificacao, l.curtidas, l.favoritos, l.visus
               FROM favoritos f
               JOIN livro_publi l ON l.id = f.id_livro
              WHERE f.user_id = ? AND (l.publico = 1 OR l.user_id = ?)
              ORDER BY f.id DESC
              LIMIT ' . $limit,
            [$userId, $userId]
        );
    }

    /**
     * @param array{nome: string, finalizado: bool, genero: ?int, novo: bool, classificacao: ?string} $filtros
     * @return list<array<string, mixed>>
     */
    public function search(array $filtros, int $limit, int $offset): array
    {
        $where = ['publico = 1'];
        $params = [];

        if ($filtros['nome'] !== '') {
            $like = '%' . addcslashes($filtros['nome'], '%_\\') . '%';
            $where[] = '(nome LIKE ? OR tags LIKE ?)';
            array_push($params, $like, $like);
        }
        if ($filtros['finalizado']) {
            $where[] = 'finalizado = 1';
        }
        if ($filtros['genero'] !== null) {
            $where[] = 'JSON_CONTAINS(genero, ?)';
            $params[] = json_encode($filtros['genero']);
        }
        if ($filtros['novo']) {
            $where[] = 'tempo >= (NOW() - INTERVAL 7 DAY)';
        }
        if ($filtros['classificacao'] !== null) {
            $where[] = 'classificacao = ?';
            $params[] = $filtros['classificacao'];
        }

        return $this->many(
            'SELECT ' . self::CARD . ' FROM livro_publi WHERE ' . implode(' AND ', $where) .
            " ORDER BY curtidas DESC, visus DESC, id DESC LIMIT {$limit} OFFSET {$offset}",
            $params
        );
    }

    /** O autor lendo o próprio livro não infla as visualizações. */
    public function addView(int $id, int $viewerId): void
    {
        $this->run('UPDATE livro_publi SET visus = visus + 1 WHERE id = ? AND publico = 1 AND user_id <> ?', [$id, $viewerId]);
    }

    /** Avisa quem favoritou que há novidades. */
    public function markFavoritesUnseen(int $id, int $exceptUserId): void
    {
        $this->run('UPDATE favoritos SET visu = 0 WHERE id_livro = ? AND user_id <> ?', [$id, $exceptUserId]);
    }

    public function recountLikes(int $id): void
    {
        $this->run(
            "UPDATE livro_publi
                SET curtidas = (SELECT COUNT(*) FROM curtidas WHERE id_ref = ? AND tipo = 'livro' AND coment = 0)
              WHERE id = ?",
            [$id, $id]
        );
    }

    public function recountFavorites(int $id): void
    {
        $this->run(
            'UPDATE livro_publi SET favoritos = (SELECT COUNT(*) FROM favoritos WHERE id_livro = ?) WHERE id = ?',
            [$id, $id]
        );
    }

    /** @return list<array{id: int, imagem: string}> */
    public function ownedBy(int $userId): array
    {
        return $this->many('SELECT id, imagem FROM livro_publi WHERE user_id = ?', [$userId]);
    }
}
