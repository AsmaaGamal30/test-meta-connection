@php
    /** @var \App\Models\MessageTemplate|null $template */
    $template ??= null;

    $currentType = old('type', $template?->type->value ?? \App\Enums\TemplateType::Generic->value);
    $currentDefinition = old('definition', json_encode(
        $template?->definition ?? $starters[$currentType],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
    ));
@endphp

<div x-data="{
        type: '{{ $currentType }}',
        definition: {{ Js::from($currentDefinition) }},
        starters: {{ Js::from($starters) }},
        preview: '',
        previewing: false,
        loadStarter() {
            this.definition = JSON.stringify(this.starters[this.type], null, 4);
            this.refreshPreview();
        },
        async refreshPreview() {
            this.previewing = true;

            try {
                const response = await fetch('{{ route('meta.templates.preview') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=&quot;csrf-token&quot;]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ type: this.type, definition: this.definition }),
                });

                const result = await response.json();

                this.preview = result.html ?? '';
            } catch (error) {
                this.preview = '<p class=&quot;p-4 text-sm text-rose-600&quot;>{{ __('The preview could not be loaded.') }}</p>';
            } finally {
                this.previewing = false;
            }
        },
     }"
     x-init="refreshPreview()"
     class="grid gap-6 lg:grid-cols-2">

    <div class="space-y-4">
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name"
                          name="name"
                          type="text"
                          class="mt-1 block w-full"
                          :value="old('name', $template?->name)"
                          required />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="type" :value="__('Type')" />
            <select id="type"
                    name="type"
                    x-model="type"
                    @change="loadStarter()"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @foreach ($types as $type)
                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-gray-500">
                @foreach ($types as $type)
                    <span x-show="type === '{{ $type->value }}'" x-cloak>{{ $type->description() }}</span>
                @endforeach
            </p>
            <x-input-error :messages="$errors->get('type')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="platform" :value="__('Platform')" />
            <select id="platform"
                    name="platform"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">{{ __('Both — Facebook and Instagram') }}</option>
                @foreach ($platforms as $platform)
                    <option value="{{ $platform->value }}" @selected(old('platform', $template?->platform?->value) === $platform->value)>
                        {{ ucfirst($platform->value) }}
                    </option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-gray-500">
                {{ __('Instagram Direct only accepts generic, button and product templates.') }}
            </p>
            <x-input-error :messages="$errors->get('platform')" class="mt-2" />
        </div>

        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="definition" :value="__('Definition')" />
                <button type="button"
                        @click="loadStarter()"
                        class="text-xs font-medium text-indigo-600 hover:text-indigo-500">
                    {{ __('Reset to example') }}
                </button>
            </div>

            <textarea id="definition"
                      name="definition"
                      rows="18"
                      x-model="definition"
                      @input.debounce.600ms="refreshPreview()"
                      spellcheck="false"
                      class="mt-1 block w-full rounded-md border-gray-300 font-mono text-xs shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>

            <p class="mt-1 text-xs text-gray-500">
                {{ __("Meta's own field names.") }}
                {{ __('Wrap anything that changes per send in') }}
                <code class="rounded bg-gray-100 px-1">@{{ variable }}</code>
                {{ __('— those become the inputs shown when sending.') }}
            </p>

            <x-input-error :messages="$errors->get('definition')" class="mt-2" />
        </div>

        <label class="flex items-center gap-2">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox"
                   name="is_active"
                   value="1"
                   @checked(old('is_active', $template?->is_active ?? true))
                   class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
            <span class="text-sm text-gray-700">{{ __('Available in conversations') }}</span>
        </label>
    </div>

    <div>
        <p class="text-sm font-medium text-gray-700">{{ __('Preview') }}</p>
        <p class="text-xs text-gray-500">
            {{ __('Drawn the way Messenger and Instagram draw it. Unfilled variables show their own name.') }}
        </p>

        <div class="sticky top-6 mt-2 rounded-xl border border-gray-200 p-2"
             :class="previewing && 'opacity-50'">
            <div x-html="preview"></div>
        </div>
    </div>
</div>
