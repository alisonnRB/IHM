<?php

declare(strict_types=1);

namespace App\Database;

use App\Core\Database;
use App\Repositories\BookRepository;
use App\Repositories\UserRepository;
use App\Services\BookService;
use App\Services\ChapterService;
use App\Services\ChatService;
use App\Services\CommentService;
use App\Services\FavoriteService;
use App\Services\FollowService;
use App\Services\LikeService;
use App\Services\LocalAuthService;
use App\Services\PollService;
use App\Services\PostService;
use App\Storage\ImageStorage;

/**
 * Popula a rede com dados de demonstração (database/seeders/demo-data.php).
 *
 * Usa os mesmos services da API, então as regras de negócio (sanitização, contadores,
 * permissões) valem para os dados de exemplo. Depois "envelhece" os registros para que
 * o feed pareça ter alguns dias de atividade.
 */
final class DemoSeeder
{
    public const EMAIL_DOMAIN = 'demo.ihm';

    /** @var array<string, int> */
    private array $users = [];
    /** @var array<string, int> */
    private array $books = [];

    public function __construct(
        private readonly Database $database,
        private readonly LocalAuthService $auth,
        private readonly UserRepository $userRepository,
        private readonly BookRepository $bookRepository,
        private readonly ImageStorage $images,
        private readonly BookService $bookService,
        private readonly ChapterService $chapters,
        private readonly PostService $posts,
        private readonly CommentService $comments,
        private readonly LikeService $likes,
        private readonly FavoriteService $favorites,
        private readonly FollowService $follows,
        private readonly PollService $polls,
        private readonly ChatService $chats,
    ) {
    }

    public function alreadySeeded(): bool
    {
        $stmt = $this->database->pdo()->prepare('SELECT 1 FROM usuarios WHERE email LIKE ? LIMIT 1');
        $stmt->execute(['%@' . self::EMAIL_DOMAIN]);

        return $stmt->fetchColumn() !== false;
    }

    /** @param callable(string): void $log */
    public function run(string $dataFile, string $assetsDir, callable $log): void
    {
        /** @var array<string, mixed> $data */
        $data = require $dataFile;

        $log('Criando usuários...');
        $this->seedUsers($data['users'], $data['password'], $assetsDir . '/avatars');

        $log('Seguidores...');
        foreach ($data['follows'] as $quem => $seguidos) {
            foreach ($seguidos as $alvo) {
                $this->follows->toggle($this->user($quem), $this->user($alvo));
            }
        }

        $log('Livros e capítulos...');
        $this->seedBooks($data['books'], $assetsDir . '/covers');

        $log('Publicações, enquetes e comentários...');
        $this->seedPosts($data['posts']);
        $this->seedBookComments($data['book_comments'], $data['books']);

        $log('Curtidas, favoritos e visualizações...');
        foreach ($data['book_likes'] as $livro => $quem) {
            foreach ($quem as $u) {
                $this->likes->toggle($this->user($u), 'livro', $this->book($livro), 0);
            }
        }
        foreach ($data['favorites'] as $u => $livros) {
            foreach ($livros as $livro) {
                $this->favorites->toggle($this->user($u), $this->book($livro));
            }
        }
        foreach ($data['views'] as $livro => $visus) {
            $this->exec('UPDATE livro_publi SET visus = ? WHERE id = ?', [$visus, $this->book($livro)]);
        }

        $log('Conversas...');
        foreach ($data['chats'] as [$de, $para, $texto, $h]) {
            $this->chats->store($this->user($de), $this->user($para), $texto, $h > 4);
            $this->exec('UPDATE chats SET tempo = ? WHERE id = LAST_INSERT_ID()', [self::ago($h)]);
        }

        // Notificações antigas já vistas; as das últimas 24 h continuam como novidade
        $ids = implode(',', array_values($this->users));
        $this->exec("UPDATE seguidores SET visu = 1 WHERE user_id IN ({$ids})");
        $this->exec("UPDATE curtidas SET visu = 1 WHERE id_user IN ({$ids})");
        $this->exec("UPDATE favoritos SET visu = 1 WHERE user_id IN ({$ids})");
        $this->exec("UPDATE comentarios SET visu = 1 WHERE user IN ({$ids}) AND tempo < ?", [self::ago(24)]);
    }

    /** @param array<string, array{0: string, 1: string, 2: string, 3: list<int>}> $users */
    private function seedUsers(array $users, string $password, string $avatars): void
    {
        $i = 0;
        foreach ($users as $username => [$nome, $sobrenome, $foto, $generos]) {
            $email = "{$username}@" . self::EMAIL_DOMAIN;
            $sub = $this->auth->createAccount($email, $password, "{$nome} {$sobrenome}");
            $id = $this->userRepository->idBySub($sub) ?? throw new \RuntimeException("Usuário não criado: {$email}");

            $this->userRepository->updatePhoto($id, $this->images->import(ImageStorage::PERFIL, "{$avatars}/{$foto}"));
            $this->userRepository->updateGenres($id, $generos);
            $this->exec('UPDATE usuarios SET criado_em = ? WHERE id = ?', [self::ago(1500 - 40 * $i++), $id]);

            $this->users[$username] = $id;
        }
    }

