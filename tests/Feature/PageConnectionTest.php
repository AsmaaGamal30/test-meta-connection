<?php

use App\Models\SocialPage;
use App\Models\User;
use Illuminate\Support\Facades\Http;

/**
 * Fake the Graph API calls made during the OAuth callback.
 *
 * @param  array{success?: bool}  $subscribeResponse
 */
function fakeMetaOAuthFlow(array $subscribeResponse = ['success' => true], int $subscribeStatus = 200): void
{
    Http::fake([
        'graph.facebook.com/*/oauth/access_token*' => Http::response(['access_token' => 'token']),
        'graph.facebook.com/*/me/accounts*' => Http::response(['data' => [[
            'id' => '661146183745273',
            'name' => 'My Bakery',
            'access_token' => 'page-token',
        ]]]),
        'graph.facebook.com/*/subscribed_apps*' => Http::response($subscribeResponse, $subscribeStatus),
    ]);
}

it('requires authentication to view connected pages', function () {
    $this->get(route('meta.pages.index'))->assertRedirect(route('login'));
});

it('only lists pages belonging to the authenticated user', function () {
    $user = User::factory()->create();
    $ownPage = SocialPage::factory()->for($user)->create(['name' => 'My Bakery']);
    $otherPage = SocialPage::factory()->create(['name' => 'Someone Else']);

    $this->actingAs($user)
        ->get(route('meta.pages.index'))
        ->assertOk()
        ->assertSee($ownPage->name)
        ->assertDontSee($otherPage->name);
});

it('disconnects a page owned by the user', function () {
    $user = User::factory()->create();
    $page = SocialPage::factory()->for($user)->create();

    $this->actingAs($user)
        ->delete(route('meta.pages.destroy', $page))
        ->assertRedirect(route('meta.pages.index'));

    expect($page->fresh()->is_active)->toBeFalse();
});

it('subscribes a connected page to message webhooks', function () {
    fakeMetaOAuthFlow();

    $this->actingAs(User::factory()->create())
        ->withSession(['meta_oauth_state' => 'state-abc'])
        ->get(route('meta.pages.callback', ['code' => 'auth-code', 'state' => 'state-abc']))
        ->assertRedirect(route('meta.pages.index'))
        ->assertSessionHas('status')
        ->assertSessionMissing('error');

    Http::assertSent(function ($request) {
        return str_contains($request->url(), '/661146183745273/subscribed_apps')
            && str_contains($request['subscribed_fields'], 'messages');
    });
});

it('warns the user when a page could not be subscribed to webhooks', function () {
    fakeMetaOAuthFlow(['error' => ['message' => 'Insufficient permissions']], 403);

    $this->actingAs(User::factory()->create())
        ->withSession(['meta_oauth_state' => 'state-abc'])
        ->get(route('meta.pages.callback', ['code' => 'auth-code', 'state' => 'state-abc']))
        ->assertRedirect(route('meta.pages.index'))
        ->assertSessionHas('error', fn (string $error) => str_contains($error, 'My Bakery'));

    expect(SocialPage::where('page_id', '661146183745273')->exists())->toBeTrue();
});

it('forbids disconnecting a page owned by another user', function () {
    $page = SocialPage::factory()->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('meta.pages.destroy', $page))
        ->assertForbidden();

    expect($page->fresh()->is_active)->toBeTrue();
});
