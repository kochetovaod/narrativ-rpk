<?php

namespace App\Repositories;

use App\Contracts\SettingsRepositoryInterface;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Collection;

class SettingsRepository implements SettingsRepositoryInterface
{
    public function all(): Collection
    {
        return Setting::getAllCached();
    }

    public function findByKey(string $key): ?array
    {
        $setting = $this->all()->firstWhere('key', $key);

        if (! $setting) {
            return null;
        }

        return [
            'value' => $setting->typed_value,
            'type' => $setting->type,
            'group' => $setting->group,
        ];
    }

    public function getGroup(string $group): array
    {
        return $this->all()
            ->where('group', $group)
            ->mapWithKeys(fn ($setting) => [$setting->key => $setting->typed_value])
            ->toArray();
    }

    public function clearCache(): void
    {
        Setting::clearCache();
    }
}
