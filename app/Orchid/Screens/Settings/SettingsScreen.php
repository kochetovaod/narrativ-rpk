<?php

namespace App\Orchid\Screens\Settings;

use App\Enums\SettingGroup;
use App\Enums\SettingType;
use App\Models\Setting;
use App\Models\Slider;
use App\Orchid\Layouts\Settings\AbstractSettingsLayout;
use App\Orchid\Layouts\Settings\ContactsSettingsLayout;
use App\Orchid\Layouts\Settings\DesignSettingsLayout;
use App\Orchid\Layouts\Settings\EmailSettingsLayout;
use App\Orchid\Layouts\Settings\GeneralSettingsLayout;
use App\Orchid\Layouts\Settings\NotificationsSettingsLayout;
use App\Orchid\Layouts\Settings\SeoSettingsLayout;
use App\Orchid\Layouts\Settings\SocialSettingsLayout;
use App\Orchid\Layouts\Settings\TelegramSettingsLayout;
use App\Orchid\Layouts\Settings\PublicSettingsLayout;
use App\Services\SvgImage;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Screen;
use Orchid\Support\Facades\Layout;
use Orchid\Support\Facades\Toast;

class SettingsScreen extends Screen
{
    public function name(): ?string
    {
        return match (request()->route()->getName()) {
            'platform.cover' => 'Обложка и слайдер',
            'platform.calculator' => 'Калькулятор',
            'platform.fitting' => 'Примерочная',
            default => 'Настройки сайта',
        };
    }

    public function description(): ?string
    {
        return match (request()->route()->getName()) {
            'platform.cover' => 'Выберите, что показывать в верхней части главной страницы.',
            'platform.calculator' => 'Общие тарифы для расчёта и примерочной в рублях. Пустая или нулевая ставка означает «По запросу».',
            'platform.fitting' => 'Фото фасада можно заменить. Если его нет, посетитель увидит демонстрационное здание.',
            default => 'Глобальные настройки проекта',
        };
    }

    public function permission(): array
    {
        return ['platform.settings.manage'];
    }

    private function definitions(): array
    {
        $fields = PublicSettingsLayout::definitions();
        foreach ([
            'general' => GeneralSettingsLayout::class, 'contacts' => ContactsSettingsLayout::class,
            'social' => SocialSettingsLayout::class, 'seo' => SeoSettingsLayout::class,
            'telegram' => TelegramSettingsLayout::class, 'email' => EmailSettingsLayout::class,
            'design' => DesignSettingsLayout::class, 'notifications' => NotificationsSettingsLayout::class,
        ] as $group => $layout) {
            foreach ((new $layout)->definitions() as $key => $definition) {
                $fields[$key] = $definition + ['group' => SettingGroup::from($group)];
            }
        }
        foreach (Setting::all() as $setting) {
            if (str_starts_with($setting->key, 'ui_')) {
                continue;
            }
            $fields[$setting->key] ??= [
                'group' => $setting->group, 'type' => $setting->type,
                'label' => $setting->description ?: $setting->key,
            ];
        }

        return array_filter($fields, fn ($key) => request()->routeIs(PublicSettingsLayout::screen($key)), ARRAY_FILTER_USE_KEY);
    }

    public function query(): array
    {
        $values = [];
        foreach (Setting::all() as $setting) {
            if (request()->routeIs(PublicSettingsLayout::screen($setting->key))
                && ! str_starts_with($setting->key, 'ui_') && ! AbstractSettingsLayout::secret($setting->key)) {
                if ($setting->type === SettingType::IMAGE && ! $setting->typed_value) {
                    continue;
                }
                $values[str_replace('.', '__', $setting->key)] = $setting->type === SettingType::JSON && $setting->key !== 'hero_slides'
                    ? $setting->value : $setting->typed_value;
            }
        }

        if (request()->routeIs('platform.cover')) {
            $selected = array_map('intval', (array) (old('slides_present')
                ? old('settings.hero_slides', []) : ($values['hero_slides'] ?? [])));
            $positions = array_flip($selected);
            $slides = Slider::with(['preview', 'detail'])->orderBy('sort')->orderBy('id')->get()
                ->sortBy(fn (Slider $slide) => $positions[$slide->id] ?? PHP_INT_MAX);
            $published = Slider::forSite()->pluck('id')->all();

            return compact('selected', 'slides', 'published') + ['settings' => $values + ['hero_mode' => 'bridge']];
        }

        return ['settings' => $values + ['traffic_enabled' => true, 'email_notifications_enabled' => true]];
    }

    public function commandBar(): iterable
    {
        return [Button::make('Сохранить')->icon('bs.check-circle')->method('save')];
    }

