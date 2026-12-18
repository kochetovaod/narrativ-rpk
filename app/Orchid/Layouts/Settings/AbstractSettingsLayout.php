<?php

namespace App\Orchid\Layouts\Settings;

use App\Enums\SettingType;
use App\Models\Setting;
use Orchid\Screen\Fields\Attach;
use Orchid\Screen\Fields\CheckBox;
use Orchid\Screen\Fields\Cropper;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Fields\Select;
use Orchid\Screen\Fields\TextArea;
use Orchid\Screen\Layouts\Rows;

abstract class AbstractSettingsLayout extends Rows
{
    abstract protected function settingFields(): array;

    public function definitions(): array
    {
        $fields = [];
        foreach ($this->settingFields() as $key => $type) {
            $fields[$key] = [
                'label' => $this->label($key),
                'type' => SettingType::tryFrom($type) ?? SettingType::STRING,
                'options' => $this->options($key),
            ];
        }

        return $fields;
    }

    protected function label(string $key): string
    {
        return ucfirst(str_replace('_', ' ', $key));
    }

    public static function secret(string $key): bool
    {
        return Setting::isSecret($key);
    }

    public static function field(string $key, array $definition)
    {
        $name = 'settings.'.str_replace('.', '__', $key);
        $field = match (true) {
            self::secret($key) => Input::make($name)->type('password')->autocomplete('new-password')->help('Оставьте пустым, чтобы сохранить текущее значение.'),
            $key === 'hero_video' => Attach::make($name)->accept('video/mp4,video/webm')->maxSize(50),
            $key === 'company_requisites_file' => Attach::make($name)->accept('.pdf'),
            $key === 'hero_mode' => Select::make($name)->options($definition['options'])->help('Выберите режим и настройте его на соседней вкладке. Для исходного моста используются четыре отдельных изображения.'),
            $key === 'company_card_file' => Attach::make($name)->accept('.vcf'),
            ! empty($definition['options']) => Select::make($name)->options($definition['options']),
            $definition['type'] === SettingType::BOOLEAN => CheckBox::make($name)->sendTrueOrFalse(),
            $definition['type'] === SettingType::COLOR => Input::make($name)->type('color'),
            $definition['type'] === SettingType::IMAGE => Cropper::make($name)->targetId(),
            $definition['type'] === SettingType::INTEGER => Input::make($name)->type('number'),
            in_array($definition['type'], [SettingType::TEXT, SettingType::JSON], true) => TextArea::make($name)->rows(3),
            default => Input::make($name),
        };

        return $field->title($definition['label']);
    }

    protected function fields(): iterable
    {
        foreach ($this->definitions() as $key => $definition) {
            yield self::field($key, $definition);
        }
    }

    protected function options(string $key): array
    {
        return [];
    }
}
