# Meta Messaging Inbox

A Laravel application for connecting Facebook Pages and Instagram business accounts, receiving
their Messenger/Instagram Direct conversations through webhooks, and replying from a shared
inbox — with reusable, variable-driven message templates.

It is built around [**asmaa-gamal/laravel-meta-messaging**](https://github.com/AsmaaGamal30/laravel-meta-messaging),
the package that handles everything on the outbound side.

---

## The package: `asmaa-gamal/laravel-meta-messaging`

[![Latest Version](https://img.shields.io/packagist/v/asmaa-gamal/laravel-meta-messaging.svg)](https://packagist.org/packages/asmaa-gamal/laravel-meta-messaging)
[![Downloads](https://img.shields.io/packagist/dt/asmaa-gamal/laravel-meta-messaging.svg)](https://packagist.org/packages/asmaa-gamal/laravel-meta-messaging)

Send Facebook Messenger and Instagram messages from Laravel — every message type, with a fluent
API, pre-flight validation, and errors that actually tell you what went wrong.

```php
use AsmaaGamal\MetaMessaging\Facades\Meta;

Meta::facebook()->to($psid)->text('Your order shipped!')->send();
```

### Why it matters here

Calling Meta's Send API is easy; understanding why it failed is not. `(#551)` and `(#100)` tell
you nothing actionable. The package turns them into explanations that name the cause and what to
do about it, and it rejects known-dead payloads (such as message tags Meta retired) *before*
spending an API call.

### What this app uses it for

| Concern | Where |
| --- | --- |
| Building a channel per connected page | `app/Services/MetaChannelResolver.php` |
| Composing and sending every outgoing message | `app/Services/MessageSendingService.php` |
| Turning stored templates into package value objects | `app/Services/Templates/TemplateFactory.php` |
| Mapping button types | `app/Services/Templates/ButtonFactory.php` |
| Rendering a live template preview | `app/Http/Controllers/TemplatePreviewController.php` |
| Persisting the send result | `app/Repositories/Eloquent/MessageRepository.php` |

Two package features carry most of the weight:

**Runtime credentials.** Tokens live on the `SocialPage` record, not in config, because the app
manages many pages for many users. Every channel is bound at send time:

```php
$channel = match ($page->platform) {
    SocialPlatform::Facebook  => Meta::facebook(),
    SocialPlatform::Instagram => Meta::instagram(),
};

return $channel->usingToken($page->access_token, $page->messagingNodeId());
```

**`sendSafely()`.** Pre-flight validation failures and Meta rejections fold into one response
object, so a single branch handles both — and a rejected send is still stored, so the thread
shows what was attempted and why Meta refused it.

Message types used by the app: text, image/video/audio/file attachments, quick replies,
reactions, replies to a specific message, and the template set (`GenericTemplate`,
`ButtonTemplate`, `MediaTemplate`, `ReceiptTemplate`, `ProductTemplate`,
`CustomerFeedbackTemplate`).

Package config lives in `config/meta-messaging.php`.

---

## What the application adds

The package sends. This app supplies everything around it:

- **Page connection** — Facebook OAuth flow, page listing, webhook subscription, disconnect
  (`PageConnectionController`, `MetaOAuthService`).
- **Inbound webhooks** — signature verification, event storage, queued processing, per-platform
  handlers for Messenger and Instagram (`app/Http/Controllers/Webhook`, `app/Services/Webhook`,
  `ProcessMetaWebhookEvent`).
- **Conversation threading** — incoming and outgoing messages persist into the same
  `conversations` / `messages` tables, with attachments downloaded to local storage
  (`MessageIngestionService`, `DownloadMessageAttachment`).
- **Message templates** — build, preview, and send reusable templates with `{{ variable }}`
  placeholders resolved per conversation (`TemplateVariableResolver`).
- **Auth & UI** — Laravel Breeze (Blade + Alpine + Tailwind v4) with an inbox, pages screen, and
  template manager under `resources/views/meta`.

### Architecture

```
Meta webhook ──► MetaWebhookController ──► ProcessMetaWebhookEvent (queued)
                       │                              │
                 signature check              platform handler
                                                      │
                                          MessageIngestionService ──► Message

Inbox UI ──► MessageController ──► MessageSendingService ──► MetaChannelResolver
                                                                    │
                                                    laravel-meta-messaging ──► Graph API
```

Repositories sit behind interfaces (`app/Repositories/Contracts`), bound in
`App\Providers\MetaMessagingServiceProvider`. DTOs in `app/DataTransferObjects` carry message
data across layers; domain enums live in `app/Enums`.

### Key routes

| Route | Purpose |
| --- | --- |
| `meta.pages.*` | Connect, list, and disconnect Facebook/Instagram pages |
| `meta.messages.*` | Conversation list, thread view, send message, send template |
| `meta.templates.*` | Template CRUD and preview |
| `webhooks/meta` | Meta webhook verify (GET) and delivery (POST) |

A legacy `api/social/message-webhook` path is served alongside `webhooks/meta` so an app
dashboard still pointing at the old URL keeps delivering.

---

## Requirements

- PHP 8.5
- Laravel 13
- PostgreSQL 18 (via Sail/Docker)
- Node 20+

## Getting started

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Bring the stack up with Sail (app + PostgreSQL are defined in `compose.yaml`):

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate
./vendor/bin/sail npm install && ./vendor/bin/sail npm run dev
```

Or run locally without Docker:

```bash
composer run dev   # serve + queue worker + pail logs + vite
```

The queue worker is not optional — webhook events are processed on the queue.

### Meta configuration

Add to `.env`:

```dotenv
META_APP_ID=
META_APP_SECRET=
META_WEBHOOK_VERIFY_TOKEN=
META_GRAPH_VERSION=v25.0
META_REDIRECT_URI=https://your-domain.test/meta/pages/callback
META_ATTACHMENTS_DISK=public

# laravel-meta-messaging — page credentials come from the connected page at
# send time, so no page ID or token belongs here.
META_INSTAGRAM_LOGIN_TYPE=facebook
META_THROW_ON_ERROR=true
META_VALIDATE=true
META_LOG=false
```

In the Meta App Dashboard, point the webhook callback at `https://your-domain/webhooks/meta`,
use the same verify token, and subscribe to `messages`, `message_echoes`, `message_reactions`,
and `messaging_postbacks` (see `config/meta.php`, which also lists the requested OAuth scopes).

Then sign in, open **Pages**, and connect a Facebook Page — Instagram messaging arrives through
the Page linked to the Instagram business account, so one subscription covers both.

## Testing

```bash
php artisan test --compact
```

Feature tests cover page connection, webhook handling, ingestion, sending, conversations, and
templates. Format PHP changes with `vendor/bin/pint --dirty` before committing.