    /** @param array<string, array<string, mixed>> $books */
    private function seedBooks(array $books, string $covers): void
    {
        foreach ($books as $slug => $b) {
            $autor = $this->user($b['author']);
            $selecao = array_fill_keys(array_map('strval', $b['genres']), true);
            $id = $this->bookService->create($autor, $b['title'], $b['rating'], $selecao, null);
            $this->books[$slug] = $id;

            $this->bookRepository->update($id, ['imagem' => $this->images->import(ImageStorage::CAPAS, "{$covers}/{$b['cover']}")]);
            $this->chapters->save($id, 0, $autor, '', $b['synopsis']);

            $privado = $b['private'] ?? false;
            foreach ($b['chapters'] as $n => [$titulo, $html]) {
                $this->chapters->save($id, $n + 1, $autor, $titulo, $html);
                if (!$privado) {
                    $this->chapters->togglePublished($id, $n + 1, $autor, false);
                }
            }

            $this->bookService->update($id, $autor, [
                'publico' => !$privado,
                'finalizado' => $b['finished'],
                'color' => $b['color'],
                'tags' => $b['tags'],
            ], null);
            $this->bookRepository->update($id, ['tempo' => self::ago($b['h'])]);
        }
    }

    /** @param list<array<string, mixed>> $posts */
    private function seedPosts(array $posts): void
    {
        foreach ($posts as $p) {
            $autor = $this->user($p['author']);
            [$tituloEnquete, $opcoes] = $p['poll'] ?? ['', []];
            $postId = $this->posts->create($autor, $p['text'], isset($p['book']) ? $this->book($p['book']) : 0, $tituloEnquete, $opcoes);
            $this->exec('UPDATE feed_publi SET tempo = ? WHERE id = ?', [self::ago($p['h']), $postId]);

            if (isset($p['poll'])) {
                $stmt = $this->database->pdo()->prepare('SELECT enquete FROM feed_publi WHERE id = ?');
                $stmt->execute([$postId]);
                $pollId = (int) $stmt->fetchColumn();
                foreach ($p['votes'] ?? [] as $u => $opcao) {
                    $this->polls->vote($this->user($u), $pollId, $opcao);
                }
            }
            foreach ($p['likes'] ?? [] as $u) {
                $this->likes->toggle($this->user($u), 'publi', $postId, 0);
            }
            $this->seedComments('publi', $postId, $p['comments'] ?? [], (float) $p['h']);
        }
    }

    /**
     * @param array<string, list<array<int, mixed>>> $comments
     * @param array<string, array<string, mixed>> $books
     */
    private function seedBookComments(array $comments, array $books): void
    {
        foreach ($comments as $livro => $lista) {
            $this->seedComments('livro', $this->book($livro), $lista, (float) $books[$livro]['h']);
        }
    }

    /** @param list<array<int, mixed>> $lista [autor, texto, respostas?] */
    private function seedComments(string $tipo, int $ref, array $lista, float $desdeH): void
    {
        foreach ($lista as $i => $c) {
            // Comentários chegam pouco depois da publicação, sem passar do "agora"
            $h = max(0.1, $desdeH - min($desdeH * 0.8, 0.5 + $i * 1.5));
            $raiz = $this->comments->create($this->user($c[0]), $tipo, $ref, $c[1], null, null);
            $this->exec('UPDATE comentarios SET tempo = ? WHERE id = ?', [self::ago($h), $raiz]);

            foreach ($c[2] ?? [] as $j => [$autor, $texto]) {
                $id = $this->comments->create($this->user($autor), $tipo, $ref, $texto, $raiz, $raiz);
                $this->exec('UPDATE comentarios SET tempo = ? WHERE id = ?', [self::ago(max(0.05, $h - 0.3 * ($j + 1))), $id]);
                // O autor do comentário original costuma curtir a resposta
                $this->likes->toggle($this->user($c[0]), $tipo, $ref, $id);
            }
        }
    }

    private function user(string $username): int
    {
        return $this->users[$username] ?? throw new \RuntimeException("Usuário de demonstração desconhecido: {$username}");
    }

    private function book(string $slug): int
    {
        return $this->books[$slug] ?? throw new \RuntimeException("Livro de demonstração desconhecido: {$slug}");
    }

    private static function ago(float $hours): string
    {
        return date('Y-m-d H:i:s', time() - (int) round($hours * 3600));
    }

    /** @param list<scalar> $params */
    private function exec(string $sql, array $params = []): void
    {
        $this->database->pdo()->prepare($sql)->execute($params);
    }
}
