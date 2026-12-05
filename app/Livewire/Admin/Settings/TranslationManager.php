<?php

namespace App\Livewire\Admin\Settings;

use App\Models\Language;
use App\Models\Translation;
use App\Services\ContentTranslationService;
use App\Services\GoogleTranslateService;
use App\Services\TranslationScannerService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Languages & Translations')]
class TranslationManager extends Component
{
    use WithPagination;

    public string $activeTab = 'ui'; // ui | content
    public string $selectedLang = 'en';
    public string $search = '';
    public string $statusFilter = 'all'; // all | untranslated | translated
    public string $contentModel = 'all';
    public string $contentStatus = 'untranslated'; // all | untranslated | translated
    public int $contentPage = 1;
    public int $perPage = 25;
    public ?string $actionSummary = null;

    // Language management modal / panel
    public bool $showLanguagePanel = false;
    public bool $showAddModal = false;
    public ?int $editingLanguageId = null;
    public string $newCode = '';
    public string $newName = '';
    public string $newNativeName = '';
    public string $newFlag = '';
    public string $newFlagImg = '';

    public function mount(): void
    {
        $this->selectedLang = Language::getDefaultCode();
        Translation::syncMissingKeys($this->selectedLang);
    }

    public function updatedSelectedLang(): void
    {
        Translation::syncMissingKeys($this->selectedLang);
        $this->contentPage = 1;
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->contentPage = 1;
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedContentModel(): void
    {
        $this->contentPage = 1;
    }

    public function updatedContentStatus(): void
    {
        $this->contentPage = 1;
    }

    public function setActiveTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['ui', 'content'], true) ? $tab : 'ui';
        $this->contentPage = 1;
        $this->resetPage();
    }

    public function scanDatabaseContent(): void
    {
        $this->authorize('view settings');

        $summary = app(ContentTranslationService::class)->scanSummary(
            $this->selectedLang,
            $this->contentModel !== 'all' ? $this->contentModel : null
        );

        $this->actionSummary = sprintf(
            'Scanned %d database records (%d translatable fields): %d translated, %d missing in %s.',
            $summary['total_records'],
            $summary['total_fields'],
            $summary['translated_fields'],
            $summary['missing_fields'],
            strtoupper($this->selectedLang)
        );
        $this->contentPage = 1;
        $this->dispatch('notify', message: __('Database content scan completed.'), type: 'success');
    }

    public function saveContentField(string $modelKey, int $recordId, string $field, string $value): void
    {
        $this->authorize('view settings');

        app(ContentTranslationService::class)->saveField($modelKey, $recordId, $field, $this->selectedLang, $value);
        $this->dispatch('notify', message: "Saved {$modelKey} #{$recordId} ({$field}) for " . strtoupper($this->selectedLang) . '.', type: 'success');
    }

    public function autoTranslateContentField(string $modelKey, int $recordId, string $field): void
    {
        $this->authorize('view settings');

        $defaultCode = Language::getDefaultCode();
        if ($this->selectedLang === $defaultCode) {
            return;
        }

        $translated = app(ContentTranslationService::class)->autoTranslateField($modelKey, $recordId, $field, $this->selectedLang);
        if ($translated !== '') {
            $this->dispatch('notify', message: "Auto-translated {$modelKey} #{$recordId} ({$field}) to " . strtoupper($this->selectedLang) . '.', type: 'success');
        } else {
            $this->dispatch('notify', message: __('Could not auto-translate this field right now.'), type: 'error');
        }
    }

    public function autoTranslateContentBatch(): void
    {
        $this->authorize('view settings');

        $defaultCode = Language::getDefaultCode();
        if ($this->selectedLang === $defaultCode) {
            $this->dispatch('notify', message: __('Select a non-default language to auto-translate.'), type: 'error');
            return;
        }

        $res = app(ContentTranslationService::class)->autoTranslateBatch(
            $this->selectedLang,
            $this->contentModel !== 'all' ? $this->contentModel : null,
            15
        );

        $this->actionSummary = "Auto-translated {$res['translated']} of {$res['attempted']} database fields into " . strtoupper($this->selectedLang) . ($res['errors'] > 0 ? " ({$res['errors']} errors)" : '.');
        $this->dispatch('notify', message: $this->actionSummary, type: 'success');
    }

    public function openAddLanguageModal(): void
    {
        $this->authorize('view settings');
        $this->editingLanguageId = null;
        $this->reset(['newCode', 'newName', 'newNativeName', 'newFlag', 'newFlagImg']);
        $this->resetValidation();
        $this->showAddModal = true;
    }

    public function openEditLanguageModal(int $id): void
    {
        $this->authorize('view settings');
        $lang = Language::findOrFail($id);

        $this->editingLanguageId = $lang->id;
        $this->newCode = $lang->code;
        $this->newName = $lang->name;
        $this->newNativeName = $lang->native_name ?? '';
        $this->newFlag = $lang->flag ?? '';
        $this->newFlagImg = $lang->flag_img ?? '';
        $this->resetValidation();
        $this->showAddModal = true;
    }

    public function saveLanguage(): void
    {
        $this->authorize('view settings');

        $this->newCode = strtolower(trim($this->newCode));

        $this->validate([
            'newCode'       => ['required', 'string', 'min:2', 'max:15', 'regex:/^[a-z]{2,5}(-[a-z0-9]{2,6})?$/', Rule::unique('languages', 'code')->ignore($this->editingLanguageId)],
            'newName'       => ['required', 'string', 'max:100'],
            'newNativeName' => ['nullable', 'string', 'max:100'],
            'newFlag'       => ['nullable', 'string', 'max:20'],
            'newFlagImg'    => ['nullable', 'string', 'max:100'],
        ], [
            'newCode.regex' => 'Language code must be a valid ISO code like en, fr, sw, pt, or pt-br.',
        ]);

        if ($this->editingLanguageId) {
            $language = Language::findOrFail($this->editingLanguageId);
            $oldCode = $language->code;
            $targetCode = $language->is_default ? $oldCode : $this->newCode;

            if ($oldCode !== $targetCode) {
                Translation::where('lang', $oldCode)->update(['lang' => $targetCode]);
                Translation::flushCache($oldCode);
                if ($this->selectedLang === $oldCode) {
                    $this->selectedLang = $targetCode;
                }
            }

            $language->update([
                'code'        => $targetCode,
                'name'        => trim($this->newName),
                'native_name' => trim($this->newNativeName) ?: trim($this->newName),
                'flag'        => trim($this->newFlag) ?: null,
                'flag_img'    => trim($this->newFlagImg) ?: null,
            ]);

            Translation::flushCache($targetCode);
            $this->showAddModal = false;
            $this->editingLanguageId = null;

            $this->actionSummary = "Language '{$language->name}' ({$language->code}) updated.";
            $this->dispatch('notify', message: $this->actionSummary, type: 'success');
            return;
        }

        $maxOrder = (int) Language::max('sort_order');

        $language = Language::create([
            'code'        => $this->newCode,
            'name'        => trim($this->newName),
            'native_name' => trim($this->newNativeName) ?: trim($this->newName),
            'flag'        => trim($this->newFlag) ?: null,
            'flag_img'    => trim($this->newFlagImg) ?: null,
            'is_default'  => false,
            'is_active'   => true,
            'sort_order'  => $maxOrder + 1,
        ]);

        // Populate translation keys for this new language from the default language
        $synced = Translation::syncMissingKeys($language->code);

        $this->showAddModal = false;
        $this->selectedLang = $language->code;
        $this->resetPage();

        $this->actionSummary = "Language '{$language->name}' ({$language->code}) added and synced with {$synced} translation keys.";
        $this->dispatch('notify', message: $this->actionSummary, type: 'success');
    }

    public function setDefaultLanguage(int $id): void
    {
        $this->authorize('view settings');

        $lang = Language::findOrFail($id);

        DB::transaction(function () use ($lang) {
            Language::query()->update(['is_default' => false]);
            $lang->update(['is_default' => true, 'is_active' => true]);
        });

        Language::flushCache();
        $this->selectedLang = $lang->code;

        $this->dispatch('notify', message: "{$lang->name} is now the default language.", type: 'success');
    }

    public function toggleLanguageActive(int $id): void
    {
        $this->authorize('view settings');

        $lang = Language::findOrFail($id);
        if ($lang->is_default) {
            $this->dispatch('notify', message: __('The default language cannot be deactivated.'), type: 'error');
            return;
        }

        $lang->update(['is_active' => !$lang->is_active]);

        if (!$lang->is_active && $this->selectedLang === $lang->code) {
            $this->selectedLang = Language::getDefaultCode();
        }

        $status = $lang->is_active ? 'activated' : 'deactivated';
        $this->dispatch('notify', message: "{$lang->name} {$status}.", type: 'success');
    }

    public function deleteLanguage(int $id): void
    {
        $this->authorize('view settings');

        $lang = Language::findOrFail($id);
        if ($lang->is_default) {
            $this->dispatch('notify', message: __('Cannot delete the default language.'), type: 'error');
            return;
        }

        $code = $lang->code;
        $name = $lang->name;

        Translation::where('lang', $code)->delete();
        Translation::flushCache($code);
        $lang->delete();

        if ($this->selectedLang === $code) {
            $this->selectedLang = Language::getDefaultCode();
            $this->resetPage();
        }

        $this->dispatch('notify', message: "Language '{$name}' and its translations were removed.", type: 'success');
    }

    public function scanTranslations(): void
    {
        $this->authorize('view settings');

        $stats = app(TranslationScannerService::class)->scanAndSync($this->selectedLang);

        $this->actionSummary = sprintf(
            'Scanned %d files, found %d unique keys (%d new default keys added, %d keys synced to %s).',
            $stats['files_scanned'],
            $stats['keys_found'],
            $stats['new_default_keys'],
            $stats['synced_target_keys'],
            strtoupper($this->selectedLang)
        );

        $this->resetPage();
        $this->dispatch('notify', message: __('Project translation scan completed.'), type: 'success');
    }

    public function saveTranslation(int $id, string $val): void
    {
        $this->authorize('view settings');

        $t = Translation::findOrFail($id);
        $t->lang_value = trim($val);
        $t->save();

        Translation::flushCache($t->lang);

        $this->dispatch('notify', message: "Translation updated for '{$t->lang_key}'.", type: 'success');
    }

    public function autoTranslateRow(int $id): void
    {
        $this->authorize('view settings');

        $t = Translation::findOrFail($id);
        $defaultCode = Language::getDefaultCode();

        if ($t->lang === $defaultCode) {
            return;
        }

        $translated = app(GoogleTranslateService::class)->translate($t->lang_key, $t->lang, $defaultCode, false);
        if ($translated !== '' && $translated !== $t->lang_key) {
            $t->lang_value = $translated;
            $t->save();
            Translation::flushCache($t->lang);
            $this->dispatch('notify', message: "Auto-translated '{$t->lang_key}' to " . strtoupper($t->lang) . '.', type: 'success');
        } else {
            $this->dispatch('notify', message: __('Could not auto-translate this phrase right now.'), type: 'error');
        }
    }

    public function autoTranslateMissingBatch(): void
    {
        $this->authorize('view settings');

        $defaultCode = Language::getDefaultCode();
        if ($this->selectedLang === $defaultCode) {
            $this->dispatch('notify', message: __('Select a non-default language to auto-translate.'), type: 'error');
            return;
        }

        $items = Translation::where('lang', $this->selectedLang)
            ->where(function ($q) {
                $q->whereNull('lang_value')
                    ->orWhere('lang_value', '')
                    ->orWhereColumn('lang_value', 'lang_key');
            })
            ->limit(25)
            ->get();

        if ($items->isEmpty()) {
            $this->dispatch('notify', message: __('No untranslated phrases remaining for this language.'), type: 'success');
            return;
        }

        $service = app(GoogleTranslateService::class);
        $translatedCount = 0;

        foreach ($items as $item) {
            $result = $service->translate($item->lang_key, $this->selectedLang, $defaultCode, false);
            if ($result !== '' && $result !== $item->lang_key) {
                $item->lang_value = $result;
                $item->save();
                $translatedCount++;
            }
        }

        Translation::flushCache($this->selectedLang);

        $this->actionSummary = "Auto-translated {$translatedCount} of {$items->count()} phrases into " . strtoupper($this->selectedLang) . '.';
        $this->dispatch('notify', message: $this->actionSummary, type: 'success');
    }

    public function importFromJson(): void
    {
        $this->authorize('view settings');

        Artisan::call('translations:import');
        $output = Artisan::output();
        Translation::flushCache();

        $count = 0;
        if (preg_match('/(\d+)\s+translation records/', $output, $matches)) {
            $count = (int) $matches[1];
        }

        $countText = $count > 0 ? number_format($count) : 'all';
        $this->actionSummary = "Imported {$countText} translation records from JSON files.";

        $this->dispatch('notify', message: __('Successfully imported translations from JSON files.'), type: 'success');
    }

    public function render()
    {
        $this->authorize('view settings');

        $allLanguages = Language::orderByDesc('is_default')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $activeLanguages = $allLanguages->where('is_active', true);
        $defaultLangCode = Language::getDefaultCode();

        // Ensure selectedLang is valid
        if ($activeLanguages->isNotEmpty() && !$activeLanguages->contains('code', $this->selectedLang)) {
            $this->selectedLang = $defaultLangCode;
        }

        $query = Translation::where('lang', $this->selectedLang)
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('lang_key', 'like', '%' . $this->search . '%')
                        ->orWhere('lang_value', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->statusFilter === 'untranslated', function ($q) use ($defaultLangCode) {
                if ($this->selectedLang !== $defaultLangCode) {
                    $q->where(function ($sub) {
                        $sub->whereNull('lang_value')
                            ->orWhere('lang_value', '')
                            ->orWhereColumn('lang_value', 'lang_key');
                    });
                }
            })
            ->when($this->statusFilter === 'translated', function ($q) use ($defaultLangCode) {
                if ($this->selectedLang !== $defaultLangCode) {
                    $q->whereNotNull('lang_value')
                        ->where('lang_value', '!=', '')
                        ->whereColumn('lang_value', '!=', 'lang_key');
                }
            })
            ->orderBy('lang_key', 'asc');

        $translations = $query->paginate($this->perPage);

        $totalKeysForLang = Translation::where('lang', $this->selectedLang)->count();
        $untranslatedCount = $this->selectedLang === $defaultLangCode
            ? 0
            : Translation::where('lang', $this->selectedLang)
                ->where(function ($q) {
                    $q->whereNull('lang_value')
                        ->orWhere('lang_value', '')
                        ->orWhereColumn('lang_value', 'lang_key');
                })->count();

        $contentData = ['items' => [], 'total' => 0];
        $contentSummary = null;
        if ($this->activeTab === 'content') {
            $contentService = app(ContentTranslationService::class);
            $contentData = $contentService->listEntries(
                $this->selectedLang,
                $this->contentModel,
                $this->contentStatus,
                $this->search,
                $this->contentPage,
                15
            );
            $contentSummary = $contentService->scanSummary(
                $this->selectedLang,
                $this->contentModel !== 'all' ? $this->contentModel : null
            );
        }

        $contentModels = ContentTranslationService::models();

        $flagDir = storage_path('app/public/flags');
        $availableFlagImages = is_dir($flagDir)
            ? collect(scandir($flagDir))
                ->filter(fn ($f) => preg_match('/^[a-z0-9_-]+\.(png|webp|jpg|svg)$/i', $f))
                ->sort()
                ->values()
                ->all()
            : [];

        return view('livewire.admin.settings.translation-manager', compact(
            'translations',
            'allLanguages',
            'activeLanguages',
            'defaultLangCode',
            'totalKeysForLang',
            'untranslatedCount',
            'contentData',
            'contentSummary',
            'contentModels',
            'availableFlagImages'
        ));
    }
}
