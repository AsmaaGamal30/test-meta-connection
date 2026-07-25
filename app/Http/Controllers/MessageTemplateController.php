<?php

namespace App\Http\Controllers;

use App\Enums\SocialPlatform;
use App\Enums\TemplateType;
use App\Http\Requests\StoreMessageTemplateRequest;
use App\Models\MessageTemplate;
use App\Repositories\Contracts\MessageTemplateRepositoryInterface;
use App\Services\Templates\TemplateStarters;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MessageTemplateController extends Controller
{
    public function __construct(private readonly MessageTemplateRepositoryInterface $templates) {}

    public function index(Request $request): View
    {
        return view('meta.templates.index', [
            'templates' => $this->templates->allForUser($request->user()),
        ]);
    }

    public function create(): View
    {
        return view('meta.templates.create', $this->formData());
    }

    public function store(StoreMessageTemplateRequest $request): RedirectResponse
    {
        $template = $this->templates->create($request->user(), $request->validated());

        return redirect()
            ->route('meta.templates.index')
            ->with('status', __('Template ":name" created.', ['name' => $template->name]));
    }

    public function edit(Request $request, MessageTemplate $messageTemplate): View
    {
        $this->authorizeTemplate($request, $messageTemplate);

        return view('meta.templates.edit', [...$this->formData(), 'template' => $messageTemplate]);
    }

    public function update(StoreMessageTemplateRequest $request, MessageTemplate $messageTemplate): RedirectResponse
    {
        $this->authorizeTemplate($request, $messageTemplate);

        $this->templates->update($messageTemplate, $request->validated());

        return redirect()
            ->route('meta.templates.index')
            ->with('status', __('Template ":name" updated.', ['name' => $messageTemplate->name]));
    }

    public function destroy(Request $request, MessageTemplate $messageTemplate): RedirectResponse
    {
        $this->authorizeTemplate($request, $messageTemplate);

        $this->templates->delete($messageTemplate);

        return redirect()
            ->route('meta.templates.index')
            ->with('status', __('Template deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return [
            'types' => TemplateType::cases(),
            'platforms' => SocialPlatform::cases(),
            'starters' => TemplateStarters::all(),
        ];
    }

    private function authorizeTemplate(Request $request, MessageTemplate $template): void
    {
        abort_unless($template->user_id === $request->user()->id, 403);
    }
}
