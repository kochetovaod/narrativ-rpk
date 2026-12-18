<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Orchid\Platform\Models\Role;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Демонстрационные пользователи доступны только локально и в тестах.');
        }

        DB::transaction(function () {
            foreach (['admin' => 'Администратор', 'manager' => 'Менеджер'] as $slug => $name) {
                $role = Role::where('slug', $slug)->firstOrFail();
                $user = User::firstOrCreate(['email' => $slug.'@example.test'], [
                    'name' => $name,
                    'password' => Hash::make(Str::random(48)),
                ]);

                if ($user->wasRecentlyCreated) {
                    $user->roles()->attach($role->id);
                }
            }
        });
    }
}
