<?php

namespace App\Enums;

use AsmaaGamal\MetaMessaging\Enums\Capability;

enum TemplateType: string
{
    case Generic = 'generic';
    case Button = 'button';
    case Media = 'media';
    case Receipt = 'receipt';
    case Product = 'product';
    case CustomerFeedback = 'customer_feedback';

    public function label(): string
    {
        return match ($this) {
            self::Generic => __('Generic (carousel)'),
            self::Button => __('Button'),
            self::Media => __('Media'),
            self::Receipt => __('Receipt'),
            self::Product => __('Product'),
            self::CustomerFeedback => __('Customer feedback'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Generic => __('A horizontally scrollable carousel of cards, each with an image, text and up to three buttons.'),
            self::Button => __('A block of text with up to three buttons under it.'),
            self::Media => __('An image or video shown full-bleed with buttons beneath it.'),
            self::Receipt => __('An order confirmation with line items, totals and a shipping address.'),
            self::Product => __('Cards drawn from your product catalog, rendered by Meta from the catalog itself.'),
            self::CustomerFeedback => __('A rating prompt (CSAT, NPS or CES) answered inside the thread.'),
        };
    }

    /**
     * The package capability a channel must hold to accept this template.
     */
    public function capability(): Capability
    {
        return match ($this) {
            self::Generic => Capability::GenericTemplate,
            self::Button => Capability::ButtonTemplate,
            self::Media => Capability::MediaTemplate,
            self::Receipt => Capability::ReceiptTemplate,
            self::Product => Capability::ProductTemplate,
            self::CustomerFeedback => Capability::CustomerFeedbackTemplate,
        };
    }

    /**
     * Instagram Direct accepts a narrower set of templates than Messenger.
     */
    public function isSupportedOn(SocialPlatform $platform): bool
    {
        return match ($platform) {
            SocialPlatform::Facebook => true,
            SocialPlatform::Instagram => match ($this) {
                self::Generic, self::Button, self::Product => true,
                default => false,
            },
        };
    }

    /**
     * @return array<int, self>
     */
    public static function supportedOn(SocialPlatform $platform): array
    {
        return array_values(array_filter(
            self::cases(),
            static fn (self $type): bool => $type->isSupportedOn($platform),
        ));
    }
}
