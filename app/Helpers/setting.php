<?php

if (! function_exists('setting')) {
    function setting(string $key, $default = null): mixed
    {
        return app(\App\Services\SettingsService::class)->get($key, $default);
    }
}

function ui_value(string $key, ?string $default = null): ?string
{
    $page = request()->route()?->getName() ?? '';
    $local = \App\Services\InterfaceCatalog::key($page, $key);

    return setting($local) ?? ($local === $key ? $default : setting($key, $default));
}

function ui_text(string $original): string
{
    return ui_value('ui_text_'.sha1($original), $original);
}

function ui_icon(?string $name): ?string
{
    $code = ui_value('ui_svg_'.$name);

    return $code ? \App\Services\SvgImage::url($code) : null;
}
