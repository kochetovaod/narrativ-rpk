<?php

namespace App\Orchid\Layouts\Settings;

class ContactsSettingsLayout extends AbstractSettingsLayout
{
    protected function settingFields(): array
    {
        return [
            'company_requisites_file' => 'image',
            'company_legal_address' => 'text',
            'contact_phone' => 'string',
            'contact_phone_2' => 'string',
            'contact_email' => 'string',
            'contact_address' => 'text',
            'map_latitude' => 'string',
            'map_longitude' => 'string',
            'map_zoom' => 'integer',
            'map_placemark_title' => 'string',
            'map_placemark_body' => 'text',
            'map_api_key_yandex' => 'string',
            'map_api_key_google' => 'string',
            'working_hours' => 'string',
            'contact_address_note' => 'string',
            'contact_phone_note' => 'string',
            'contact_email_note' => 'string',
            'working_hours_mon_fri' => 'string',
            'working_hours_sat' => 'string',
            'working_hours_sun' => 'string',
            'how_to_get_text' => 'text',
            'company_name' => 'string',
            'company_inn' => 'string',
            'company_kpp' => 'string',
            'company_ogrn' => 'string',
            'company_bank_account' => 'string',
            'company_bank_name' => 'string',
            'company_bank_bik' => 'string',
            'company_correspondent_account' => 'string',
            'company_card_file' => 'image',
        ];
    }

    protected function label(string $key): string
    {
        $labels = [
            'company_requisites_file' => 'Реквизиты (PDF)',
            'company_legal_address' => 'Юридический адрес',
            'contact_address_note' => 'Примечание к адресу',
            'contact_phone_note' => 'Примечание к телефону',
            'contact_email_note' => 'Примечание к почте',
            'working_hours_mon_fri' => 'Часы работы в будни',
            'working_hours_sat' => 'Суббота',
            'working_hours_sun' => 'Воскресенье',
            'how_to_get_text' => 'Как добраться',
            'company_name' => 'Название компании',
            'company_inn' => 'ИНН',
            'company_kpp' => 'КПП',
            'company_ogrn' => 'ОГРН',
            'company_bank_account' => 'Расчётный счёт',
            'company_bank_name' => 'Банк',
            'company_bank_bik' => 'БИК',
            'company_correspondent_account' => 'Корреспондентский счёт',
            'company_card_file' => 'Карточка компании (.vcf)',
            'contact_phone' => 'Основной телефон',
            'contact_phone_2' => 'Дополнительный телефон',
            'contact_email' => 'Email для связи',
            'contact_address' => 'Адрес офиса/производства',
            'map_latitude' => 'Широта для карты',
            'map_longitude' => 'Долгота для карты',
            'map_zoom' => 'Уровень приближения карты',
            'map_placemark_title' => 'Название метки на карте',
            'map_placemark_body' => 'Описание в метке карты',
            'map_api_key_yandex' => 'API ключ для Яндекс.Карт',
            'map_api_key_google' => 'API ключ для Google Maps',
            'working_hours' => 'Режим работы (текстом)',
        ];

        return $labels[$key] ?? parent::label($key);
    }

    protected function options(string $key): array
    {
        return match ($key) {
            'map_zoom' => array_combine(range(1, 20), range(1, 20)),
            default => [],
        };
    }
}
