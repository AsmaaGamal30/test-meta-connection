<?php

use App\Models\Conversation;
use App\Models\Message;
use App\Models\SocialPage;
use App\Models\User;

it('requires authentication to view messages', function () {
    $this->get(route('meta.messages.index'))->assertRedirect(route('login'));
});

it('lists only conversations from the pages the user owns', function () {
    $user = User::factory()->create();
    $ownConversation = Conversation::factory()
        ->for(SocialPage::factory()->for($user))
        ->create(['participant_name' => 'Alice Owner']);
    $otherConversation = Conversation::factory()->create(['participant_name' => 'Bob Stranger']);

    $this->actingAs($user)
        ->get(route('meta.messages.index'))
        ->assertOk()
        ->assertSee($ownConversation->participant_name)
        ->assertDontSee($otherConversation->participant_name);
});

it('filters conversations by page', function () {
    $user = User::factory()->create();
    $bakery = SocialPage::factory()->for($user)->create();
    $florist = SocialPage::factory()->for($user)->create();

    $bakeryConversation = Conversation::factory()->for($bakery)->create(['participant_name' => 'Bakery Fan']);
    $floristConversation = Conversation::factory()->for($florist)->create(['participant_name' => 'Florist Fan']);

    $this->actingAs($user)
        ->get(route('meta.messages.index', ['social_page' => $bakery->id]))
        ->assertOk()
        ->assertSee($bakeryConversation->participant_name)
        ->assertDontSee($floristConversation->participant_name);
});

it('shows sent and received messages in a thread', function () {
    $user = User::factory()->create();
    $page = SocialPage::factory()->for($user)->create();
    $conversation = Conversation::factory()->for($page)->create(['unread_count' => 2]);

    $received = Message::factory()->for($conversation)->create(['body' => 'Is the shop open?']);
    $sent = Message::factory()->for($conversation)->outgoing()->create(['body' => 'Yes, until 8pm!']);

    $this->actingAs($user)
        ->get(route('meta.messages.show', $conversation))
        ->assertOk()
        ->assertSee($received->body)
        ->assertSee($sent->body);

    expect($conversation->fresh()->unread_count)->toBe(0)
        ->and($received->fresh()->is_read)->toBeTrue();
});

it('forbids viewing a conversation from another user page', function () {
    $conversation = Conversation::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('meta.messages.show', $conversation))
        ->assertForbidden();
});
