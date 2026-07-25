<?php

namespace App\Http\Requests;

use App\Models\MessageTemplate;
use App\Services\Templates\TemplateVariableResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SendTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'message_template_id' => [
                'required',
                Rule::exists('message_templates', 'id')->where('user_id', $this->user()->id),
            ],
            // Keys are the template's own variable names, so they cannot be
            // listed up front; each value is a plain string substitution.
            'variables' => ['array'],
            'variables.*' => ['nullable', 'string', 'max:500'],
            // Per-send edits to the template's own fields, keyed by dot-path.
            'overrides' => ['array'],
            'overrides.*' => ['nullable', 'string', 'max:2000'],
            'reply_to_mid' => ['nullable', 'string'],
        ];
    }

    /**
     * Every variable the chosen template declares must be filled, otherwise the
     * placeholder would be sent to the customer verbatim.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $template = $this->template();

                if (! $template) {
                    return;
                }

                $values = $this->input('variables', []);

                foreach ($template->variables() as $variable) {
                    if (blank($values[$variable] ?? null)) {
                        $validator->errors()->add(
                            "variables.{$variable}",
                            __('The :variable value is required.', ['variable' => $variable]),
                        );
                    }
                }

                // A per-send edit can introduce a placeholder of its own; no
                // customer should ever receive raw template syntax.
                $leftover = TemplateVariableResolver::extract(TemplateVariableResolver::compose(
                    $template->definition,
                    $this->fieldOverrides(),
                    $this->variableValues(),
                ));

                if ($leftover !== []) {
                    $validator->errors()->add('overrides', __('These placeholders have no value yet: :names', [
                        'names' => implode(', ', $leftover),
                    ]));
                }
            },
        ];
    }

    public function template(): ?MessageTemplate
    {
        return MessageTemplate::query()
            ->where('user_id', $this->user()->id)
            ->find($this->input('message_template_id'));
    }

    /**
     * @return array<string, string>
     */
    public function variableValues(): array
    {
        return array_map(
            static fn (mixed $value): string => (string) $value,
            $this->input('variables', []),
        );
    }

    /**
     * Field edits that apply to this send only, with untouched fields dropped
     * so the saved template stays the source of truth for the rest.
     *
     * @return array<string, string>
     */
    public function fieldOverrides(): array
    {
        return array_filter(
            array_map(
                static fn (mixed $value): string => (string) $value,
                $this->input('overrides', []),
            ),
            static fn (string $value): bool => $value !== '',
        );
    }
}
