<?php

namespace App\Services;

use App\Models\Language;
use Illuminate\Database\Eloquent\Model;

class ContentTranslationService
{
    /**
     * Registry of all translatable database models and their human-readable fields.
     *
     * @return array<string, array{class: class-string<Model>, label: string, fields: array<int, string>}>
     */
    public static function models(): array
    {
        return [
            'Destination'     => ['class' => \App\Models\Destination::class,     'label' => 'Destinations',      'fields' => ['name', 'tagline', 'description']],
            'Tour'            => ['class' => \App\Models\Tour::class,            'label' => 'Tours',             'fields' => ['name', 'overview', 'description', 'included_features', 'excluded_features']],
            'TourItinerary'   => ['class' => \App\Models\TourItinerary::class,   'label' => 'Tour Itineraries',  'fields' => ['title', 'description']],
            'TourCategory'    => ['class' => \App\Models\TourCategory::class,    'label' => 'Tour Categories',   'fields' => ['name', 'description']],
            'TourType'        => ['class' => \App\Models\TourType::class,        'label' => 'Tour Types',        'fields' => ['name']],
            'TourTag'         => ['class' => \App\Models\TourTag::class,         'label' => 'Tour Tags',         'fields' => ['name']],
            'TourRoute'       => ['class' => \App\Models\TourRoute::class,       'label' => 'Tour Routes',       'fields' => ['name', 'description']],
            'GroupTour'       => ['class' => \App\Models\GroupTour::class,       'label' => 'Group Tours',       'fields' => ['title', 'description']],
            'GroupCategory'   => ['class' => \App\Models\GroupCategory::class,   'label' => 'Group Categories',  'fields' => ['name', 'description']],
            'Activity'        => ['class' => \App\Models\Activity::class,        'label' => 'Activities',        'fields' => ['name', 'description']],
            'Animal'          => ['class' => \App\Models\Animal::class,          'label' => 'Animals',           'fields' => ['name']],
            'Attraction'      => ['class' => \App\Models\Attraction::class,      'label' => 'Attractions',       'fields' => ['title', 'content']],
            'Accommodation'   => ['class' => \App\Models\Accommodation::class,   'label' => 'Accommodations',    'fields' => ['name', 'description']],
            'MealPlan'        => ['class' => \App\Models\MealPlan::class,        'label' => 'Meal Plans',        'fields' => ['name', 'description']],
            'Transport'       => ['class' => \App\Models\Transport::class,       'label' => 'Transport',         'fields' => ['name', 'description']],
            'Itinerary'       => ['class' => \App\Models\Itinerary::class,       'label' => 'Itineraries',       'fields' => ['title', 'overview', 'description']],
            'ItineraryDay'    => ['class' => \App\Models\ItineraryDay::class,    'label' => 'Itinerary Days',    'fields' => ['description']],
            'Post'            => ['class' => \App\Models\Post::class,            'label' => 'Blog Posts',        'fields' => ['title', 'excerpt', 'content']],
            'PostCategory'    => ['class' => \App\Models\PostCategory::class,    'label' => 'Post Categories',   'fields' => ['name', 'description']],
            'Page'            => ['class' => \App\Models\Page::class,            'label' => 'CMS Pages',         'fields' => ['title', 'content']],
            'NavigationMenu'  => ['class' => \App\Models\NavigationMenu::class,  'label' => 'Navigation Menus',  'fields' => ['label']],
            'Product'         => ['class' => \App\Models\Product::class,         'label' => 'Products',          'fields' => ['name', 'description']],
            'ProductCategory' => ['class' => \App\Models\ProductCategory::class, 'label' => 'Product Categories','fields' => ['name', 'description']],
        ];
    }

