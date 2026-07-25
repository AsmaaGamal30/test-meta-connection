<?php

use App\Enums\MessageType;
use App\Enums\SocialPlatform;
use App\Enums\TemplateType;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\SocialPage;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
});

it('requires authentication to manage templates', function () {
    $this->get(route('meta.templates.index'))->assertRedirect(route('login'));
});

it('lists only the templates the user owns', function () {
    $own = MessageTemplate::factory()->for($this->user)->create(['name' => 'Order shipped']);
    $other = MessageTemplate::factory()->create(['name' => 'Someone elses']);

    $this->actingAs($this->user)
        ->get(route('meta.templates.index'))
        ->assertOk()
        ->assertSee($own->name)
        ->assertDontSee($other->name);
});

it('renders the builder with an example definition for every type', function () {
    $response = $this->actingAs($this->user)->get(route('meta.templates.create'))->assertOk();

    foreach (TemplateType::cases() as $type) {
        $response->assertSee($type->label());
    }
});

it('renders the builder for an existing template', function () {
    $template = MessageTemplate::factory()->for($this->user)->ofType(TemplateType::Receipt)->create();

    $this->actingAs($this->user)
        ->get(route('meta.templates.edit', $template))
        ->assertOk()
        ->assertSee($template->name);
});

it('creates a template from a definition', function () {
    $this->actingAs($this->user)
        ->post(route('meta.templates.store'), [
            'name' => 'Order shipped',
            'type' => TemplateType::Button->value,
            'definition' => json_encode([
                'text' => 'Hi {{ customer_name }}, order {{ order_number }} is on its way.',
                'buttons' => [
                    ['type' => 'web_url', 'title' => 'Track', 'url' => 'https://example.com/o/{{ order_number }}'],
                ],
            ]),
            'is_active' => '1',
        ])
        ->assertRedirect(route('meta.templates.index'));

    $template = MessageTemplate::query()->sole();

    expect($template->type)->toBe(TemplateType::Button)
        ->and($template->variables())->toBe(['customer_name', 'order_number']);
});

it('rejects a definition Meta would refuse', function () {
    $this->actingAs($this->user)
        ->post(route('meta.templates.store'), [
            'name' => 'Too many buttons',
            'type' => TemplateType::Button->value,
            'definition' => json_encode([
                'text' => 'Pick one',
                'buttons' => array_fill(0, 4, ['type' => 'postback', 'title' => 'Go', 'payload' => 'GO']),
            ]),
        ])
        ->assertSessionHasErrors('definition');

    expect(MessageTemplate::query()->count())->toBe(0);
});

it('rejects a template type the chosen platform does not support', function () {
    $this->actingAs($this->user)
        ->post(route('meta.templates.store'), [
            'name' => 'Instagram receipt',
            'type' => TemplateType::Receipt->value,
            'platform' => SocialPlatform::Instagram->value,
            'definition' => json_encode(['order_number' => 'A-1', 'summary' => ['total_cost' => 10]]),
        ])
        ->assertSessionHasErrors('type');
});

it('rejects a definition that is not valid json', function () {
    $this->actingAs($this->user)
        ->post(route('meta.templates.store'), [
            'name' => 'Broken',
            'type' => TemplateType::Button->value,
            'definition' => '{not json',
        ])
        ->assertSessionHasErrors('definition');
});

it('updates and deletes a template', function () {
    $template = MessageTemplate::factory()->for($this->user)->create(['name' => 'Old name']);

    $this->actingAs($this->user)
        ->put(route('meta.templates.update', $template), [
            'name' => 'New name',
            'type' => $template->type->value,
            'definition' => json_encode($template->definition),
        ])
        ->assertRedirect(route('meta.templates.index'));

    expect($template->fresh()->name)->toBe('New name');

    $this->actingAs($this->user)
        ->delete(route('meta.templates.destroy', $template))
        ->assertRedirect(route('meta.templates.index'));

    expect(MessageTemplate::query()->count())->toBe(0);
});

it('forbids editing a template owned by someone else', function () {
    $template = MessageTemplate::factory()->create();

    $this->actingAs($this->user)
        ->get(route('meta.templates.edit', $template))
        ->assertForbidden();
});

