<?php

use App\Enums\AttachmentType;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Enums\SocialPlatform;
use App\Enums\TemplateType;
use App\Models\Conversation;
use App\Models\MessageTemplate;
use App\Models\SocialPage;
use App\Models\User;
use AsmaaGamal\MetaMessaging\Facades\Meta;
use AsmaaGamal\MetaMessaging\Transport\MetaRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Meta::fake();

    $this->user = User::factory()->create();
    $this->page = SocialPage::factory()->for($this->user)->create(['platform' => SocialPlatform::Facebook]);
    $this->conversation = Conversation::factory()->for($this->page)->create([
        'platform' => SocialPlatform::Facebook,
        'participant_id' => '7080200000',
    ]);
});

it('sends a text message and stores it in the thread', function () {
    $this->actingAs($this->user)
        ->post(route('meta.messages.send', $this->conversation), ['body' => 'Yes, until 8pm!'])
        ->assertRedirect();

    Meta::assertSent(fn (MetaRequest $request) => $request->payload['recipient']['id'] === '7080200000'
        && $request->payload['message']['text'] === 'Yes, until 8pm!');

    $message = $this->conversation->messages()->sole();

    expect($message->type)->toBe(MessageType::Text)
        ->and($message->status)->toBe(MessageStatus::Sent)
        ->and($message->sender_id)->toBe($this->page->page_id)
        ->and($message->receiver_id)->toBe('7080200000')
        ->and($message->mid)->not->toBeNull();
});

it('renders a sent image as an image, not as a template', function () {
    Storage::fake('public');

    $this->actingAs($this->user)
        ->post(route('meta.messages.send', $this->conversation), [
            'attachment' => UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg'),
        ]);

    // The stored payload has an attachment.payload of its own — a URL, not a
    // template — which must never be drawn as one.
    expect($this->conversation->messages()->sole()->templatePayload())->toBeNull();

    $this->actingAs($this->user)
        ->get(route('meta.messages.show', $this->conversation))
        ->assertOk()
        ->assertDontSee('Unsupported template');
});

it('sends an uploaded pdf as a file attachment', function () {
    Storage::fake('public');

    $this->actingAs($this->user)
        ->post(route('meta.messages.send', $this->conversation), [
            'attachment' => UploadedFile::fake()->create('invoice.pdf', 120, 'application/pdf'),
        ])
        ->assertRedirect();

    Meta::assertSent(fn (MetaRequest $request) => $request->payload['message']['attachment']['type'] === 'file');

    $message = $this->conversation->messages()->sole();

    expect($message->type)->toBe(MessageType::File)
        ->and($message->attachments)->toHaveCount(1)
        ->and($message->attachments->first()->type)->toBe(AttachmentType::File)
        ->and($message->attachments->first()->is_downloaded)->toBeTrue();
});

it('sends images, videos and audio with the matching attachment type', function (string $filename, string $mime, AttachmentType $expected) {
    Storage::fake('public');

    $this->actingAs($this->user)
        ->post(route('meta.messages.send', $this->conversation), [
            'attachment' => UploadedFile::fake()->create($filename, 100, $mime),
        ])
        ->assertRedirect();

    Meta::assertSent(fn (MetaRequest $request) => $request->payload['message']['attachment']['type'] === $expected->value);

    expect($this->conversation->messages()->sole()->attachments->first()->type)->toBe($expected);
})->with([
    ['photo.jpg', 'image/jpeg', AttachmentType::Image],
    ['clip.mp4', 'video/mp4', AttachmentType::Video],
    ['voice.mp3', 'audio/mpeg', AttachmentType::Audio],
]);

it('rejects a send carrying both text and an attachment', function () {
    Storage::fake('public');

    $this->actingAs($this->user)
        ->post(route('meta.messages.send', $this->conversation), [
            'body' => 'Here you go',
            'attachment' => UploadedFile::fake()->create('invoice.pdf', 120, 'application/pdf'),
        ])
        ->assertSessionHasErrors('attachment');

    expect($this->conversation->messages()->count())->toBe(0);
});