    public function layout(): array
    {
        if (request()->routeIs('platform.cover')) {
            $fields = $this->definitions();
            $rows = fn (string ...$keys) => Layout::rows(array_map(
                fn ($key) => AbstractSettingsLayout::field($key, $fields[$key]), $keys
            ));

            return [Layout::tabs([
                'Режим и описание' => $rows('hero_mode', 'hero_alt'),
                'Слайды и порядок' => Layout::view('platform.slides'),
                'Подписи и ссылка' => $rows('hero_label', 'hero_link_text', 'hero_link_url'),
                'Исходный мост' => $rows('bridge1', 'bridge2', 'bridge3', 'bridge4'),
                'Фото и видео' => $rows('hero_image', 'hero_video'),
                'SVG и iframe' => $rows('hero_svg', 'hero_frame'),
            ])];
        }
        if (request()->routeIs('platform.calculator', 'platform.fitting')) {
            $rows = [];
            foreach ($this->definitions() as $key => $definition) {
                $rows[] = AbstractSettingsLayout::field($key, $definition);
            }

            return [Layout::rows($rows), Layout::view('platform.tool-links')];
        }

        $tabs = [];
        foreach ($this->definitions() as $key => $definition) {
            $tabs[$definition['tab'] ?? $definition['group']->label()][] = AbstractSettingsLayout::field($key, $definition);
        }

        return [Layout::tabs(array_map(fn ($fields) => Layout::rows($fields), $tabs))];
    }

    public function save(Request $request)
    {
        $fields = $this->definitions();
        $rules = [];
        $keys = [];
        foreach ($fields as $key => $definition) {
            $input = str_replace('.', '__', $key);
            $keys[$input] = $key;
            if ($key === 'hero_slides') {
                $rules['settings.hero_slides'] = ['nullable', 'array', 'max:30'];
                $rules['settings.hero_slides.*'] = ['integer', 'distinct', 'exists:sliders,id,deleted_at,NULL'];
                continue;
            }
            $constraints = ['nullable', ...$definition['type']->validationRules()];
            if (Setting::isSecret($key)) {
                $constraints[] = 'max:4096';
            }
            if (! empty($definition['options'])) {
                $constraints[] = Rule::in(array_keys($definition['options']));
            }
            if (in_array($key, ['contact_email', 'email_admin', 'email_sales', 'email_support'], true)) {
                $constraints[] = 'email';
            }
            if (str_starts_with($key, 'social_')) {
                $constraints[] = $key === 'social_viber' ? 'url:http,https,viber' : 'url:http,https';
            }
            if ($key === 'hero_frame' || $key === 'social_max') {
                $constraints[] = 'url:https';
            }
            if ($key === 'hero_link_url') {
                $constraints[] = 'regex:~^(?:/(?![/\\\\])|#[a-zA-Z]|https://)~';
            }
            if ($key === 'hero_svg') {
                $constraints[] = function ($attribute, $value, $fail) {
                    if (! is_string($value) || ! SvgImage::valid($value)) {
                        $fail('Укажите корректный SVG без внешних ссылок и скриптов, до 60 КБ.');
                    }
                };
            }
            if ($key === 'company_requisites_file') {
                $constraints[] = Rule::exists('attachments', 'id')->where('mime', 'application/pdf');
            }
            if ($key === 'hero_video') {
                $constraints[] = Rule::exists('attachments', 'id')->where(fn ($q) => $q->whereIn('mime', ['video/mp4', 'video/webm']));
            }
            if (str_starts_with($key, 'rate_')) {
                $constraints[] = 'between:0,10000000';
            }
            $rules["settings.$input"] = $constraints;
        }
        if ($request->routeIs('platform.cover')) {
            $rules['settings.hero_mode'][0] = 'required';
            $required = match ($request->input('settings.hero_mode')) {
                'gallery', 'captions' => 'hero_slides',
                'image' => 'hero_image',
                'frame' => 'hero_frame',
                'svg' => 'hero_svg',
                'video' => 'hero_video',
                default => null,
            };
            if ($required) {
                $rules['settings.'.$required][0] = 'required';
            }
        }
        // Проверяем исходные значения, но исключаем секреты из повторного заполнения формы.
        $payload = $request->all();
        $request->merge(['settings' => array_filter(
            (array) ($payload['settings'] ?? []),
            fn ($key) => ! Setting::isSecret($key),
            ARRAY_FILTER_USE_KEY
        )]);
        $data = validator($payload, $rules, [
            'settings.hero_slides.required' => 'На вкладке «Слайды и порядок» выберите хотя бы один слайд.',
            'settings.hero_*.required' => 'Заполните данные выбранного режима обложки.',
        ])->validate();
        if (($required ?? null) === 'hero_slides') {
            $available = Slider::forSite()->whereIn('id', $data['settings']['hero_slides'])
                ->with(['preview', 'detail'])->get()
                ->contains(fn (Slider $slide) => $slide->detail->url || $slide->preview->url);
            if (! $available) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'settings.hero_slides' => 'Выберите хотя бы один опубликованный слайд с изображением.',
                ]);
            }
        }
        if ($request->routeIs('platform.cover') && $request->has('slides_present')) {
            $data['settings']['hero_slides'] ??= [];
        }
        DB::transaction(function () use ($data, $keys, $fields) {
            foreach ($data['settings'] ?? [] as $input => $value) {
                if (! isset($keys[$input])) {
                    continue;
                }
                $key = $keys[$input];
                if (AbstractSettingsLayout::secret($key) && blank($value)) {
                    continue;
                }
                $type = $fields[$key]['type'];
                if ($type === SettingType::JSON && is_string($value)) {
                    $value = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
                }
                Setting::set($key, $value, $type, $fields[$key]['group']);
            }
        });
        app(SettingsService::class)->clearCache();
        Toast::success('Настройки сохранены.');

        return redirect()->route($request->route()->getName());
    }
}
