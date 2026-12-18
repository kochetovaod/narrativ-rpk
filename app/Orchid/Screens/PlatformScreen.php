<?php

namespace App\Orchid\Screens;

use App\Models\Lead;
use App\Orchid\ContentSection;
use Orchid\Screen\Actions\Link;
use Orchid\Screen\Screen;
use Orchid\Support\Facades\Layout;

class PlatformScreen extends Screen
{
    public function query(): array
    {
        return [];
    }

    public function name(): string
    {
        return 'Нарратив';
    }

    public function description(): string
    {
        return 'Управление сайтом';
    }

    public function layout(): array
    {
        $user = auth()->user();
        $links = [Link::make('Мой профиль')->route('platform.profile')];
        if ($user->hasAnyAccess(['platform.leads.list', 'platform.leads.view', 'platform.leads.edit'])) {
            $links[] = Link::make('Новые заявки · '.Lead::where('status', 'new')->count())
                ->route('platform.leads.list', ['filter[status]' => 'new']);
        }
        foreach (array_keys(ContentSection::ALL) as $name) {
            $section = new ContentSection($name);
            if ($user->hasAnyAccess([$section->route('view'), $section->route('edit')])) {
                $links[] = Link::make($section->title)->route($section->route('list'));
            }
        }

        return [Layout::rows($links)->title('Быстрый переход')];
    }
}
