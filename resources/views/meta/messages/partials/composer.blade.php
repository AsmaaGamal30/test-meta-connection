@php
    use App\Services\Templates\TemplateVariableResolver;

    /** Turn "buttons.0.title" into "Buttons › 1 › Title" for the field editor. */
    $fieldLabel = fn (string $path): string => collect(explode('.', $path))
        ->map(fn (string $segment): string => is_numeric($segment)
            ? (string) ($segment + 1)
            : ucfirst(str_replace('_', ' ', $segment)))
        ->implode(' › ');

    /** Everything the picker needs to render its inputs without a round trip. */
    $templateOptions = $templates->map(fn ($template) => [
        'id' => $template->id,
        'name' => $template->name,
        'type' => $template->type->value,
        'type_label' => $template->type->label(),
        'variables' => $template->variables(),
        'fields' => collect(TemplateVariableResolver::leaves($template->definition))
            ->map(fn (string $value, string $path) => [
                'path' => $path,
                'label' => $fieldLabel($path),
                'value' => $value,
            ])
            ->values(),
    ])->values();
@endphp

<div class="mt-6 rounded-xl border border-gray-200 bg-white shadow-sm"
     x-data="{
         tab: '{{ $errors->hasAny(['message_template_id', 'overrides']) ? 'template' : 'text' }}',
         templates: {{ Js::from($templateOptions) }},
         selectedId: '{{ old('message_template_id') }}',
         variables: {{ Js::from(old('variables', new stdClass)) }},
         overrides: {{ Js::from(old('overrides', new stdClass)) }},
         customising: false,
         preview: '',
         previewing: false,
         get selected() {
             return this.templates.find((template) => String(template.id) === String(this.selectedId)) ?? null;
         },
         selectTemplate() {
             this.variables = {};
             this.overrides = {};
             this.customising = false;
             this.refreshPreview();
         },
         resetField(path) {
             delete this.overrides[path];
             this.refreshPreview();
         },
         async refreshPreview() {
             if (! this.selected) {
                 this.preview = '';

                 return;
             }

             this.previewing = true;

             try {
                 const response = await fetch('{{ route('meta.templates.preview') }}', {
                     method: 'POST',
                     headers: {
                         'Content-Type': 'application/json',
                         'X-CSRF-TOKEN': document.querySelector('meta[name=&quot;csrf-token&quot;]').content,
                         'Accept': 'application/json',
                     },
                     body: JSON.stringify({
                         message_template_id: this.selected.id,
                         variables: this.variables,
                         overrides: this.overrides,
                     }),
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
     x-init="if (selectedId) { refreshPreview() }">

    <div class="flex gap-1 border-b border-gray-200 px-4 pt-3">
        @foreach ([
            'text' => __('Text'),
            'media' => __('Photo, video, audio or file'),
            'template' => __('Template'),
        ] as $key => $label)
            <button type="button"
                    @click="tab = '{{ $key }}'"
                    :class="tab === '{{ $key }}' ? 'border-gray-900 text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-700'"
                    class="border-b-2 px-3 pb-2 text-sm font-medium transition">
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- Text --}}
    <form method="POST"
          action="{{ route('meta.messages.send', $conversation) }}"
          x-show="tab === 'text'"
          class="p-4"
          x-cloak>
        @csrf

        <label for="body" class="sr-only">{{ __('Message') }}</label>
        <textarea id="body"
                  name="body"
                  rows="3"
                  maxlength="{{ $conversation->platform === \App\Enums\SocialPlatform::Instagram ? 1000 : 2000 }}"
                  placeholder="{{ __('Write a message…') }}"
                  class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-gray-900 focus:ring-gray-900">{{ old('body') }}</textarea>

        <x-input-error :messages="$errors->get('body')" class="mt-2" />

        <div class="mt-3 flex items-center justify-between">
            <p class="text-xs text-gray-400">
                {{ __('Meta only allows a reply within 24 hours of the last customer message.') }}
            </p>

            <x-primary-button>{{ __('Send') }}</x-primary-button>
        </div>
    </form>

    {{-- Media --}}
    <form method="POST"
          action="{{ route('meta.messages.send', $conversation) }}"
          enctype="multipart/form-data"
          x-show="tab === 'media'"
          class="p-4"
          x-cloak>
        @csrf

        <label for="attachment" class="block text-sm font-medium text-gray-700">
            {{ __('Attach a photo, video, audio clip or document') }}
        </label>

        <input id="attachment"
               type="file"
               name="attachment"
               accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.zip"
               class="mt-2 block w-full rounded-lg border border-gray-300 p-2 text-sm shadow-sm file:mr-3 file:rounded-md file:border-0 file:bg-gray-900 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-white">

        <x-input-error :messages="$errors->get('attachment')" class="mt-2" />

        <div class="mt-3 flex items-center justify-between">
            <p class="text-xs text-gray-400">
                {{ __('Images up to 8MB; video, audio and files up to 25MB.') }}
            </p>

            <x-primary-button>{{ __('Send file') }}</x-primary-button>
        </div>
    </form>

    {{-- Template --}}
    <form method="POST"
          action="{{ route('meta.messages.send-template', $conversation) }}"
          x-show="tab === 'template'"
          class="p-4"
          x-cloak>
        @csrf

        @if ($templates->isEmpty())
            <div class="rounded-lg border border-dashed border-gray-300 px-4 py-8 text-center">
                <p class="text-sm font-medium text-gray-900">{{ __('No templates yet') }}</p>
                <p class="mx-auto mt-1 max-w-sm text-sm text-gray-500">
                    {{ __('Templates you build become sendable here, filtered to the ones :platform accepts.', ['platform' => ucfirst($conversation->platform->value)]) }}
                </p>
                <a href="{{ route('meta.templates.create') }}"
                   class="mt-4 inline-flex rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-gray-800">
                    {{ __('Build a template') }}
                </a>
            </div>
        @else
            <div class="grid gap-4 lg:grid-cols-2">
                <div>
                    <label for="message_template_id" class="block text-sm font-medium text-gray-700">
                        {{ __('Template') }}
                    </label>

                    <select id="message_template_id"
                            name="message_template_id"
                            x-model="selectedId"
                            @change="selectTemplate()"
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-gray-900 focus:ring-gray-900">
                        <option value="">{{ __('Choose a template…') }}</option>
                        @foreach ($templates as $template)
                            <option value="{{ $template->id }}" @selected(old('message_template_id') == $template->id)>
                                {{ $template->name }} — {{ $template->type->label() }}
                            </option>
                        @endforeach
                    </select>

                    <x-input-error :messages="$errors->get('message_template_id')" class="mt-2" />

                    {{-- Values for the placeholders the template declares. --}}
                    <template x-if="selected && selected.variables.length">
                        <div class="mt-4 space-y-3">
                            <p class="text-sm font-medium text-gray-700">{{ __('Variables') }}</p>

                            <template x-for="variable in selected.variables" :key="variable">
                                <div>
                                    <label :for="'variable-' + variable"
                                           class="block text-xs font-medium text-gray-500"
                                           x-text="variable"></label>
                                    <input :id="'variable-' + variable"
                                           type="text"
                                           :name="'variables[' + variable + ']'"
                                           x-model="variables[variable]"
                                           @input.debounce.400ms="refreshPreview()"
                                           class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-gray-900 focus:ring-gray-900">
                                </div>
                            </template>
                        </div>
                    </template>

                    {{-- Edits that apply to this one send, leaving the saved template alone. --}}
                    <template x-if="selected">
                        <div class="mt-4">
                            <button type="button"
                                    @click="customising = ! customising"
                                    class="flex items-center gap-1 text-sm font-medium text-indigo-600 hover:text-indigo-500">
                                <svg class="size-4 transition" :class="customising && 'rotate-90'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                </svg>
                                {{ __('Customise this send') }}
                            </button>

                            <div x-show="customising" x-cloak class="mt-3 space-y-3 rounded-lg bg-gray-50 p-3">
                                <p class="text-xs text-gray-500">
                                    {{ __('Change the wording, links or images for this message only. The saved template is untouched.') }}
                                </p>

                                <template x-for="field in selected.fields" :key="field.path">
                                    <div>
                                        <div class="flex items-center justify-between gap-2">
                                            <label :for="'field-' + field.path"
                                                   class="block text-xs font-medium text-gray-500"
                                                   x-text="field.label"></label>

                                            <button type="button"
                                                    x-show="overrides[field.path] !== undefined"
                                                    @click="resetField(field.path)"
                                                    class="text-[11px] text-gray-400 hover:text-gray-600">
                                                {{ __('Reset') }}
                                            </button>
                                        </div>

                                        <input :id="'field-' + field.path"
                                               type="text"
                                               :name="'overrides[' + field.path + ']'"
                                               :value="overrides[field.path] ?? field.value"
                                               @input.debounce.500ms="overrides[field.path] = $event.target.value; refreshPreview()"
                                               class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-gray-900 focus:ring-gray-900">
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    <x-input-error :messages="$errors->get('overrides')" class="mt-2" />

                    @foreach ($errors->get('variables.*') as $messages)
                        <x-input-error :messages="$messages" class="mt-2" />
                    @endforeach
                </div>

                <div>
                    <p class="text-sm font-medium text-gray-700">{{ __('Preview') }}</p>

                    <div class="mt-1 min-h-40 rounded-lg border border-gray-200 p-2 transition"
                         :class="previewing && 'opacity-50'">
                        <template x-if="! selected">
                            <p class="px-2 py-12 text-center text-sm text-gray-400">
                                {{ __('Pick a template to see how it will look.') }}
                            </p>
                        </template>

                        <div x-html="preview"></div>
                    </div>
                </div>
            </div>

            <div class="mt-4 flex items-center justify-end">
                <x-primary-button ::disabled="! selected">{{ __('Send template') }}</x-primary-button>
            </div>
        @endif
    </form>
</div>
