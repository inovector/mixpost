<?php

namespace Inovector\Mixpost\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class RecoveryCode
{
    public static function generate(): string
    {
        return Str::random(10).'-'.Str::random(10);
    }

    public static function generateMany(int $count = 8): array
    {
        return Collection::times($count, fn () => self::generate())->all();
    }
}
