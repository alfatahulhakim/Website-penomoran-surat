<?php

use App\Models\Pengaturan;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Pengaturan::query()->whereKey($key)->value('value') ?? $default;
    }
}
