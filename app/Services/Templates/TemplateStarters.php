<?php

namespace App\Services\Templates;

use App\Enums\TemplateType;

/**
 * A worked example per template type, loaded into the editor when a type is
 * picked. Each one shows the fields Meta requires plus a `{{ variable }}` or
 * two, so the shape of a definition never has to be guessed.
 */
class TemplateStarters
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            TemplateType::Generic->value => self::generic(),
            TemplateType::Button->value => self::button(),
            TemplateType::Media->value => self::media(),
            TemplateType::Receipt->value => self::receipt(),
            TemplateType::Product->value => self::product(),
            TemplateType::CustomerFeedback->value => self::customerFeedback(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function generic(): array
    {
        return [
            'square' => false,
            'sharable' => false,
            'cards' => [
                [
                    'title' => '{{ product_name }}',
                    'subtitle' => 'In stock — {{ price }}',
                    'image_url' => 'https://placehold.co/600x315/png',
                    'buttons' => [
                        ['type' => 'web_url', 'title' => 'View item', 'url' => 'https://example.com/p/{{ sku }}'],
                        ['type' => 'postback', 'title' => 'Add to cart', 'payload' => 'ADD_TO_CART_{{ sku }}'],
                    ],
                ],
            ],
            'quick_replies' => [
                ['content_type' => 'text', 'title' => 'Something else', 'payload' => 'BROWSE_MORE'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function button(): array
    {
        return [
            'text' => 'Hi {{ customer_name }}, your order {{ order_number }} is on its way.',
            'buttons' => [
                ['type' => 'web_url', 'title' => 'Track order', 'url' => 'https://example.com/orders/{{ order_number }}'],
                ['type' => 'postback', 'title' => 'Talk to us', 'payload' => 'CONTACT_AGENT'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function media(): array
    {
        return [
            'media_type' => 'image',
            'url' => 'https://www.facebook.com/photo.php?fbid={{ photo_id }}',
            'buttons' => [
                ['type' => 'web_url', 'title' => 'Shop the look', 'url' => 'https://example.com/lookbook'],
            ],
            'sharable' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function receipt(): array
    {
        return [
            'recipient_name' => '{{ customer_name }}',
            'order_number' => '{{ order_number }}',
            'currency' => 'USD',
            'payment_method' => 'Visa {{ card_last_four }}',
            'merchant_name' => 'Example Store',
            'order_url' => 'https://example.com/orders/{{ order_number }}',
            'summary' => [
                'subtotal' => 58.00,
                'shipping_cost' => 4.95,
                'total_tax' => 4.64,
                'total_cost' => 67.59,
            ],
            'elements' => [
                [
                    'title' => 'Classic T-Shirt',
                    'subtitle' => 'Size M',
                    'quantity' => 2,
                    'price' => 29.00,
                    'currency' => 'USD',
                    'image_url' => 'https://placehold.co/200x200/png',
                ],
            ],
            'address' => [
                'street_1' => '{{ street }}',
                'city' => '{{ city }}',
                'postal_code' => '{{ postal_code }}',
                'state' => '{{ state }}',
                'country' => 'US',
            ],
            'adjustments' => [
                ['name' => 'Welcome discount', 'amount' => 5.00],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function product(): array
    {
        return [
            'product_ids' => ['{{ retailer_product_id }}'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function customerFeedback(): array
    {
        return [
            'title' => 'How did we do?',
            'subtitle' => 'Rate your experience with order {{ order_number }}.',
            'button_title' => 'Rate us',
            'privacy_url' => 'https://example.com/privacy',
            'expires_in_days' => 3,
            'questions' => [
                [
                    'id' => 'csat_1',
                    'type' => 'csat',
                    'title' => 'How satisfied were you?',
                    'follow_up' => 'Tell us more (optional)',
                ],
            ],
        ];
    }
}
