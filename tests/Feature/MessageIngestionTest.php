<?php

use App\DataTransferObjects\IncomingMessageData;
use App\Models\SocialPage;
use App\Services\MessageIngestionService;
use Illuminate\Support\Facades\Http;

function incomingMessage(SocialPage $page, string $senderId, array $overrides = []): IncomingMessageData
{
    return new IncomingMessageData(
        platform: $overrides['platform'] ?? $page->platform,
        pageId: $page->page_id,
        mid: $overrides['mid'] ?? 'mid.'.fake()->unique()->numerify('##########'),
        senderId: $senderId,
        receiverId: $page->page_id,
        body: $overrides['body'] ?? 'Hello there',
        attachments: [],
        sentAt: now(),
    );
}

function echoedMessage(SocialPage $page, string $participantId): IncomingMessageData
{
    return new IncomingMessageData(
        platform: $page->platform,
        pageId: $page->page_id,
        mid: 'mid.'.fake()->unique()->numerify('##########'),
        senderId: $page->page_id,
        receiverId: $participantId,
        body: 'Yes, we are open until 8pm!',
        attachments: [],
        sentAt: now(),
        isEcho: true,
    );
}

it('stores the sender and receiver names on an incoming message', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['first_name' => 'Sara', 'last_name' => 'Ali', 'id' => '999']),
    ]);

    $page = SocialPage::factory()->create(['name' => 'Sweet Bakery']);

    app(MessageIngestionService::class)->ingestMessage(incomingMessage($page, '999'));

    $message = $page->messages()->sole();

    expect($message->sender_name)->toBe('Sara Ali')
        ->and($message->receiver_name)->toBe('Sweet Bakery')
        ->and($message->conversation->participant_name)->toBe('Sara Ali');
});

it('falls back to the instagram username when no name is returned', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['username' => 'sara.bakes', 'id' => '888']),
    ]);

    $page = SocialPage::factory()->instagram()->create(['name' => 'Sweet Bakery IG']);

    app(MessageIngestionService::class)->ingestMessage(incomingMessage($page, '888'));

    expect($page->messages()->sole()->sender_name)->toBe('sara.bakes');
});

it('still stores the message when the profile lookup fails', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['error' => ['message' => 'Unsupported get request']], 400),
    ]);

    $page = SocialPage::factory()->create(['name' => 'Sweet Bakery']);

    app(MessageIngestionService::class)->ingestMessage(incomingMessage($page, '777'));

    $message = $page->messages()->sole();

    expect($message->sender_name)->toBeNull()
        ->and($message->receiver_name)->toBe('Sweet Bakery');
});

it('only looks up a participant profile once', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['name' => 'Sara Ali', 'id' => '999']),
    ]);

    $page = SocialPage::factory()->create();

    app(MessageIngestionService::class)->ingestMessage(incomingMessage($page, '999'));
    app(MessageIngestionService::class)->ingestMessage(incomingMessage($page, '999'));

    expect($page->messages()->count())->toBe(2);

    Http::assertSentCount(1);
});

it('stores messages the page sent as echoes on the same conversation', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['name' => 'Sara Ali', 'id' => '999']),
    ]);

    $page = SocialPage::factory()->create(['name' => 'Sweet Bakery']);
    $ingestion = app(MessageIngestionService::class);

    $ingestion->ingestMessage(incomingMessage($page, '999', ['body' => 'Are you open?']));
    $ingestion->ingestMessage(echoedMessage($page, '999'));

    $conversation = $page->conversations()->sole();

    expect($conversation->participant_id)->toBe('999')
        ->and($conversation->messages)->toHaveCount(2);

    $echo = $conversation->messages->last();

    expect($echo->sender_id)->toBe($page->page_id)
        ->and($echo->sender_name)->toBe('Sweet Bakery')
        ->and($echo->receiver_name)->toBe('Sara Ali')
        ->and($echo->is_read)->toBeTrue();
});

it('does not count an echo as unread', function () {
    Http::fake(['graph.facebook.com/*' => Http::response(['name' => 'Sara Ali', 'id' => '999'])]);

    $page = SocialPage::factory()->create();

    app(MessageIngestionService::class)->ingestMessage(echoedMessage($page, '999'));

    expect($page->conversations()->sole()->unread_count)->toBe(0);
});
