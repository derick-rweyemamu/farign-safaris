<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Translation extends Model
{
    protected $fillable = [
        'lang',
        'lang_key',
        'lang_value',
    ];

    public static function flushCache($lang = null): void
    {
        if ($lang) {
            Cache::forget("translations-{$lang}");
            return;
        }

        $locales = array_unique(array_merge(
            Language::getActiveCodes(),
            self::distinct()->pluck('lang')->toArray(),
            ['en']
        ));

        foreach ($locales as $locale) {
            Cache::forget("translations-{$locale}");
        }
    }

    /**
     * Sync all default-language keys into the given target language (or all active non-default languages).
     * Returns the number of newly created key rows.
     */
    public static function syncMissingKeys(?string $targetLang = null): int
    {
        $defaultLang = Language::getDefaultCode();
        $defaultKeys = self::where('lang', $defaultLang)->pluck('lang_value', 'lang_key');

        $locales = $targetLang
            ? [$targetLang]
            : array_values(array_filter(Language::getActiveCodes(), fn ($code) => $code !== $defaultLang));

        $insertedCount = 0;

        foreach ($locales as $locale) {
            if ($locale === $defaultLang) {
                continue;
            }

            $existing = self::where('lang', $locale)
                ->pluck('lang_key')
                ->map(fn ($k) => mb_strtolower((string) $k))
                ->toArray();
            $existingMap = array_flip($existing);
            $toInsert = [];
            $now = now();

            foreach ($defaultKeys as $key => $val) {
                $keyLower = mb_strtolower((string) $key);
                if (!isset($existingMap[$keyLower])) {
                    $toInsert[] = [
                        'lang'       => $locale,
                        'lang_key'   => $key,
                        'lang_value' => '',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $existingMap[$keyLower] = true;
                    $insertedCount++;
                }
                if (count($toInsert) >= 500) {
                    self::insert($toInsert);
                    $toInsert = [];
                }
            }

            if (!empty($toInsert)) {
                self::insert($toInsert);
            }
        }

        self::flushCache($targetLang);

        return $insertedCount;
    }
}
