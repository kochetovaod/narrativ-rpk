<?php

namespace App\Orchid\Layouts\Settings;

use App\Enums\SettingGroup;
use App\Enums\SettingType;

class PublicSettingsLayout
{
    public const MODES = [
        'bridge' => 'Мост с подписями',
        'image' => 'Одна картинка',
        'gallery' => 'Слайдер без подписей',
        'captions' => 'Слайдер с подписями',
        'svg' => 'SVG-анимация',
        'video' => 'Видеофайл',
        'frame' => 'Встроенная страница (iframe)',
    ];

    public static function screen(string $key): string
    {
        return match (true) {
            str_starts_with($key, 'hero_'), in_array($key, ['bridge1', 'bridge2', 'bridge3', 'bridge4']) => 'platform.cover',
            $key === 'calc_enabled', str_starts_with($key, 'rate_') => 'platform.calculator',
            in_array($key, ['primerka_enabled', 'facade_image']) => 'platform.fitting',
            default => 'platform.settings',
        };
    }

    public static function definitions(): array
    {
        $items = [
            'hero_mode' => ['Режим обложки главной', SettingType::STRING, self::MODES],
            'hero_slides' => ['Слайды для главной (вместо показателей на странице компании)', SettingType::JSON],
            'hero_image' => ['Статичная картинка или обложка видео', SettingType::IMAGE],
            'hero_alt' => ['Описание обложки для посетителей и поисковых систем', SettingType::STRING],
            'hero_video' => ['Видео MP4 или WebM', SettingType::IMAGE],
            'hero_svg' => ['Код SVG с xmlns, до 60 КБ, без скриптов. Поддерживаются анимации SVG.', SettingType::TEXT],
            'hero_frame' => ['HTTPS-адрес для iframe', SettingType::STRING],
            'hero_label' => ['Надпись над заголовками слайдов', SettingType::STRING],
            'hero_link_text' => ['Текст ссылки под слайдами', SettingType::STRING],
            'hero_link_url' => ['Адрес ссылки, например /catalog или #products', SettingType::STRING],
            'calc_enabled' => ['Открыть калькулятор посетителям', SettingType::BOOLEAN],
            'primerka_enabled' => ['Открыть примерочную посетителям', SettingType::BOOLEAN],
            'rate_letters' => ['Объёмные буквы, ₽ за 1 см высоты одной буквы', SettingType::INTEGER],
            'rate_box' => ['Световой короб, ₽ за м²', SettingType::INTEGER],
            'rate_neon' => ['Неон, ₽ за погонный метр', SettingType::INTEGER],
            'rate_install' => ['Монтаж, ₽ за заказ', SettingType::INTEGER],
            'facade_image' => ['Фасад для примерочной', SettingType::IMAGE],
            'traffic_enabled' => ['Учитывать посещения и заявки в статистике', SettingType::BOOLEAN],
        ];
        foreach ($items as $key => [$title, $type]) {
            $fields[$key] = ['label' => $title, 'type' => $type, 'options' => $items[$key][2] ?? [],
                'group' => SettingGroup::GENERAL, 'tab' => 'Статистика'];
        }

        return $fields;
    }
}
