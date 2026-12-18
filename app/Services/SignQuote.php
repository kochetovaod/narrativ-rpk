<?php

namespace App\Services;

use Illuminate\Http\Request;

class SignQuote
{
    public static function types(): array
    {
        return [
            'letters' => ui_text('Объёмные буквы'),
            'box' => ui_text('Световой короб'),
            'neon' => ui_text('Гибкий неон'),
        ];
    }

    public static function fonts(): array
    {
        return [
            'Montserrat' => ui_text('Геометрический'),
            'Georgia' => ui_text('Классический'),
            'Arial' => ui_text('Прямой'),
            'Courier New' => ui_text('Моноширинный'),
        ];
    }

    public function __construct(private SettingsService $settings) {}

    public function make(Request $request): array
    {
        $tool = $request->input('tool');
        abort_unless(in_array($tool, ['calc', 'primerka'], true) && $this->settings->get($tool.'_enabled'), 404);
        $data = $request->validate([
            'sign.kind' => 'required|in:letters,neon,box',
            'sign.text' => 'required|string|max:48',
            'sign.width' => 'required|integer|between:10,3000',
            'sign.height' => 'required|integer|between:5,500',
            'sign.length' => 'required_if:sign.kind,neon|nullable|numeric|between:0.1,500',
            'sign.count' => 'required|integer|between:1,100',
            'sign.install' => 'sometimes|boolean',
            'sign.font' => ['required', \Illuminate\Validation\Rule::in(array_keys(self::fonts()))],
            'sign.color' => ['required', 'regex:/^#[0-9a-f]{6}$/iD'],
        ])['sign'];
        $kind = $data['kind'];
        $quantity = $data['count'];
        $rate = $this->settings->get('rate_'.$kind);
        $installation = $data['install'] ?? false;
        $fee = $this->settings->get('rate_install');
        $units = match ($kind) {
            'box' => $data['width'] * $data['height'] / 10000,
            'neon' => $data['length'],
            'letters' => mb_strlen(preg_replace('/\s+/u', '', $data['text'])) * $data['height'],
        };
        $cost = $rate > 0 && (! $installation || $fee > 0)
            ? (int) round($rate * $quantity * $units + ($installation ? $fee : 0)) : null;
        $price = $cost === null ? ui_text('По запросу') : number_format($cost, 0, ',', ' ').' ₽';
        $summary = implode("\n", [
            $tool === 'calc' ? 'Калькулятор' : 'Примерочная',
            self::types()[$kind].' «'.$data['text'].'»',
            $data['width'].' × '.$data['height'].' см, '.$quantity.' шт.'.($kind === 'neon' ? ', неон '.$units.' м' : ''),
            $data['font'].', '.$data['color'].($installation ? ', с монтажом' : ', без монтажа'),
            'Ориентировочная стоимость — '.$price,
        ]);

        return compact('cost', 'price', 'summary');
    }
}