it('records a rejected send with the reason Meta gave', function () {
    Meta::fake()->respondWithError(10, 'This message is sent outside of allowed window.', subcode: 2018278);

    $this->actingAs($this->user)
        ->post(route('meta.messages.send', $this->conversation), ['body' => 'Are you still there?'])
        ->assertSessionHas('error');

    $message = $this->conversation->messages()->sole();

    expect($message->status)->toBe(MessageStatus::Failed)
        ->and($message->mid)->toBeNull()
        ->and($message->error_message)->not->toBeEmpty();
});

it('forbids sending into a conversation on another user page', function () {
    $conversation = Conversation::factory()->create();

    $this->actingAs($this->user)
        ->post(route('meta.messages.send', $conversation), ['body' => 'Hello'])
        ->assertForbidden();
});

it('sends a saved template with its variables filled in', function () {
    $template = MessageTemplate::factory()->for($this->user)->ofType(TemplateType::Button)->create();

    $this->actingAs($this->user)
        ->post(route('meta.messages.send-template', $this->conversation), [
            'message_template_id' => $template->id,
            'variables' => [
                'customer_name' => 'Alice',
                'order_number' => 'A-1001',
            ],
        ])
        ->assertRedirect();

    Meta::assertSent(function (MetaRequest $request) {
        $payload = $request->payload['message']['attachment']['payload'];

        return $payload['template_type'] === 'button'
            && str_contains($payload['text'], 'Hi Alice')
            && str_contains($payload['text'], 'A-1001')
            && $payload['buttons'][0]['url'] === 'https://example.com/orders/A-1001';
    });

    $message = $this->conversation->messages()->sole();

    expect($message->type)->toBe(MessageType::Template)
        ->and($message->template_type)->toBe(TemplateType::Button)
        ->and($message->templatePayload()['template_type'])->toBe('button');
});

it('sends a template with its wording changed for this send only', function () {
    $template = MessageTemplate::factory()->for($this->user)->ofType(TemplateType::Button)->create();

    $this->actingAs($this->user)
        ->post(route('meta.messages.send-template', $this->conversation), [
            'message_template_id' => $template->id,
            'variables' => ['customer_name' => 'Alice', 'order_number' => 'A-1001'],
            'overrides' => [
                'text' => 'Hey {{ customer_name }}, order {{ order_number }} just shipped!',
                'buttons.0.title' => 'See progress',
            ],
        ])
        ->assertRedirect();

    Meta::assertSent(function (MetaRequest $request) {
        $payload = $request->payload['message']['attachment']['payload'];

        return $payload['text'] === 'Hey Alice, order A-1001 just shipped!'
            && $payload['buttons'][0]['title'] === 'See progress';
    });

    // The saved template keeps its original wording.
    expect($template->fresh()->definition['buttons'][0]['title'])->toBe('Track order');
});

it('will not send an edit that leaves a placeholder unfilled', function () {
    $template = MessageTemplate::factory()->for($this->user)->ofType(TemplateType::Button)->create();

    $this->actingAs($this->user)
        ->post(route('meta.messages.send-template', $this->conversation), [
            'message_template_id' => $template->id,
            'variables' => ['customer_name' => 'Alice', 'order_number' => 'A-1001'],
            'overrides' => ['text' => 'Hi {{ nickname }}, your parcel is close.'],
        ])
        ->assertSessionHasErrors('overrides');

    Meta::assertNothingSent();
});

it('will not let an override introduce structure the template never had', function () {
    $template = MessageTemplate::factory()->for($this->user)->ofType(TemplateType::Button)->create();

    $this->actingAs($this->user)
        ->post(route('meta.messages.send-template', $this->conversation), [
            'message_template_id' => $template->id,
            'variables' => ['customer_name' => 'Alice', 'order_number' => 'A-1001'],
            'overrides' => ['buttons.5.title' => 'Sneaky', 'text' => 'Hello Alice'],
        ])
        ->assertRedirect();

    Meta::assertSent(fn (MetaRequest $request) => count($request->payload['message']['attachment']['payload']['buttons']) === 2);
});

