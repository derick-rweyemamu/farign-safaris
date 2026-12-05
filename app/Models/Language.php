<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Language extends Model
{
    protected $fillable = [
        'code',
        'name',
        'native_name',
        'flag',
        'flag_img',
        'is_default',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    public const CACHE_KEY = 'languages.supported.map';
    public const DEFAULT_CACHE_KEY = 'languages.default.code';

    protected static function booted(): void
    {
        static::saved(fn () => self::flushCache());
        static::deleted(fn () => self::flushCache());
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget(self::DEFAULT_CACHE_KEY);
    }

    /**
     * Get the default language code (defaults to 'en').
     */
    public static function getDefaultCode(): string
    {
        try {
            if (!Schema::hasTable('languages')) {
                return 'en';
            }

            return Cache::rememberForever(self::DEFAULT_CACHE_KEY, function () {
                return self::where('is_default', true)->value('code')
                    ?? self::where('code', 'en')->value('code')
                    ?? 'en';
            });
        } catch (\Throwable $e) {
            return 'en';
        }
    }

    /**
     * Get active language codes ordered by default first, then sort_order and name.
     *
     * @return array<int, string>
     */
    public static function getActiveCodes(): array
    {
        return array_keys(self::getSupportedMap());
    }

    /**
     * Get all active languages in the same structure as config('locales.supported').
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getSupportedMap(): array
    {
        try {
            if (!Schema::hasTable('languages')) {
                return config('locales.supported', ['en' => ['name' => 'English', 'label' => 'ENGLISH', 'native' => 'English']]);
            }

            return Cache::rememberForever(self::CACHE_KEY, function () {
                $languages = self::where('is_active', true)
                    ->orderByDesc('is_default')
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get();

                if ($languages->isEmpty()) {
                    return config('locales.supported', ['en' => ['name' => 'English', 'label' => 'ENGLISH', 'native' => 'English']]);
                }

                $map = [];
                foreach ($languages as $lang) {
                    $map[$lang->code] = [
                        'name'       => $lang->name,
                        'label'      => mb_strtoupper($lang->native_name ?: $lang->name),
                        'native'     => $lang->native_name ?: $lang->name,
                        'flag'       => $lang->flag,
                        'flag_img'   => $lang->flag_img,
                        'is_default' => $lang->is_default,
                    ];
                }

                return $map;
            });
        } catch (\Throwable $e) {
            return config('locales.supported', []);
        }
    }
}
