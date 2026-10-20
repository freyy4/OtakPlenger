<?php

namespace App\Services;

class ModuleRegistry
{
    public static function definition(string $module): array
    {
        return config('kontenpro.modules.'.$module) ?? abort(404);
    }

    public static function model(string $module): string
    {
        return 'App\\Models\\'.self::definition($module)['model'];
    }
}
