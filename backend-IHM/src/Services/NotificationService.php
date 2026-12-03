<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\NotificationRepository;

final class NotificationService
{
    public function __construct(
        private readonly Database $database,
        private readonly NotificationRepository $notifications,
    ) {
    }

    /** Coluna com o autor da ação em cada tipo de notificação. */
    private const ACTOR = [
        'seguidores' => 'user_id',
        'livros-coment' => 'user',
        'coment-coment' => 'user',
        'publi' => 'user',
        'curtidas-livro' => 'id_user',
        'curtidas-coment' => 'id_user',
        'curtidas-publi' => 'id_user',
        'curtidas-Pcoment' => 'id_user',
    ];

    /** Tipos cujo id_ref aponta para um livro. */
    private const BOOK_REF = ['livros-coment', 'curtidas-livro'];

    /**
     * Notificações ainda não vistas, cada uma com "actor" (quem fez a ação: nome, foto e se
     * o usuário já o segue) e, quando houver, "livro" (nome e capa) — sem uma chamada por item.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function unseen(int $userId): array
    {
        $lista = $this->notifications->unseen($userId);

        $pessoas = [];
        $livros = [];
        foreach ($lista as $tipo => $itens) {
            foreach ($itens as $item) {
                if (isset(self::ACTOR[$tipo])) {
                    $pessoas[] = (int) $item[self::ACTOR[$tipo]];
                }
                if ($tipo === 'favoritos') {
                    $livros[] = (int) $item['id_livro'];
                } elseif (in_array($tipo, self::BOOK_REF, true)) {
                    $livros[] = (int) $item['id_ref'];
                }
            }
        }
        $pessoas = $this->notifications->people(array_values(array_unique($pessoas)), $userId);
        $livros = $this->notifications->books(array_values(array_unique($livros)));

        foreach ($lista as $tipo => &$itens) {
            foreach ($itens as &$item) {
                if (isset(self::ACTOR[$tipo])) {
                    $item['actor'] = $pessoas[(int) $item[self::ACTOR[$tipo]]] ?? null;
                }
                $livroId = $tipo === 'favoritos' ? (int) $item['id_livro']
                    : (in_array($tipo, self::BOOK_REF, true) ? (int) $item['id_ref'] : 0);
                if ($livroId > 0) {
                    $item['livro'] = $livros[$livroId] ?? null;
                }
            }
            unset($item);
        }
        unset($itens);

        return $lista;
    }

    public function markSeen(int $userId): void
    {
        $this->database->transaction(fn () => $this->notifications->markSeen($userId));
    }
}
