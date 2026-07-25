<?php

use App\Enums\MessageType;
use App\Enums\SocialPlatform;
use App\Jobs\ProcessMetaWebhookEvent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\SocialPage;
use App\Models\User;
use App\Services\MessageIngestionService;
use App\Services\Webhook\WebhookHandlerFactory;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->page = SocialPage::factory()->for($this->user)->create([
        'platform' => SocialPlatform::Facebook,
        'page_id' => '661146183745273',
    ]);
    $this->conversation = Conversation::factory()->for($this->page)->create([
        'platform' => SocialPlatform::Facebook,
        'participant_id' => '29361530633461797',
    ]);
});

/** Run one messaging event through the same job the webhook dispatches. */
function handleEvent(array $event, string $pageId = '661146183745273'): void
{
    (new ProcessMetaWebhookEvent(SocialPlatform::Facebook->value, $pageId, $event))
        ->handle(app(WebhookHandlerFactory::class), app(MessageIngestionService::class));
}

it('records the button a person tapped on a template', function () {
    handleEvent([
        'sender' => ['id' => '29361530633461797'],
        'recipient' => ['id' => '661146183745273'],
        'timestamp' => 1784999572114,
        'postback' => [
            'title' => 'Talk to us',
            'payload' => 'CONTACT_AGENT',
            'mid' => 'm_postback_1',
        ],
    ]);

    $message = $this->conversation->messages()->sole();

    expect($message->type)->toBe(MessageType::Postback)
        ->and($message->body)->toBe('Talk to us')
        ->and($message->tappedAction())->toBe(['title' => 'Talk to us', 'payload' => 'CONTACT_AGENT'])
        ->and($message->sender_id)->toBe('29361530633461797');
});

it('shows a tapped button in the thread', function () {
    handleEvent([
        'sender' => ['id' => '29361530633461797'],
        'recipient' => ['id' => '661146183745273'],
        'timestamp' => 1784999572114,
        'postback' => ['title' => 'Track order', 'payload' => 'TRACK_A1', 'mid' => 'm_postback_2'],
    ]);

    $this->actingAs($this->user)
        ->get(route('meta.messages.show', $this->conversation))
        ->assertOk()
        ->assertSee('Track order')
        ->assertSee('TRACK_A1');
});

it('keeps the payload of a tapped quick reply', function () {
    handleEvent([
        'sender' => ['id' => '29361530633461797'],
        'recipient' => ['id' => '661146183745273'],
        'timestamp' => 1784999572114,
        'message' => [
            'mid' => 'm_quick_1',
            'text' => 'Something else',
            'quick_reply' => ['payload' => 'BROWSE_MORE'],
        ],
    ]);

    $message = $this->conversation->messages()->sole();

    expect($message->type)->toBe(MessageType::Text)
        ->and($message->tappedAction())->toBe(['title' => 'Something else', 'payload' => 'BROWSE_MORE']);
});

it('stores a reaction against the message it belongs to', function () {
    $message = Message::factory()->for($this->conversation)->create(['mid' => 'm_reacted_1']);

    handleEvent([
        'sender' => ['id' => '29361530633461797'],
        'recipient' => ['id' => '661146183745273'],
        'timestamp' => 1784999572114,
        'reaction' => [
            'mid' => 'm_reacted_1',
            'action' => 'react',
            'reaction' => 'love',
            'emoji' => '❤️',
        ],
    ]);

    expect($message->fresh()->reaction)->toBe('❤️');

    $this->actingAs($this->user)
        ->get(route('meta.messages.show', $this->conversation))
        ->assertOk()
        ->assertSee('❤️');
});

it('clears a reaction that was removed', function () {
    $message = Message::factory()->for($this->conversation)->create([
        'mid' => 'm_reacted_2',
        'reaction' => '❤️',
    ]);

    handleEvent([
        'sender' => ['id' => '29361530633461797'],
        'recipient' => ['id' => '661146183745273'],
        'reaction' => ['mid' => 'm_reacted_2', 'action' => 'unreact'],
    ]);

    expect($message->fresh()->reaction)->toBeNull();
});

it('logs a reaction for a message it has never seen', function () {
    Log::spy();

    handleEvent([
        'sender' => ['id' => '29361530633461797'],
        'recipient' => ['id' => '661146183745273'],
        'reaction' => ['mid' => 'm_unknown', 'action' => 'react', 'emoji' => '❤️'],
    ]);

    Log::shouldHaveReceived('warning')
        ->withArgs(fn (string $message) => $message === 'Received a reaction for an unknown message');
});

it('logs an event it does not handle instead of dropping it silently', function () {
    Log::spy();

    handleEvent([
        'sender' => ['id' => '29361530633461797'],
        'recipient' => ['id' => '661146183745273'],
        'delivery' => ['mids' => ['m_1'], 'watermark' => 1784999572114],
    ]);

    Log::shouldHaveReceived('info')
        ->withArgs(fn (string $message) => $message === 'Ignoring unhandled Meta webhook event');
});
