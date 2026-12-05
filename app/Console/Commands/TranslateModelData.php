<?php

namespace App\Console\Commands;

use App\Models\Language;
use App\Services\ContentTranslationService;
use App\Services\GoogleTranslateService;
use Illuminate\Console\Command;

class TranslateModelData extends Command
{
    protected $signature = 'translate:model-data
        {--model= : Only translate a specific model (e.g. Destination, Tour)}
        {--locale= : Only translate to a specific locale (e.g. fr, sw)}
        {--force : Re-translate even if a value already exists}';

    protected $description = 'Auto-translate all database model fields into all active defined languages.';

    public function handle(GoogleTranslateService $translator, ContentTranslationService $contentService): int
    {
        $force       = (bool) $this->option('force');
        $onlyModel   = $this->option('model');
        $onlyLocale  = $this->option('locale');
        $defaultLang = Language::getDefaultCode();

        $targetLocales = $onlyLocale
            ? [$onlyLocale]
            : array_values(array_filter(Language::getActiveCodes(), fn ($c) => $c !== $defaultLang));

        if (empty($targetLocales)) {
            $this->warn('No non-default active languages defined.');
            return Command::SUCCESS;
        }

        $totalTranslated = 0;
        $totalSkipped    = 0;
        $totalErrors     = 0;

        foreach (ContentTranslationService::models() as $shortName => $meta) {
            if ($onlyModel && strtolower($shortName) !== strtolower($onlyModel)) {
                continue;
            }

            $modelClass = $meta['class'];
            if (!class_exists($modelClass)) {
                $this->warn("  Model [{$shortName}] not found, skipping.");
                continue;
            }

            $this->info("\nProcessing <comment>{$shortName}</comment>...");
            $records = $modelClass::all();

            if ($records->isEmpty()) {
                $this->line('   No records found.');
                continue;
            }

            $bar = $this->output->createProgressBar($records->count() * count($meta['fields']) * count($targetLocales));
            $bar->start();

            foreach ($records as $record) {
                foreach ($meta['fields'] as $field) {
                    $sourceText = trim($contentService->getSourceText($record, $field, $defaultLang));
                    if ($sourceText === '') {
                        $bar->advance(count($targetLocales));
                        $totalSkipped++;
                        continue;
                    }

                    $isHtml = $sourceText !== strip_tags($sourceText);

                    foreach ($targetLocales as $locale) {
                        $bar->advance();

                        if (!$force) {
                            $existing = trim($contentService->getTargetText($record, $field, $locale));
                            if ($existing !== '' && $existing !== $sourceText) {
                                $totalSkipped++;
                                continue;
                            }
                        }

                        try {
                            $translated = $isHtml
                                ? $translator->translateHtml($sourceText, $locale, $defaultLang)
                                : $translator->translate($sourceText, $locale, $defaultLang, false);

                            if ($translated !== '' && $translated !== $sourceText) {
                                $record->setTranslation($field, $locale, $translated);
                                $totalTranslated++;
                            } else {
                                $totalSkipped++;
                            }
                        } catch (\Throwable $e) {
                            $totalErrors++;
                            $this->newLine();
                            $this->warn("   Error translating [{$shortName}] id={$record->id} field={$field} locale={$locale}: " . $e->getMessage());
                        }

                        usleep(120_000);
                    }

                    try {
                        $record->save();
                    } catch (\Throwable $e) {
                        $totalErrors++;
                        $this->newLine();
                        $this->warn("   Error saving [{$shortName}] id={$record->id}: " . $e->getMessage());
                    }
                }
            }

            $bar->finish();
            $this->newLine();
        }

        $this->newLine(2);
        $this->info('Translation complete!');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Translated', $totalTranslated],
                ['Skipped', $totalSkipped],
                ['Errors', $totalErrors],
            ]
        );

        return Command::SUCCESS;
    }
}
