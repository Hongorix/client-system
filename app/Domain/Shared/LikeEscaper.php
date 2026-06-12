<?php

declare(strict_types=1);

namespace App\Domain\Shared;

final class LikeEscaper
{
    public static function escapePrefix(string $value): string
    {
        return strtr($value, [
            '\\' => '\\\\',
            '%' => '\\%',
            '_' => '\\_',
        ]) . '%';
    }
}