    /**
     * Extract source value for a given record, field, and source language.
     */
    public function getSourceText(Model $record, string $field, string $sourceLang = 'en'): string
    {
        try {
            $val = $record->getTranslation($field, $sourceLang, false);
            if (is_string($val) && $val !== '') {
                return $val;
            }
            if (is_array($val)) {
                return '';
            }
        } catch (\Throwable) {
        }

        $raw = $record->getRawOriginal($field);
        if (is_string($raw) && str_starts_with(trim($raw), '{')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $first = $decoded[$sourceLang] ?? ($decoded[array_key_first($decoded)] ?? '');
                return is_string($first) ? $first : '';
            }
        }

        return is_string($raw) ? $raw : '';
    }

    /**
     * Extract target translation value (without fallback).
     */
    public function getTargetText(Model $record, string $field, string $targetLang): string
    {
        try {
            $val = $record->getTranslation($field, $targetLang, false);
            return is_string($val) ? $val : '';
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * Scan all translatable models and return summary stats for the target language.
     *
     * @return array{total_records: int, total_fields: int, missing_fields: int, translated_fields: int, by_model: array<int, array<string, mixed>>}
     */
    public function scanSummary(string $targetLang, ?string $onlyModel = null): array
    {
        $defaultLang = Language::getDefaultCode();
        $totalRecords = 0;
        $totalFields = 0;
        $missingFields = 0;
        $byModel = [];

        foreach (self::models() as $key => $meta) {
            if ($onlyModel && $onlyModel !== $key) {
                continue;
            }

            $class = $meta['class'];
            if (!class_exists($class)) {
                continue;
            }

            $records = $class::all();
            $modelMissing = 0;
            $modelTotal = 0;

            foreach ($records as $record) {
                foreach ($meta['fields'] as $field) {
                    $source = trim($this->getSourceText($record, $field, $defaultLang));
                    if ($source === '') {
                        continue;
                    }
                    $modelTotal++;

                    if ($targetLang !== $defaultLang) {
                        $target = trim($this->getTargetText($record, $field, $targetLang));
                        if ($target === '') {
                            $modelMissing++;
                        }
                    }
                }
            }

            $totalRecords += $records->count();
            $totalFields += $modelTotal;
            $missingFields += $modelMissing;

            if ($modelTotal > 0) {
                $byModel[] = [
                    'key'        => $key,
                    'label'      => $meta['label'],
                    'records'    => $records->count(),
                    'total'      => $modelTotal,
                    'missing'    => $modelMissing,
                    'translated' => $modelTotal - $modelMissing,
                ];
            }
        }

        return [
            'total_records'     => $totalRecords,
            'total_fields'      => $totalFields,
            'missing_fields'    => $missingFields,
            'translated_fields' => $totalFields - $missingFields,
            'by_model'          => $byModel,
        ];
    }

    /**
     * Return filtered database content fields for editing/translating in the UI.
     *
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function listEntries(
        string $targetLang,
        ?string $modelKey = null,
        string $status = 'untranslated',
        string $search = '',
        int $page = 1,
        int $perPage = 15
    ): array {
        $defaultLang = Language::getDefaultCode();
        $searchLower = mb_strtolower(trim($search));
        $matched = [];

        foreach (self::models() as $key => $meta) {
            if ($modelKey && $modelKey !== 'all' && $modelKey !== $key) {
                continue;
            }

            $class = $meta['class'];
            if (!class_exists($class)) {
                continue;
            }

            foreach ($class::all() as $record) {
                $recordTitle = $this->guessRecordTitle($record, $defaultLang);

                foreach ($meta['fields'] as $field) {
                    $source = trim($this->getSourceText($record, $field, $defaultLang));
                    if ($source === '') {
                        continue;
                    }

                    $target = $targetLang === $defaultLang
                        ? $source
                        : trim($this->getTargetText($record, $field, $targetLang));

                    $isMissing = $targetLang !== $defaultLang && $target === '';

                    if ($status === 'untranslated' && !$isMissing) {
                        continue;
                    }
                    if ($status === 'translated' && $isMissing) {
                        continue;
                    }

                    if ($searchLower !== '') {
                        $haystack = mb_strtolower($recordTitle . ' ' . $source . ' ' . $target . ' ' . $meta['label'] . ' ' . $field);
                        if (!str_contains($haystack, $searchLower)) {
                            continue;
                        }
                    }

                    $matched[] = [
                        'model_key'    => $key,
                        'model_label'  => $meta['label'],
                        'record_id'    => $record->getKey(),
                        'record_title' => $recordTitle,
                        'field'        => $field,
                        'source_value' => $source,
                        'target_value' => $target,
                        'is_html'      => $source !== strip_tags($source),
                    ];
                }
            }
        }

        $total = count($matched);
        $offset = max(0, ($page - 1) * $perPage);
        $items = array_slice($matched, $offset, $perPage);

        return [
            'items' => $items,
            'total' => $total,
        ];
    }

    public function saveField(string $modelKey, int $recordId, string $field, string $targetLang, string $value): void
    {
        $meta = self::models()[$modelKey] ?? null;
        if (!$meta || !in_array($field, $meta['fields'], true)) {
            throw new \InvalidArgumentException("Invalid model or field: {$modelKey}.{$field}");
        }

        $record = $meta['class']::findOrFail($recordId);
        $record->setTranslation($field, $targetLang, trim($value));
        $record->save();
    }

    public function autoTranslateField(string $modelKey, int $recordId, string $field, string $targetLang): string
    {
        $meta = self::models()[$modelKey] ?? null;
        if (!$meta || !in_array($field, $meta['fields'], true)) {
            throw new \InvalidArgumentException("Invalid model or field: {$modelKey}.{$field}");
        }

        $defaultLang = Language::getDefaultCode();
        if ($targetLang === $defaultLang) {
            return '';
        }

        $record = $meta['class']::findOrFail($recordId);
        $source = trim($this->getSourceText($record, $field, $defaultLang));
        if ($source === '') {
            return '';
        }

        $translator = app(GoogleTranslateService::class);
        $isHtml = $source !== strip_tags($source);

        $translated = $isHtml
            ? $translator->translateHtml($source, $targetLang, $defaultLang)
            : $translator->translate($source, $targetLang, $defaultLang, false);

        if ($translated !== '' && $translated !== $source) {
            $record->setTranslation($field, $targetLang, $translated);
            $record->save();
        }

        return $translated;
    }

    /**
     * Auto-translate up to $limit untranslated fields for a target language.
     *
     * @return array{translated: int, attempted: int, errors: int}
     */
    public function autoTranslateBatch(string $targetLang, ?string $modelKey = null, int $limit = 15): array
    {
        $defaultLang = Language::getDefaultCode();
        if ($targetLang === $defaultLang) {
            return ['translated' => 0, 'attempted' => 0, 'errors' => 0];
        }

        $entries = $this->listEntries($targetLang, $modelKey, 'untranslated', '', 1, $limit);
        $translator = app(GoogleTranslateService::class);

        $translatedCount = 0;
        $errors = 0;

        foreach ($entries['items'] as $item) {
            try {
                $meta = self::models()[$item['model_key']];
                $record = $meta['class']::find($item['record_id']);
                if (!$record) {
                    continue;
                }

                $source = $item['source_value'];
                $translated = $item['is_html']
                    ? $translator->translateHtml($source, $targetLang, $defaultLang)
                    : $translator->translate($source, $targetLang, $defaultLang, false);

                if ($translated !== '' && $translated !== $source) {
                    $record->setTranslation($item['field'], $targetLang, $translated);
                    $record->save();
                    $translatedCount++;
                }

                usleep(100_000);
            } catch (\Throwable) {
                $errors++;
            }
        }

        return [
            'translated' => $translatedCount,
            'attempted'  => count($entries['items']),
            'errors'     => $errors,
        ];
    }

    protected function guessRecordTitle(Model $record, string $defaultLang): string
    {
        foreach (['name', 'title', 'label'] as $attr) {
            $val = $this->getSourceText($record, $attr, $defaultLang);
            if ($val !== '') {
                return mb_strimwidth(strip_tags($val), 0, 70, '...');
            }
        }

        return class_basename($record) . ' #' . $record->getKey();
    }
}
