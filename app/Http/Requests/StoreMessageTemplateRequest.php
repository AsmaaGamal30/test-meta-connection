<?php

namespace App\Http\Requests;

use App\Enums\SocialPlatform;
use App\Enums\TemplateType;
use App\Services\Templates\TemplateFactory;
use App\Services\Templates\TemplateVariableResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreMessageTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The definition arrives as JSON text from the editor; decoding it here
     * lets the rules below see a real array.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('definition'))) {
            $this->merge(['definition' => json_decode($this->input('definition'), associative: true)]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $template = $this->route('messageTemplate');

        return [
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('message_templates', 'name')
                    ->where('user_id', $this->user()->id)
                    ->ignore($template),
            ],
            'type' => ['required', Rule::enum(TemplateType::class)],
            'platform' => ['nullable', Rule::enum(SocialPlatform::class)],
            'definition' => ['required', 'array'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * A definition that Meta would reject is worth catching here rather than at
     * send time, so the template is validated by building it for real.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $type = TemplateType::from($this->string('type')->toString());
                $platform = $this->filled('platform') ? SocialPlatform::from($this->string('platform')->toString()) : null;

                if ($platform && ! $type->isSupportedOn($platform)) {
                    $validator->errors()->add('type', __(':type templates are not supported on :platform.', [
                        'type' => $type->label(),
                        'platform' => ucfirst($platform->value),
                    ]));

                    return;
                }

                try {
                    app(TemplateFactory::class)
                        ->make($type, $this->definitionWithSampleValues())
                        ->validate();
                } catch (\Throwable $e) {
                    $validator->errors()->add('definition', $e->getMessage());
                }
            },
        ];
    }

    /**
     * The definition with placeholders swapped for a stand-in value.
     *
     * A raw `{{ sku }}` inside a button URL is not a valid URL, so validating
     * the template as written would reject a perfectly good definition.
     *
     * @return array<string, mixed>
     */
    private function definitionWithSampleValues(): array
    {
        $definition = $this->array('definition');

        $values = array_fill_keys(TemplateVariableResolver::extract($definition), 'sample');

        return TemplateVariableResolver::substitute($definition, $values);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'definition.required' => __('The template definition must be valid JSON.'),
            'definition.array' => __('The template definition must be valid JSON.'),
        ];
    }
}