it('will not send a template with a variable left blank', function () {
    $template = MessageTemplate::factory()->for($this->user)->ofType(TemplateType::Button)->create();

    $this->actingAs($this->user)
        ->post(route('meta.messages.send-template', $this->conversation), [
            'message_template_id' => $template->id,
            'variables' => ['customer_name' => 'Alice'],
        ])
        ->assertSessionHasErrors('variables.order_number');

    Meta::assertNothingSent();
});

it('sends a generic template carousel with its quick replies', function () {
    $template = MessageTemplate::factory()->for($this->user)->ofType(TemplateType::Generic)->create();

    $this->actingAs($this->user)
        ->post(route('meta.messages.send-template', $this->conversation), [
            'message_template_id' => $template->id,
            'variables' => ['product_name' => 'Linen shirt', 'price' => '$49', 'sku' => 'LS-1'],
        ])
        ->assertRedirect();

    Meta::assertSent(function (MetaRequest $request) {
        $message = $request->payload['message'];

        return $message['attachment']['payload']['elements'][0]['title'] === 'Linen shirt'
            && $message['quick_replies'][0]['payload'] === 'BROWSE_MORE';
    });

    expect($this->conversation->messages()->sole()->quickReplies())->toHaveCount(1);
});

it('refuses a template the conversation platform does not support', function () {
    $page = SocialPage::factory()->for($this->user)->create(['platform' => SocialPlatform::Instagram]);
    $conversation = Conversation::factory()->for($page)->create(['platform' => SocialPlatform::Instagram]);
    $template = MessageTemplate::factory()->for($this->user)->ofType(TemplateType::Receipt)->create();

    $this->actingAs($this->user)
        ->post(route('meta.messages.send-template', $conversation), [
            'message_template_id' => $template->id,
            'variables' => [
                'customer_name' => 'Alice',
                'order_number' => 'A-1',
                'card_last_four' => '4242',
                'street' => '1 Main St',
                'city' => 'Cairo',
                'postal_code' => '11511',
                'state' => 'CA',
            ],
        ])
        ->assertStatus(422);

    Meta::assertNothingSent();
});

it('sends a template on Instagram through the Instagram channel', function () {
    $page = SocialPage::factory()->for($this->user)->create(['platform' => SocialPlatform::Instagram]);
    $conversation = Conversation::factory()->for($page)->create(['platform' => SocialPlatform::Instagram]);
    $template = MessageTemplate::factory()->for($this->user)->ofType(TemplateType::Button)->create();

    $this->actingAs($this->user)
        ->post(route('meta.messages.send-template', $conversation), [
            'message_template_id' => $template->id,
            'variables' => ['customer_name' => 'Alice', 'order_number' => 'A-1001'],
        ])
        ->assertRedirect();

    Meta::assertSent(fn (MetaRequest $request) => $request->channel()->value === 'instagram'
        && str_starts_with($request->url(), 'https://graph.facebook.com'));
});

it('addresses an Instagram send to the Page that manages the account', function () {
    $page = SocialPage::factory()->for($this->user)->create([
        'platform' => SocialPlatform::Instagram,
        'page_id' => '17841462211514357',
        'parent_page_id' => '661146183745273',
    ]);
    $conversation = Conversation::factory()->for($page)->create([
        'platform' => SocialPlatform::Instagram,
        'participant_id' => '1278449290522951',
    ]);

    $this->actingAs($this->user)
        ->post(route('meta.messages.send', $conversation), ['body' => 'test'])
        ->assertRedirect();

    // Posting to the Instagram account itself is refused by Meta with
    // "(#3) Application does not have the capability to make this API call".
    Meta::assertSent(fn (MetaRequest $request) => str_ends_with($request->url(), '/661146183745273/messages')
        && $request->payload['recipient']['id'] === '1278449290522951');
});

it('addresses a Facebook send to the page itself', function () {
    $this->actingAs($this->user)
        ->post(route('meta.messages.send', $this->conversation), ['body' => 'test'])
        ->assertRedirect();

    Meta::assertSent(fn (MetaRequest $request) => str_ends_with($request->url(), "/{$this->page->page_id}/messages"));
});
