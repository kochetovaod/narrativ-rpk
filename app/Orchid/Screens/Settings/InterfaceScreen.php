<?php

namespace App\Orchid\Screens\Settings;

use App\Enums\SettingGroup;
use App\Enums\SettingType;
use App\Models\Setting;
use App\Services\InterfaceCatalog;
use App\Services\SettingsService;
use App\Services\SvgImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Screen;
use Orchid\Support\Facades\Layout;
use Orchid\Support\Facades\Toast;

class InterfaceScreen extends Screen
{
    public function name(): string
    {
        return 'Тексты и иконки сайта';
    }

    public function permission(): array
    {
        return ['platform.settings.manage'];
    }

    private function page(): string
    {
        $page = request()->query('section', 'all');
        abort_unless(is_string($page) && ($page === 'all' || isset(InterfaceCatalog::PAGES[$page])), 404);

        return $page;
    }

    public function query(): array
    {
        $page = $this->page();
        $items = InterfaceCatalog::forPage(InterfaceCatalog::items(), $page);
        $values = [];
        $icons = [];
        $defaults = [];
        foreach ($items as $key => $item) {
            $values[$key] = setting(InterfaceCatalog::key($page, $key));
            $defaults[$key] = $page === 'all' ? null : setting($key);
            if (in_array('Общая библиотека SVG', $item['locations'], true)) {
                $icons[] = $item['label'];
            }
        }
        $pages = ['all' => 'Общие значения'] + array_map(fn ($item) => $item[0], InterfaceCatalog::PAGES);
        $pairs = $page === 'all' ? [] : InterfaceCatalog::rows($page);

        return compact('items', 'values', 'page', 'pages', 'pairs', 'icons', 'defaults');
    }

    public function commandBar(): iterable
    {
        return [Button::make('Сохранить изменения')->method('save', ['section' => $this->page()])->icon('bs.check-circle')];
    }

    public function layout(): array
    {
        return [Layout::view('platform.interface')];
    }

    public function save(Request $request, SettingsService $settings)
    {
        $page = $this->page();
        $items = InterfaceCatalog::forPage(InterfaceCatalog::items(), $page);
        $input = $request->validate(['ui' => 'sometimes|array', 'ui.*' => 'nullable|string'])['ui'] ?? [];
        $rows = null;
        if ($page !== 'all' && $request->has('rows_present')) {
            $icons = array_column(array_filter($items, fn ($item) =>
                in_array('Общая библиотека SVG', $item['locations'], true)), 'label');
            $data = $request->validate([
                'pairs' => 'sometimes|array|max:20',
                'pairs.*' => 'array:text,icon',
                'pairs.*.text' => 'required|string|max:300',
                'pairs.*.icon' => ['nullable', \Illuminate\Validation\Rule::in($icons)],
            ], [
                'pairs.*.text.required' => 'Введите текст строки или удалите её.',
                'pairs.max' => 'Можно добавить до 20 строк.',
            ]);
            $rows = array_values($data['pairs'] ?? []);
        }

        // Сравниваем со снимком до записи. В кэш не должны попасть данные незавершённой транзакции.
        $targets = array_map(fn ($key) => InterfaceCatalog::key($page, $key), array_keys(array_intersect_key($input, $items)));
        $current = $settings->getMultiple($targets);
        DB::transaction(function () use ($items, $input, $page, $rows, $request, $current) {
            if ($rows !== null) {
                $key = InterfaceCatalog::key($page, 'rows');
                if ($request->boolean('reset_rows')) {
                    Setting::remove($key);
                } elseif ($rows !== InterfaceCatalog::rows($page)) {
                    Setting::set($key, $rows, SettingType::JSON, SettingGroup::DESIGN);
                }
            }
            foreach ($input as $key => $value) {
                if (! isset($items[$key])) {
                    abort(422);
                }
                $target = InterfaceCatalog::key($page, $key);
                if ($current[$target] === $value) {
                    continue;
                }
                if (blank($value)) {
                    Setting::remove($target);
                    continue;
                }
                $icon = str_starts_with($key, 'ui_svg_');
                if ($icon ? ! SvgImage::valid($value) : mb_strlen($value) > 5000) {
                    throw ValidationException::withMessages(['ui.'.$key => $items[$key]['label'].($icon ? ' — проверьте код SVG и размер до 60 КБ.' : ' — максимум 5000 символов.')]);
                }
                Setting::set($target, $value, SettingType::TEXT, SettingGroup::DESIGN);
            }
        });
        $settings->clearCache();
        Toast::success('Изменения сохранены.');

        return redirect()->route('platform.interface', ['section' => $page]);
    }
}