it('previews a definition the way Meta will draw it', function () {
    $response = $this->actingAs($this->user)
        ->postJson(route('meta.templates.preview'), [
            'type' => TemplateType::Generic->value,
            'definition' => json_encode([
                'cards' => [[
                    'title' => '{{ product_name }}',
                    'subtitle' => 'Only {{ price }}',
                    'buttons' => [['type' => 'postback', 'title' => 'Buy', 'payload' => 'BUY']],
                ]],
            ]),
            'variables' => ['product_name' => 'Linen shirt'],
        ])
        ->assertOk()
        ->assertJson(['ok' => true]);

    // JSON, not a bare HTML body: a tunnelling proxy would intercept a request
    // that asked for text/html and answer with its own page instead.
    expect($response->json('html'))->toContain('Linen shirt')
        // An unfilled variable previews as its own name rather than as raw syntax.
        ->toContain('Only price')
        ->toContain('Buy');
});

it('previews a saved template with per-send edits applied', function () {
    $template = MessageTemplate::factory()->for($this->user)->ofType(TemplateType::Button)->create();

    $response = $this->actingAs($this->user)
        ->postJson(route('meta.templates.preview'), [
            'message_template_id' => $template->id,
            'variables' => ['customer_name' => 'Alice', 'order_number' => 'A-1001'],
            'overrides' => ['text' => 'Hey {{ customer_name }}, order {{ order_number }} just shipped.'],
        ])
        ->assertOk();

    expect($response->json('html'))->toContain('Hey Alice, order A-1001 just shipped.');
});

it('explains why a definition cannot be previewed', function () {
    $response = $this->actingAs($this->user)
        ->postJson(route('meta.templates.preview'), [
            'type' => TemplateType::Generic->value,
            'definition' => json_encode(['cards' => []]),
        ])
        ->assertOk()
        ->assertJson(['ok' => false]);

    expect($response->json('html'))->toContain('cannot be sent yet');
});

it('offers a conversation only the templates its platform accepts', function () {
    $page = SocialPage::factory()->for($this->user)->create(['platform' => SocialPlatform::Instagram]);
    $conversation = Conversation::factory()->for($page)->create(['platform' => SocialPlatform::Instagram]);

    $usable = MessageTemplate::factory()->for($this->user)->ofType(TemplateType::Generic)->create(['name' => 'Carousel promo']);
    $unusable = MessageTemplate::factory()->for($this->user)->ofType(TemplateType::Receipt)->create(['name' => 'Order receipt']);
    $inactive = MessageTemplate::factory()->for($this->user)->ofType(TemplateType::Button)->inactive()->create(['name' => 'Retired prompt']);

    $this->actingAs($this->user)
        ->get(route('meta.messages.show', $conversation))
        ->assertOk()
        ->assertSee($usable->name)
        ->assertDontSee($unusable->name)
        ->assertDontSee($inactive->name);
});

it('renders a sent template in the thread the way Meta draws it', function () {
    $page = SocialPage::factory()->for($this->user)->create();
    $conversation = Conversation::factory()->for($page)->create();

    Message::factory()->for($conversation)->outgoing()->create([
        'type' => MessageType::Template,
        'template_type' => TemplateType::Generic,
        'body' => null,
        'payload' => [
            'attachment' => [
                'type' => 'template',
                'payload' => [
                    'template_type' => 'generic',
                    'elements' => [[
                        'title' => 'Linen shirt',
                        'subtitle' => 'Only $49',
                        'buttons' => [['type' => 'web_url', 'title' => 'View item', 'url' => 'https://example.com']],
                    ]],
                ],
            ],
            'quick_replies' => [['content_type' => 'text', 'title' => 'Something else', 'payload' => 'MORE']],
        ],
    ]);

    $this->actingAs($this->user)
        ->get(route('meta.messages.show', $conversation))
        ->assertOk()
        ->assertSee('Linen shirt')
        ->assertSee('Only $49')
        ->assertSee('View item')
        ->assertSee('Something else');
});
