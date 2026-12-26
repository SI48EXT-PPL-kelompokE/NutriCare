<?php

namespace App\Support;

/**
 * Utilitas escape karakter wildcard pada klausa SQL LIKE.
 *
 * Karakter `%`, `_`, dan `\` punya makna khusus di LIKE. Tanpa escape,
 * input pengguna bertindak sebagai wildcard (wildcard injection) sehingga
 * mis. pencarian "%" dapat mencocokkan seluruh baris dan membocorkan data.
 */
class LikeEscaper
{
    /**
     * Escape karakter khusus LIKE menjadi literal.
     *
     * MySQL memakai backslash sebagai karakter escape default, jadi klausa
     * ESCAPE tambahan tidak diperlukan.
     */
    public static function escape(string $value): string
    {
        return str_replace(
            ['\\', '%', '_'],
            ['\\\\', '\%', '\_'],
            $value
        );
    }

    /**
     * Bungkus nilai dengan wildcard %...% setelah di-escape, untuk dipakai
     * pada nilai "LIKE" Query Builder: ->where('kolom', 'like', LikeEscaper::contains($q)).
     */
    public static function contains(string $value): string
    {
        return '%'.self::escape($value).'%';
    }
}
