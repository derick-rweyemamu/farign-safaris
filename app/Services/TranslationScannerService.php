<?php

namespace App\Services;

use App\Models\Language;
use App\Models\Translation;
use Illuminate\Support\Facades\File;

class TranslationScannerService
{
    /**
     * Scan project files for translation strings and sync them into the database
     * for the default language and the specified target language (or all active languages).
     *
     * @return array{files_scanned: int, keys_found: int, new_default_keys: int, synced_target_keys: int}
     */
    public function scanAndSync(?string $targetLang = null): array
    {
        $directories = array_filter([
            app_path(),
            resource_path('views'),
            resource_path('themes'),
            base_path('routes'),
        ], fn ($dir) => File::isDirectory($dir));

        $filesScanned = 0;
        $discoveredKeys = [];

        // Match __('...'), __("..."), translate('...'), trans('...'), @lang('...')
        $patterns = [
            '/(?<![a-zA-Z0-9_\'"\\\\])(?:__|translate|trans|@lang)\(\s*\'((?:\\\\\'|[^\'])+)\'\s*(?:,|\))/u',
            '/(?<![a-zA-Z0-9_\'"\\\\])(?:__|translate|trans|@lang)\(\s*"((?:\\\\"|[^"])+)"\s*(?:,|\))/u',
        ];

        foreach ($directories as $dir) {
            foreach (File::allFiles($dir) as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $path = $file->getPathname();
                if (
                    str_contains($path, 'Console' . DIRECTORY_SEPARATOR . 'Commands') ||
                    str_ends_with($path, 'TranslationScannerService.php')
                ) {
                    continue;
                }

                $filesScanned++;
                $content = File::get($path);

                foreach ($patterns as $pattern) {
                    if (preg_match_all($pattern, $content, $matches)) {
                        foreach ($matches[1] as $rawKey) {
                            $key = trim(stripcslashes($rawKey));
                            if ($this->shouldSkipKey($key)) {
                                continue;
                            }
                            if (mb_strlen($key) > 250) {
                                $key = mb_substr($key, 0, 250);
                            }
                            $discoveredKeys[$key] = true;
                        }
                    }
                }
            }
        }

        $defaultLang = Language::getDefaultCode();

        // Ensure all discovered keys exist for the default language (e.g. 'en')
        $existingDefault = Translation::where('lang', $defaultLang)
            ->pluck('lang_key')
            ->map(fn ($k) => mb_strtolower((string) $k))
            ->flip()
            ->all();

        $now = now();
        $toInsertDefault = [];
        $newDefaultCount = 0;

        foreach (array_keys($discoveredKeys) as $key) {
            $lower = mb_strtolower($key);
            if (!isset($existingDefault[$lower])) {
                $toInsertDefault[] = [
                    'lang'       => $defaultLang,
                    'lang_key'   => $key,
                    'lang_value' => $key,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $existingDefault[$lower] = true;
                $newDefaultCount++;

                if (count($toInsertDefault) >= 500) {
                    Translation::insert($toInsertDefault);
                    $toInsertDefault = [];
                }
            }
        }

        if (!empty($toInsertDefault)) {
            Translation::insert($toInsertDefault);
        }

        // Sync missing keys into target language (or all active non-default languages)
        $syncedTargetCount = Translation::syncMissingKeys($targetLang);

        Translation::flushCache();

        return [
            'files_scanned'      => $filesScanned,
            'keys_found'         => count($discoveredKeys),
            'new_default_keys'   => $newDefaultCount,
            'synced_target_keys' => $syncedTargetCount,
        ];
    }

    protected function shouldSkipKey(string $key): bool
    {
        if ($key === '' || mb_strlen($key) < 1) {
            return true;
        }

        // Skip multi-line strings or strings containing PHP/code syntax
        if (str_contains($key, "\n") || str_contains($key, "\r")) {
            return true;
        }

        foreach (['$', '->', '::', 'return ', 'foreach ', '<?php', '_PROTECTED_', '__('] as $token) {
            if (str_contains($key, $token)) {
                return true;
            }
        }

        // Skip Laravel dot-notation framework keys (e.g. validation.required, auth.failed)
        if (!str_contains($key, ' ') && preg_match('/^[a-z0-9_-]+(\.[a-z0-9_.-]+)+$/i', $key)) {
            return true;
        }

        return false;
    }
}
