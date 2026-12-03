<?php

declare(strict_types=1);

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Sanitiza o HTML produzido pelo editor (capítulos e sinopses) para impedir XSS armazenado.
 * Mantém apenas formatação de texto; remove scripts, handlers de eventos, iframes etc.
 */
final class HtmlSanitizer
{
    private static ?HTMLPurifier $purifier = null;

    public static function clean(string $html): string
    {
        return self::purifier()->purify($html);
    }

    private static function purifier(): HTMLPurifier
    {
        if (self::$purifier !== null) {
            return self::$purifier;
        }

        $cacheDir = sys_get_temp_dir() . '/htmlpurifier';
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0700, true);
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('Cache.SerializerPath', $cacheDir);
        $config->set('HTML.Allowed', implode(',', [
            'p[style|class]', 'br', 'hr', 'span[style|class]', 'div[style|class]',
            'b', 'strong', 'i', 'em', 'u', 's', 'strike', 'sub', 'sup', 'blockquote', 'pre', 'code',
            'h1[style]', 'h2[style]', 'h3[style]', 'h4[style]', 'h5[style]', 'h6[style]',
            'ul', 'ol', 'li',
            'a[href|title|target]',
            'img[src|alt|width|height|style]',
            'table[style]', 'thead', 'tbody', 'tr', 'th[colspan|rowspan|style]', 'td[colspan|rowspan|style]',
        ]));
        $config->set('CSS.AllowedProperties', [
            'color', 'background-color', 'font-size', 'font-family', 'font-weight', 'font-style',
            'text-align', 'text-decoration', 'line-height', 'margin-left', 'padding-left', 'width', 'height',
        ]);
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'data' => true]);
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('HTML.TargetNoopener', true);
        $config->set('HTML.TargetNoreferrer', true);
        $config->set('AutoFormat.RemoveEmpty', false);

        return self::$purifier = new HTMLPurifier($config);
    }
}
