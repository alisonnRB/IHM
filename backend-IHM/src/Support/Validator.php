<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\HttpException;

/**
 * Regras de validação. Lançam HttpException 422 para que a mensagem
 * apareça para o usuário no formulário.
 */
final class Validator
{
    public static function name(string $nome): string
    {
        $nome = trim(preg_replace('/\s+/u', ' ', $nome) ?? '');
        if ($nome === '') {
            throw HttpException::unprocessable('Preencha o campo do Nome');
        }
        if (!preg_match('/^[\p{L}\p{N} ._\-]{2,45}$/u', $nome)) {
            throw HttpException::unprocessable('O nome deve ter de 2 a 45 caracteres (letras, números, espaço, ponto, _ ou -)');
        }

        return $nome;
    }

    /** Título de livro / capítulo: texto simples. */
    public static function title(string $value, int $max = 50): string
    {
        $value = trim(strip_tags($value));
        if ($value === '') {
            throw HttpException::unprocessable('O campo nome é obrigatório.');
        }
        if (mb_strlen($value) > $max) {
            throw HttpException::unprocessable("O nome deve ter no máximo {$max} caracteres.");
        }

        return $value;
    }

    /**
     * Converte {"1": true, "3": false, ...} (seleção de gêneros) em [1, ...].
     *
     * Atenção: gêneros de LIVRO usam o id do gênero (base 1); os gêneros
     * favoritos do USUÁRIO usam a posição na lista (base 0) — convenção do frontend.
     *
     * @param array<array-key, mixed> $selecao
     * @return list<int>
     */
    public static function genreIds(array $selecao, int $min = 1): array
    {
        $ids = [];
        foreach ($selecao as $id => $marcado) {
            if ($marcado === true && filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => 1000]]) !== false) {
                $ids[] = (int) $id;
            }
        }

        return $ids;
    }

    /** Classificação indicativa, nos valores usados pelo frontend. */
    public const CLASSIFICATIONS = ['livre', 'dez', 'doze', 'quatorze', 'dezeseis', 'dezoito'];

    public static function classification(string $value): string
    {
        $value = mb_strtolower(trim($value));

        return in_array($value, self::CLASSIFICATIONS, true) ? $value : 'livre';
    }

    public static function color(string $value): string
    {
        return preg_match('/^#[0-9a-fA-F]{3,8}$|^[a-zA-Z]{1,20}$/', $value) ? $value : '';
    }
}
