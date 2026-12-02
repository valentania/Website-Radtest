<?php

namespace App\Services;

class Mask
{
    public static function secret(?string $v): string
    {
        if ($v === null || $v === '') {
            return '-';
        }
        return '****' . mb_substr($v, -4);
    }
}
