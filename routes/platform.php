<?php

declare(strict_types=1);

use App\Orchid\ContentSection;
use App\Orchid\Screens\Content\ContentEditScreen;
use App\Orchid\Screens\Content\ContentListScreen;
use App\Orchid\Screens\Lead\LeadEditScreen;
use App\Orchid\Screens\Lead\LeadListScreen;
use App\Orchid\Screens\PlatformScreen;
use App\Orchid\Screens\Role\RoleEditScreen;
use App\Orchid\Screens\Role\RoleListScreen;
use App\Orchid\Screens\Seo\SeoEditScreen;
use App\Orchid\Screens\Seo\SeoListScreen;
use App\Orchid\Screens\Settings\SettingsScreen;
use App\Orchid\Screens\User\UserEditScreen;
use App\Orchid\Screens\User\UserListScreen;
use App\Orchid\Screens\User\UserProfileScreen;
use Illuminate\Support\Facades\Route;
use Tabuna\Breadcrumbs\Trail;

/*
|--------------------------------------------------------------------------
| Dashboard Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the need "dashboard" middleware group. Now create something great!
|
*/

// Leads CRM
Route::get('leads/{lead}/sketch', [\App\Http\Controllers\LeadController::class, 'download'])->name('platform.leads.sketch');
Route::get('leads/export', [LeadListScreen::class, 'export'])->name('platform.leads.export');
Route::screen('leads', LeadListScreen::class)
    ->name('platform.leads.list')
    ->breadcrumbs(function (Trail $trail) {
        return $trail
            ->parent('platform.index')
            ->push('Заявки');
    });

Route::screen('leads/create', LeadEditScreen::class)
    ->name('platform.leads.create')
    ->breadcrumbs(function (Trail $trail) {
        return $trail
            ->parent('platform.leads.list')
            ->push('Создание заявки');
    });

Route::screen('leads/{lead}/edit', LeadEditScreen::class)
    ->name('platform.leads.edit')
    ->breadcrumbs(function (Trail $trail, $lead) {
        return $trail
            ->parent('platform.leads.list')
            ->push('Редактирование заявки #'.$lead->lead_number);
    });
// Settings
Route::screen('interface', \App\Orchid\Screens\Settings\InterfaceScreen::class)->name('platform.interface');
Route::screen('cover', SettingsScreen::class)->name('platform.cover');
Route::screen('calculator', SettingsScreen::class)->name('platform.calculator');
Route::screen('fitting', SettingsScreen::class)->name('platform.fitting');
Route::screen('settings', SettingsScreen::class)
    ->name('platform.settings')
    ->breadcrumbs(fn (Trail $trail) => $trail
        ->parent('platform.index')
        ->push('Настройки', route('platform.settings')));

foreach (array_keys(ContentSection::ALL) as $name) {
    $section = new ContentSection($name);
    if ($section->hasMedia() || $name === 'knowledge') {
        Route::get($name.'/{'.$section->parameter().'}/preview', \App\Http\Controllers\ContentPreviewController::class)
            ->whereNumber($section->parameter())->name($section->route('preview'));
    }
    Route::screen($name, ContentListScreen::class)
        ->name($section->route('list'))
        ->breadcrumbs(fn (Trail $trail) => $trail->parent('platform.index')
            ->push($section->title, route($section->route('list'))));

    Route::screen("$name/create", ContentEditScreen::class)
        ->name($section->route('create'))
        ->breadcrumbs(fn (Trail $trail) => $trail->parent($section->route('list'))->push('Создание'));

    Route::screen($name.'/{'.$section->parameter().'}/edit', ContentEditScreen::class)
        ->whereNumber($section->parameter())
        ->name($section->route('edit'))
        ->breadcrumbs(fn (Trail $trail) => $trail->parent($section->route('list'))->push('Редактирование'));
}

Route::screen('seo', SeoListScreen::class)
    ->name('platform.seo.list')
    ->breadcrumbs(fn (Trail $trail) => $trail
        ->parent('platform.index')
        ->push('SEO настройки', route('platform.seo.list')));

Route::screen('seo/create', SeoEditScreen::class)
    ->name('platform.seo.create')
    ->breadcrumbs(fn (Trail $trail) => $trail
        ->parent('platform.seo.list')
        ->push('Добавить SEO настройки', route('platform.seo.create')));

Route::screen('seo/{seo}/edit', SeoEditScreen::class)
    ->name('platform.seo.edit')
    ->breadcrumbs(fn (Trail $trail, $seo) => $trail
        ->parent('platform.seo.list')
        ->push($seo->seoable?->title ?? 'SEO', route('platform.seo.edit', $seo)));
Route::screen('analytics', \App\Orchid\Screens\AnalyticsScreen::class)->name('platform.analytics');
// Main
Route::screen('/main', PlatformScreen::class)
    ->name('platform.main');

// Platform > Profile
Route::screen('profile', UserProfileScreen::class)
    ->name('platform.profile')
    ->breadcrumbs(fn (Trail $trail) => $trail
        ->parent('platform.index')
        ->push('Профиль', route('platform.profile')));

// Platform > System > Users > User
Route::screen('users/{user}/edit', UserEditScreen::class)
    ->name('platform.systems.users.edit')
    ->breadcrumbs(fn (Trail $trail, $user) => $trail
        ->parent('platform.systems.users')
        ->push($user->name, route('platform.systems.users.edit', $user)));

// Platform > System > Users > Create
Route::screen('users/create', UserEditScreen::class)
    ->name('platform.systems.users.create')
    ->breadcrumbs(fn (Trail $trail) => $trail
        ->parent('platform.systems.users')
        ->push('Создать пользователя', route('platform.systems.users.create')));

// Platform > System > Users
Route::screen('users', UserListScreen::class)
    ->name('platform.systems.users')
    ->breadcrumbs(fn (Trail $trail) => $trail
        ->parent('platform.index')
        ->push('Пользователи', route('platform.systems.users')));

// Platform > System > Roles > Role
Route::screen('roles/{role}/edit', RoleEditScreen::class)
    ->name('platform.systems.roles.edit')
    ->breadcrumbs(fn (Trail $trail, $role) => $trail
        ->parent('platform.systems.roles')
        ->push($role->name, route('platform.systems.roles.edit', $role)));

// Platform > System > Roles > Create
Route::screen('roles/create', RoleEditScreen::class)
    ->name('platform.systems.roles.create')
    ->breadcrumbs(fn (Trail $trail) => $trail
        ->parent('platform.systems.roles')
        ->push('Создать роль', route('platform.systems.roles.create')));

// Platform > System > Roles
Route::screen('roles', RoleListScreen::class)
    ->name('platform.systems.roles')
    ->breadcrumbs(fn (Trail $trail) => $trail
        ->parent('platform.index')
        ->push('Роли', route('platform.systems.roles')));
