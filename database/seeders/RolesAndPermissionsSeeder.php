<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Orchid\Platform\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Заполнение демонстрационными данными разрешено только локально и в тестах.');
        }

        // Администратор (полный доступ)
        Role::firstOrCreate(
            ['slug' => 'admin'],
            [
                'name' => 'Администратор',
                'permissions' => \Orchid\Support\Facades\Dashboard::getAllowAllPermission()->all(),
            ]
        );

        // Менеджер (только заявки)
        Role::firstOrCreate(
            ['slug' => 'manager'],
            [
                'name' => 'Менеджер',
                'permissions' => [
                    'platform.index' => true,
                    'platform.leads.list' => true,
                    'platform.leads.view' => true,
                    'platform.leads.export' => true,
                ],
            ]
        );
    }
}
