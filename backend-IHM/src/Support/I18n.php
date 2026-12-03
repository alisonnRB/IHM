<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Mensagens traduzidas devolvidas por alguns endpoints.
 */
final class I18n
{
    private const MESSAGES = [
        'nothing_changed'  => ['PT' => 'não quer mudar nada :/', 'ES' => 'No quieres cambiar nada :/', 'EN' => "Don't want to change anything :/"],
        'profile_updated'  => ['PT' => 'Dados atualizados com sucesso.', 'ES' => 'Datos actualizados con éxito.', 'EN' => 'Data updated successfully.'],
    ];

    public static function t(string $key, string $lang): string
    {
        return self::MESSAGES[$key][$lang] ?? self::MESSAGES[$key]['PT'] ?? $key;
    }
}
