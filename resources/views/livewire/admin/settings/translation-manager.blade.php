<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                {{ __('Languages & UI Translations') }}
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                {{ __('Define your active languages (default: English), scan project phrases, and translate per language.') }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="$toggle('showLanguagePanel')"
                class="btn-secondary inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold shadow-sm">
                <x-icon name="globe-alt" class="w-4 h-4" />
                <span>{{ __('Manage Languages') }} ({{ $allLanguages->count() }})</span>
            </button>

            <button type="button" wire:click="openAddLanguageModal"
                class="btn-secondary inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold shadow-sm">
                <x-icon name="plus" class="w-4 h-4" />
                <span>{{ __('Add Language') }}</span>
            </button>

            @if($activeTab === 'ui')
                <button type="button" wire:click="scanTranslations" wire:loading.attr="disabled"
                    class="btn-primary inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold shadow-sm">
                    <x-icon wire:loading.remove wire:target="scanTranslations" name="magnifying-glass" class="w-4 h-4" />
                    <x-icon wire:loading wire:target="scanTranslations" name="arrow-path" class="w-4 h-4 animate-spin" />
                    <span wire:loading.remove wire:target="scanTranslations">{{ __('Scan UI Phrases') }}</span>
                    <span wire:loading wire:target="scanTranslations">{{ __('Scanning...') }}</span>
                </button>

                @if($selectedLang !== $defaultLangCode && $untranslatedCount > 0)
                    <button type="button" wire:click="autoTranslateMissingBatch" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold rounded-[3px] bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm transition-colors">
                        <x-icon wire:loading.remove wire:target="autoTranslateMissingBatch" name="bolt" class="w-4 h-4" />
                        <x-icon wire:loading wire:target="autoTranslateMissingBatch" name="arrow-path" class="w-4 h-4 animate-spin" />
                        <span wire:loading.remove wire:target="autoTranslateMissingBatch">{{ __('Auto-Translate Missing (25)') }}</span>
                        <span wire:loading wire:target="autoTranslateMissingBatch">{{ __('Translating...') }}</span>
                    </button>
                @endif
            @else
                <button type="button" wire:click="scanDatabaseContent" wire:loading.attr="disabled"
                    class="btn-primary inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold shadow-sm">
                    <x-icon wire:loading.remove wire:target="scanDatabaseContent" name="magnifying-glass" class="w-4 h-4" />
                    <x-icon wire:loading wire:target="scanDatabaseContent" name="arrow-path" class="w-4 h-4 animate-spin" />
                    <span wire:loading.remove wire:target="scanDatabaseContent">{{ __('Scan Database Content') }}</span>
                    <span wire:loading wire:target="scanDatabaseContent">{{ __('Scanning...') }}</span>
                </button>

                @if($selectedLang !== $defaultLangCode && ($contentSummary['missing_fields'] ?? 0) > 0)
                    <button type="button" wire:click="autoTranslateContentBatch" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold rounded-[3px] bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm transition-colors">
                        <x-icon wire:loading.remove wire:target="autoTranslateContentBatch" name="bolt" class="w-4 h-4" />
                        <x-icon wire:loading wire:target="autoTranslateContentBatch" name="arrow-path" class="w-4 h-4 animate-spin" />
                        <span wire:loading.remove wire:target="autoTranslateContentBatch">{{ __('Auto-Translate Content (15)') }}</span>
                        <span wire:loading wire:target="autoTranslateContentBatch">{{ __('Translating...') }}</span>
                    </button>
                @endif
            @endif
        </div>
    </div>

    <!-- Scan / Batch Progress Bar -->
    <div wire:loading wire:target="scanTranslations,autoTranslateMissingBatch,scanDatabaseContent,autoTranslateContentBatch"
        class="w-full bg-card rounded-[3px] p-4 border border-[#fbb158]/30 shadow-sm transition-all animate-pulse">
        <div class="flex items-center justify-between text-xs font-bold text-gray-800 dark:text-gray-200 mb-2">
            <span class="flex items-center gap-2">
                <x-icon name="arrow-path" class="w-4 h-4 animate-spin text-[#fbb158]" />
                {{ __('Processing translations...') }}
            </span>
            <span class="text-[#fbb158] uppercase text-[11px] font-extrabold">{{ __('Working...') }}</span>
        </div>
        <div class="w-full bg-gray-200 dark:bg-gray-800 rounded-full h-2 overflow-hidden">
            <div class="bg-gradient-to-r from-[#fbb158] to-[#F1B153] h-2 rounded-full w-full"></div>
        </div>
    </div>

    <!-- Action Summary Banner -->
    @if($actionSummary)
        <div
            class="w-full bg-card rounded-[3px] p-4 border border-emerald-500/30 dark:border-emerald-500/40 shadow-sm flex items-center justify-between gap-4">
            <div class="flex items-center gap-2.5 text-xs font-medium text-gray-800 dark:text-gray-200">
                <x-icon name="check-circle" class="w-4 h-4 text-emerald-500 shrink-0" />
                <span>{{ $actionSummary }}</span>
            </div>
            <button type="button" wire:click="$set('actionSummary', null)"
                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors">
                <x-icon name="x-mark" class="w-4 h-4" />
            </button>
        </div>
    @endif

    <!-- Defined Languages Panel (Expandable) -->
    @if($showLanguagePanel)
        <div class="bg-card rounded-[3px] border border-gray-100 dark:border-gray-800 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-gray-900 dark:text-white">{{ __('Defined Languages') }}</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        {{ __('English is set as the default language. Add any language to enable scanning and translating into it.') }}
                    </p>
                </div>
                <button type="button" wire:click="openAddLanguageModal"
                    class="btn-primary text-xs px-3 py-1.5 inline-flex items-center gap-1.5">
                    <x-icon name="plus" class="w-3.5 h-3.5" />
                    {{ __('New Language') }}
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table w-full text-left border-collapse">
                    <thead class="bg-gray-50 dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-800">
                        <tr>
                            <th class="px-5 py-2.5 text-xs font-bold text-gray-500 uppercase">{{ __('Language') }}</th>
                            <th class="px-5 py-2.5 text-xs font-bold text-gray-500 uppercase">{{ __('Code') }}</th>
                            <th class="px-5 py-2.5 text-xs font-bold text-gray-500 uppercase">{{ __('Status') }}</th>
                            <th class="px-5 py-2.5 text-xs font-bold text-gray-500 uppercase text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 text-xs">
                        @foreach($allLanguages as $lang)
                            <tr wire:key="defined-lang-{{ $lang->id }}" class="hover:bg-gray-50 dark:hover:bg-gray-800/30">
                                <td class="px-5 py-3 font-semibold text-gray-900 dark:text-white">
                                    <div class="flex items-center gap-2">
                                        @if($lang->flag_img)
                                            <img src="{{ asset('storage/flags/' . $lang->flag_img) }}" alt="{{ $lang->name }}"
                                                class="w-5 h-3.5 rounded-[2px] object-cover shrink-0 border border-gray-200 dark:border-gray-700">
                                        @elseif($lang->flag)
                                            <span class="text-base">{{ $lang->flag }}</span>
                                        @endif
                                        <span>{{ $lang->name }}</span>
                                        @if($lang->native_name && $lang->native_name !== $lang->name)
                                            <span class="text-gray-400 font-normal">({{ $lang->native_name }})</span>
                                        @endif
                                        @if($lang->is_default)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                                {{ __('Default') }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-3 font-mono uppercase text-gray-600 dark:text-gray-300">{{ $lang->code }}</td>
                                <td class="px-5 py-3">
                                    <button type="button" wire:click="toggleLanguageActive({{ $lang->id }})"
                                        @disabled($lang->is_default)
                                        class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase transition-colors {{ $lang->is_active ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-gray-200 dark:bg-gray-800 text-gray-500' }} {{ $lang->is_default ? 'opacity-70 cursor-not-allowed' : 'cursor-pointer hover:opacity-80' }}">
                                        {{ $lang->is_active ? __('Active') : __('Inactive') }}
                                    </button>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button" wire:click="openEditLanguageModal({{ $lang->id }})"
                                            title="{{ __('Edit Language') }}"
                                            class="p-1.5 rounded-[3px] text-gray-500 hover:text-brand-primary hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                                            <x-icon name="pencil" class="w-4 h-4" />
                                        </button>
                                        @if(!$lang->is_default)
                                            <button type="button" wire:click="setDefaultLanguage({{ $lang->id }})"
                                                class="px-2.5 py-1 rounded-[3px] bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 font-medium">
                                                {{ __('Set Default') }}
                                            </button>
                                            <button type="button" wire:click="deleteLanguage({{ $lang->id }})"
                                                wire:confirm="{{ __('Delete this language and all its translations?') }}"
                                                class="p-1.5 rounded-[3px] text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20">
                                                <x-icon name="trash" class="w-4 h-4" />
                                            </button>
                                        @else
                                            <span class="text-gray-400 italic">{{ __('Primary Language') }}</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Mode Tabs + Language Selector Tabs -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-1 bg-gray-100 dark:bg-gray-800/50 p-1 rounded-[3px] w-fit">
            <button type="button" wire:click="setActiveTab('ui')"
                class="px-4 py-2 text-xs sm:text-sm font-semibold rounded-[3px] transition-all {{ $activeTab === 'ui' ? 'bg-white dark:bg-gray-700 text-[#fbb158] shadow-sm' : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' }}">
                {{ __('UI Phrases') }}
            </button>
            <button type="button" wire:click="setActiveTab('content')"
                class="px-4 py-2 text-xs sm:text-sm font-semibold rounded-[3px] transition-all {{ $activeTab === 'content' ? 'bg-white dark:bg-gray-700 text-[#fbb158] shadow-sm' : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' }}">
                {{ __('Database Content') }}
            </button>
        </div>

        <div
            class="flex items-center gap-1 bg-gray-100 dark:bg-gray-800/50 p-1 rounded-[3px] w-fit overflow-x-auto max-w-full flex-wrap">
            @foreach($activeLanguages as $lang)
                <button type="button" wire:key="lang-tab-{{ $lang->code }}" wire:click="$set('selectedLang', '{{ $lang->code }}')"
                    class="flex items-center gap-2 px-4 py-2 text-xs sm:text-sm font-medium rounded-[3px] transition-all whitespace-nowrap {{ $selectedLang === $lang->code ? 'bg-white dark:bg-gray-700 text-[#fbb158] dark:text-[#fbb158] shadow-sm font-bold' : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' }}">
                    @if($lang->flag_img)
                        <img src="{{ asset('storage/flags/' . $lang->flag_img) }}" alt="{{ $lang->name }}"
                            class="w-4 h-3 rounded-[2px] object-cover shrink-0">
                    @elseif($lang->flag)
                        <span>{{ $lang->flag }}</span>
                    @endif
                    <span>{{ $lang->name }}</span>
                    <span
                        class="py-0.5 px-2 rounded-full text-[10px] font-bold uppercase {{ $selectedLang === $lang->code ? 'bg-[#fbb158]/15 text-[#fbb158]' : 'bg-gray-200/60 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                        {{ strtoupper($lang->code) }}
                    </span>
                </button>
            @endforeach
        </div>
    </div>

    @if($activeTab === 'ui')

    <!-- Filter & Search Bar -->
    <div
        class="bg-card rounded-[3px] p-4 border border-gray-100 dark:border-gray-800 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-4">
        <div class="flex flex-col sm:flex-row items-center gap-3 w-full sm:w-auto">
            <div class="relative w-full sm:w-80">
                <input type="text" wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search phrase or translation...') }}" class="form-input text-xs py-2 !pl-9 w-full">
                <x-icon name="magnifying-glass"
                    class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none" />
            </div>

            @if($selectedLang !== $defaultLangCode)
                <select wire:model.live="statusFilter" class="form-input text-xs py-2 px-3 w-full sm:w-44">
                    <option value="all">{{ __('All Phrases') }} ({{ $totalKeysForLang }})</option>
                    <option value="untranslated">{{ __('Untranslated') }} ({{ $untranslatedCount }})</option>
                    <option value="translated">{{ __('Translated') }} ({{ max(0, $totalKeysForLang - $untranslatedCount) }})</option>
                </select>
            @endif
        </div>

        <div class="text-xs text-gray-500 font-medium">
            {{ __('Showing') }} <span class="font-bold text-gray-900 dark:text-white">{{ $translations->total() }}</span>
            {{ __('strings for') }} <span class="uppercase font-bold text-[#fbb158]">{{ $selectedLang }}</span>
        </div>
    </div>

    <!-- Translations Data Table -->
    <div class="bg-card rounded-[3px] shadow-sm border border-gray-100 dark:border-gray-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="data-table w-full text-left border-collapse">
                <thead class="bg-gray-50 dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-800">
                    <tr>
                        <th class="px-5 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider w-5/12">
                            {{ __('Reference Phrase') }} ({{ strtoupper($defaultLangCode) }})
                        </th>
                        <th class="px-5 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider w-5/12">
                            {{ __('Translated Phrase') }} ({{ strtoupper($selectedLang) }})
                        </th>
                        <th
                            class="px-5 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider text-right w-2/12">
                            {{ __('Action') }}
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800"
                    wire:loading.class="opacity-50 pointer-events-none">
                    @forelse($translations as $item)
                        <tr wire:key="row-{{ $selectedLang }}-{{ $item->id }}"
                            class="hover:bg-gray-50 dark:hover:bg-gray-800/30 transition-colors group"
                            x-data="{ value: @js($item->lang_value ?? ''), isDirty: false }">
                            <td class="px-5 py-3 text-xs font-medium text-gray-800 dark:text-gray-200 align-top">
                                <div
                                    class="break-words font-mono bg-gray-100 dark:bg-gray-800 px-2.5 py-1.5 rounded-[3px] border border-gray-200 dark:border-gray-700 text-[11px]">
                                    {{ $item->lang_key }}
                                </div>
                            </td>
                            <td class="px-5 py-3 align-top">
                                <textarea x-model="value" @input="isDirty = true" rows="2"
                                    placeholder="Enter translation in {{ strtoupper($selectedLang) }}..."
                                    class="w-full form-input text-xs py-1.5 px-2.5 rounded-[3px] focus:ring-[#fbb158] focus:border-[#fbb158]"></textarea>
                            </td>
                            <td class="px-5 py-3 text-right align-top">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($selectedLang !== $defaultLangCode)
                                        <button type="button" wire:click="autoTranslateRow({{ $item->id }})"
                                            title="{{ __('Auto-translate with Google') }}"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-[3px] text-xs font-semibold bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 transition-colors">
                                            <x-icon name="bolt" class="w-3.5 h-3.5" />
                                        </button>
                                    @endif
                                    <button type="button"
                                        @click="$wire.saveTranslation({{ $item->id }}, value); isDirty = false"
                                        :class="isDirty ? 'bg-[#fbb158] hover:bg-[#e09f4f] text-white shadow-sm' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-200'"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-[3px] text-xs font-semibold transition-colors">
                                        <x-icon name="check" class="w-3.5 h-3.5" />
                                        <span>{{ __('Save') }}</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-12 text-center text-gray-400 text-xs">
                                {{ __('No translations found. Click "Scan Translations" above to scan your project files.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($translations->hasPages())
            <div class="px-5 py-3 border-t border-gray-100 dark:border-gray-800">
                {{ $translations->links() }}
            </div>
        @endif
    </div>
    @else
        <!-- Database Content Filter & Search Bar -->
        <div
            class="bg-card rounded-[3px] p-4 border border-gray-100 dark:border-gray-800 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex flex-col sm:flex-row items-center gap-3 w-full sm:w-auto flex-wrap">
                <div class="relative w-full sm:w-72">
                    <input type="text" wire:model.live.debounce.300ms="search"
                        placeholder="{{ __('Search record or content...') }}" class="form-input text-xs py-2 !pl-9 w-full">
                    <x-icon name="magnifying-glass"
                        class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none" />
                </div>

                <select wire:model.live="contentModel" class="form-input text-xs py-2 px-3 w-full sm:w-48">
                    <option value="all">{{ __('All Models') }}</option>
                    @foreach($contentModels as $mKey => $mMeta)
                        <option value="{{ $mKey }}">{{ $mMeta['label'] }}</option>
                    @endforeach
                </select>

                @if($selectedLang !== $defaultLangCode)
                    <select wire:model.live="contentStatus" class="form-input text-xs py-2 px-3 w-full sm:w-44">
                        <option value="untranslated">{{ __('Untranslated') }} ({{ $contentSummary['missing_fields'] ?? 0 }})</option>
                        <option value="translated">{{ __('Translated') }} ({{ $contentSummary['translated_fields'] ?? 0 }})</option>
                        <option value="all">{{ __('All Fields') }} ({{ $contentSummary['total_fields'] ?? 0 }})</option>
                    </select>
                @endif
            </div>

            <div class="text-xs text-gray-500 font-medium">
                {{ __('Showing') }} <span class="font-bold text-gray-900 dark:text-white">{{ $contentData['total'] }}</span>
                {{ __('fields for') }} <span class="uppercase font-bold text-[#fbb158]">{{ $selectedLang }}</span>
            </div>
        </div>

        <!-- Database Content Table -->
        <div class="bg-card rounded-[3px] shadow-sm border border-gray-100 dark:border-gray-800 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table w-full text-left border-collapse">
                    <thead class="bg-gray-50 dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-800">
                        <tr>
                            <th class="px-5 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider w-5/12">
                                {{ __('Record & Source') }} ({{ strtoupper($defaultLangCode) }})
                            </th>
                            <th class="px-5 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider w-5/12">
                                {{ __('Translated Content') }} ({{ strtoupper($selectedLang) }})
                            </th>
                            <th class="px-5 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider text-right w-2/12">
                                {{ __('Action') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800" wire:loading.class="opacity-50 pointer-events-none">
                        @forelse($contentData['items'] as $entry)
                            <tr wire:key="content-{{ $selectedLang }}-{{ $entry['model_key'] }}-{{ $entry['record_id'] }}-{{ $entry['field'] }}"
                                class="hover:bg-gray-50 dark:hover:bg-gray-800/30 transition-colors"
                                x-data="{ value: @js($entry['target_value']), isDirty: false }">
                                <td class="px-5 py-3 text-xs align-top space-y-1.5">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="px-2 py-0.5 rounded-[2px] bg-[#fbb158]/15 text-[#fbb158] font-bold text-[10px] uppercase">
                                            {{ $entry['model_label'] }}
                                        </span>
                                        <span class="font-bold text-gray-900 dark:text-white">{{ $entry['record_title'] }}</span>
                                        <span class="text-gray-400 font-mono text-[10px]">({{ $entry['field'] }})</span>
                                    </div>
                                    <div class="max-h-28 overflow-y-auto bg-gray-100 dark:bg-gray-800 px-2.5 py-1.5 rounded-[3px] border border-gray-200 dark:border-gray-700 text-[11px] text-gray-700 dark:text-gray-300 break-words">
                                        {{ $entry['source_value'] }}
                                    </div>
                                </td>
                                <td class="px-5 py-3 align-top">
                                    <textarea x-model="value" @input="isDirty = true" rows="3"
                                        placeholder="Enter translation in {{ strtoupper($selectedLang) }}..."
                                        class="w-full form-input text-xs py-1.5 px-2.5 rounded-[3px] focus:ring-[#fbb158] focus:border-[#fbb158]"></textarea>
                                </td>
                                <td class="px-5 py-3 text-right align-top">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if($selectedLang !== $defaultLangCode)
                                            <button type="button"
                                                wire:click="autoTranslateContentField('{{ $entry['model_key'] }}', {{ $entry['record_id'] }}, '{{ $entry['field'] }}')"
                                                title="{{ __('Auto-translate with Google') }}"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-[3px] text-xs font-semibold bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 transition-colors">
                                                <x-icon name="bolt" class="w-3.5 h-3.5" />
                                            </button>
                                        @endif
                                        <button type="button"
                                            @click="$wire.saveContentField('{{ $entry['model_key'] }}', {{ $entry['record_id'] }}, '{{ $entry['field'] }}', value); isDirty = false"
                                            :class="isDirty ? 'bg-[#fbb158] hover:bg-[#e09f4f] text-white shadow-sm' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-200'"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-[3px] text-xs font-semibold transition-colors">
                                            <x-icon name="check" class="w-3.5 h-3.5" />
                                            <span>{{ __('Save') }}</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-12 text-center text-gray-400 text-xs">
                                    {{ __('No database content fields match your current filter.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($contentData['total'] > 15)
                @php $totalContentPages = (int) ceil($contentData['total'] / 15); @endphp
                <div class="px-5 py-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between text-xs">
                    <span class="text-gray-500">
                        {{ __('Page') }} {{ $contentPage }} {{ __('of') }} {{ $totalContentPages }}
                    </span>
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="$set('contentPage', {{ max(1, $contentPage - 1) }})"
                            @disabled($contentPage <= 1)
                            class="px-3 py-1 rounded-[3px] border border-gray-200 dark:border-gray-700 disabled:opacity-40">
                            {{ __('Previous') }}
                        </button>
                        <button type="button" wire:click="$set('contentPage', {{ min($totalContentPages, $contentPage + 1) }})"
                            @disabled($contentPage >= $totalContentPages)
                            class="px-3 py-1 rounded-[3px] border border-gray-200 dark:border-gray-700 disabled:opacity-40">
                            {{ __('Next') }}
                        </button>
                    </div>
                </div>
            @endif
        </div>
    @endif

    <!-- Add / Edit Language Modal -->
    @if($showAddModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
            <div class="bg-white dark:bg-gray-900 rounded-[4px] border border-gray-200 dark:border-gray-800 shadow-2xl w-full max-w-md overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">
                        {{ $editingLanguageId ? __('Edit Language') : __('Define New Language') }}
                    </h3>
                    <button type="button" wire:click="$set('showAddModal', false)" class="text-gray-400 hover:text-gray-600">
                        <x-icon name="x-mark" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit="saveLanguage" class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-600 dark:text-gray-300 mb-1.5">
                            {{ __('Language Code (ISO)') }} *
                        </label>
                        <input type="text" wire:model="newCode"
                            @disabled($editingLanguageId && $allLanguages->firstWhere('id', $editingLanguageId)?->is_default)
                            class="form-input w-full text-sm disabled:opacity-60" placeholder="{{ __('e.g. sw, pt, ar, nl, ja') }}">
                        @error('newCode') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-600 dark:text-gray-300 mb-1.5">
                            {{ __('Language Name') }} *
                        </label>
                        <input type="text" wire:model="newName" class="form-input w-full text-sm" placeholder="{{ __('e.g. Swahili') }}">
                        @error('newName') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-600 dark:text-gray-300 mb-1.5">
                                {{ __('Native Name') }}
                            </label>
                            <input type="text" wire:model="newNativeName" class="form-input w-full text-sm" placeholder="{{ __('e.g. Kiswahili') }}">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-600 dark:text-gray-300 mb-1.5">
                                {{ __('Flag Emoji (Fallback)') }}
                            </label>
                            <input type="text" wire:model="newFlag" class="form-input w-full text-sm" placeholder="e.g. 🇹🇿">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-600 dark:text-gray-300 mb-1.5">
                            {{ __('Flag Image') }}
                        </label>
                        <div class="flex items-center gap-3">
                            <select wire:model.live="newFlagImg" class="form-input w-full text-sm">
                                <option value="">— {{ __('Select flag image (optional)') }} —</option>
                                @foreach($availableFlagImages as $flagFile)
                                    <option value="{{ $flagFile }}">{{ $flagFile }}</option>
                                @endforeach
                            </select>
                            @if($newFlagImg)
                                <img src="{{ asset('storage/flags/' . $newFlagImg) }}" alt="{{ $newFlagImg }}"
                                    class="w-8 h-6 rounded-[2px] object-cover border border-gray-200 dark:border-gray-700 shrink-0">
                            @endif
                        </div>
                        <p class="text-[11px] text-gray-400 mt-1">{{ __('Uses existing flag icons from storage/flags/ (e.g. tz.png, ke.png, gb.png, fr.png).') }}</p>
                    </div>

                    <div class="pt-3 border-t border-gray-100 dark:border-gray-800 flex justify-end gap-2">
                        <button type="button" wire:click="$set('showAddModal', false)" class="btn-secondary text-xs px-4 py-2">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit" class="btn-primary text-xs px-4 py-2">
                            {{ $editingLanguageId ? __('Update Language') : __('Save & Sync Keys') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
