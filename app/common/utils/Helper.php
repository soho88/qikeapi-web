<?php

declare(strict_types = 1);

namespace app\common\utils;

class Helper
{

    public static function getIp(): string
    {
        return request()->ip();
    }

    public static function getAdminUid(): int|string
    {
        return session('admin.id') ?: 0;
    }

}