<?php

namespace App\Services\Templates;

use AsmaaGamal\MetaMessaging\Contracts\Button;
use AsmaaGamal\MetaMessaging\Messages\Buttons\CallButton;
use AsmaaGamal\MetaMessaging\Messages\Buttons\GamePlayButton;
use AsmaaGamal\MetaMessaging\Messages\Buttons\LoginButton;
use AsmaaGamal\MetaMessaging\Messages\Buttons\LogoutButton;
use AsmaaGamal\MetaMessaging\Messages\Buttons\PostbackButton;
use AsmaaGamal\MetaMessaging\Messages\Buttons\UrlButton;
use InvalidArgumentException;

/**
 * Turns the stored button definitions into the package's button objects.
 *
 * The stored shape mirrors Meta's own button payload, so a definition can be
 * copied straight out of Meta's documentation.
 */
class ButtonFactory
{
    /**
     * @param  array<int, array<string, mixed>>  $definitions
     * @return array<int, Button>
     */
    public function makeMany(array $definitions): array
    {
        return array_map(fn (array $definition): Button => $this->make($definition), array_values($definitions));
    }

    /**
     * @param  array{type?: string, title?: string, url?: string, payload?: string, webview_height_ratio?: string}  $definition
     */
    public function make(array $definition): Button
    {
        $type = $definition['type'] ?? 'web_url';
        $title = (string) ($definition['title'] ?? '');

        return match ($type) {
            'web_url' => $this->urlButton($title, (string) ($definition['url'] ?? ''), $definition),
            'postback' => PostbackButton::make($title, (string) ($definition['payload'] ?? '')),
            'phone_number' => CallButton::make($title, (string) ($definition['payload'] ?? '')),
            'account_link' => LoginButton::make((string) ($definition['url'] ?? '')),
            'account_unlink' => LogoutButton::make(),
            'game_play' => GamePlayButton::make($title, $definition['payload'] ?? null),
            default => throw new InvalidArgumentException("Unsupported button type [{$type}]."),
        };
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function urlButton(string $title, string $url, array $definition): UrlButton
    {
        $button = UrlButton::make($title, $url);

        if (filled($definition['webview_height_ratio'] ?? null)) {
            $button = $button->webview((string) $definition['webview_height_ratio']);
        }

        return $button;
    }

    /**
     * Button types selectable in the template builder, keyed by Meta's own name.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            'web_url' => __('Open a URL'),
            'postback' => __('Send a postback to my webhook'),
            'phone_number' => __('Call a phone number'),
            'account_link' => __('Link account'),
            'account_unlink' => __('Unlink account'),
        ];
    }
}
