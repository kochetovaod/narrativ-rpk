<?php

namespace App\Orchid\Layouts\Settings;

class GeneralSettingsLayout extends AbstractSettingsLayout
{
    protected function settingFields(): array
    {
        return [
            'site_name' => 'string',
            'site_description' => 'text',
            'site_logo' => 'image',
            'site_logo_dark' => 'image',
            'site_logo_mobile' => 'image',
            'favicon_ico' => 'image',
            'favicon_16' => 'image',
            'favicon_32' => 'image',
            'apple_touch_icon' => 'image',
            'android_chrome_192' => 'image',
            'android_chrome_512' => 'image',
            'og_image' => 'image',
            'site_preview' => 'image',
            'bridge1' => 'image',
            'bridge2' => 'image',
            'bridge3' => 'image',
            'bridge4' => 'image',
            'decor1' => 'image',
            'decor2' => 'image',
            'decor3' => 'image',
            'decor4' => 'image',
            'callback_button_text' => 'string',
            'maintenance_mode' => 'boolean',
            'maintenance_user_id' => 'integer',
            'maintenance_message' => 'text',
        ];
    }

    protected function label(string $key): string
    {
        $labels = [
            'site_name' => 'Название сайта',
            'site_description' => 'Описание сайта',
            'site_logo' => 'Логотип (основной)',
            'site_logo_dark' => 'Логотип для темного фона',
            'site_logo_mobile' => 'Логотип для мобильной версии',
            'favicon_ico' => 'Иконка сайта (ICO)', 'apple_touch_icon' => 'Apple Touch Icon',
            'callback_button_text' => 'Текст кнопки заказа звонка',
            'bridge1' => 'Мост · чертёж', 'bridge2' => 'Мост · идея', 'bridge3' => 'Мост · конструкция', 'bridge4' => 'Мост · реализация',
            'maintenance_mode' => 'Ведутся ремонтные работы — только после входа в админку',
            'maintenance_user_id' => 'Кто видит сайт во время работ',
            'maintenance_message' => 'Сообщение в режиме обслуживания',
        ];

        return $labels[$key] ?? parent::label($key);
    }

    protected function options(string $key): array
    {
        return match ($key) {
            'maintenance_user_id' => [0 => 'Все вошедшие в админку'] + \App\Models\User::with('roles')
                ->orderBy('name')->get()
                ->filter(fn ($user) => $user->hasAccess('platform.index'))
                ->mapWithKeys(fn ($user) => [$user->id => $user->name.' ('.$user->email.')'])
                ->all(),
            default => [],
        };
    }
}
