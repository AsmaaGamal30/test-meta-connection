<?php

namespace App\Http\Controllers;

use App\Enums\TemplateType;
use App\Models\MessageTemplate;
use App\Services\Templates\TemplateFactory;
use App\Services\Templates\TemplateVariableResolver;
use AsmaaGamal\MetaMessaging\Messages\QuickReply;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Renders a template the way Meta will draw it.
 *
 * The preview goes through the same factory and the same Blade components the
 * conversation thread uses, so what is previewed is what gets delivered.
 */
class TemplatePreviewController extends Controller
{
    public function __construct(private readonly TemplateFactory $templates) {}

    /**
     * The rendered preview is returned as JSON rather than as a bare HTML
     * body: tunnelling proxies (ngrok among them) intercept requests that ask
     * for text/html and answer with their own interstitial instead.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message_template_id' => ['nullable', 'integer'],
            'type' => ['nullable', 'string'],
            'definition' => ['nullable'],
            'variables' => ['array'],
            'variables.*' => ['nullable', 'string'],
            'overrides' => ['array'],
            'overrides.*' => ['nullable', 'string'],
        ]);

        try {
            [$type, $definition] = $this->resolveDefinition($request);

            $definition = TemplateVariableResolver::applyOverrides($definition, $validated['overrides'] ?? []);

            $definition = TemplateVariableResolver::substitute(
                $definition,
                $this->previewValues($definition, $validated['variables'] ?? []),
            );

            $template = $this->templates->make($type, $definition);
            $template->validate();

            $payload = ['attachment' => ['type' => 'template', 'payload' => $template->toPayload()]];

            $quickReplies = array_map(
                static fn (QuickReply $reply): array => $reply->toPayload(),
                $this->templates->quickReplies($definition),
            );

            if ($quickReplies !== []) {
                $payload['quick_replies'] = $quickReplies;
            }

            return response()->json([
                'ok' => true,
                'html' => view('meta.templates.partials.preview', compact('payload'))->render(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'html' => view('meta.templates.partials.preview-error', ['message' => $e->getMessage()])->render(),
            ]);
        }
    }

    /**
     * A preview is useful before every variable is filled in, so anything left
     * blank falls back to the variable's own name.
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, string|null>  $values
     * @return array<string, string>
     */
    private function previewValues(array $definition, array $values): array
    {
        $resolved = [];

        foreach (TemplateVariableResolver::extract($definition) as $variable) {
            $resolved[$variable] = filled($values[$variable] ?? null)
                ? (string) $values[$variable]
                : $variable;
        }

        return $resolved;
    }

    /**
     * Preview either a saved template or the definition currently in the editor.
     *
     * @return array{0: TemplateType, 1: array<string, mixed>}
     */
    private function resolveDefinition(Request $request): array
    {
        if ($request->filled('message_template_id')) {
            $template = MessageTemplate::query()
                ->where('user_id', $request->user()->id)
                ->findOrFail($request->integer('message_template_id'));

            return [$template->type, $template->definition];
        }

        $definition = $request->input('definition');

        if (is_string($definition)) {
            $definition = json_decode($definition, associative: true, flags: JSON_THROW_ON_ERROR);
        }

        return [
            TemplateType::from($request->string('type')->toString()),
            is_array($definition) ? $definition : [],
        ];
    }
}
