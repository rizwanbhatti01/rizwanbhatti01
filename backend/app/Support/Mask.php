<?php

namespace App\Support;

final class Mask
{
    public static function value(?string $v, int $keep = 4): ?string
    {
        if ($v === null || $v === '') return $v;
        $len = strlen($v);
        return $len <= $keep ? str_repeat('•', $len) : str_repeat('•', $len - $keep) . substr($v, -$keep);
    }
}
