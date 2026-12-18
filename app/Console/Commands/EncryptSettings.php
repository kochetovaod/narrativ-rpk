<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\SettingsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class EncryptSettings extends Command
{
    protected $signature = 'settings:encrypt-secrets {--apply : Зашифровать найденные значения}';

    protected $description = 'Проверить старые секретные настройки без вывода их значений';

    public function handle(SettingsService $settings): int
    {
        $apply = $this->option('apply');
        $count = DB::transaction(function () use ($apply) {
            $rows = Setting::query()->when($apply, fn ($query) => $query->lockForUpdate())->get()
                ->filter(fn (Setting $setting) => $setting->needsEncryption());

            if ($apply) {
                foreach ($rows as $row) {
                    $row->encryptSecret();
                    $row->saveOrFail();
                }
            }

            return $rows->count();
        });

        if ($apply) {
            $settings->clearCache();
        }
        $this->info(($apply ? 'Зашифровано записей — ' : 'Нужно зашифровать записей — ').$count);

        return self::SUCCESS;
    }
}
