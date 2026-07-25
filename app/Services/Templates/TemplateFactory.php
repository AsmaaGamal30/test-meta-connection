<?php

namespace App\Services\Templates;

use App\Enums\TemplateType;
use AsmaaGamal\MetaMessaging\Contracts\Template;
use AsmaaGamal\MetaMessaging\Messages\QuickReply;
use AsmaaGamal\MetaMessaging\Messages\Templates\ButtonTemplate;
use AsmaaGamal\MetaMessaging\Messages\Templates\Card;
use AsmaaGamal\MetaMessaging\Messages\Templates\CustomerFeedbackTemplate;
use AsmaaGamal\MetaMessaging\Messages\Templates\GenericTemplate;
use AsmaaGamal\MetaMessaging\Messages\Templates\MediaTemplate;
use AsmaaGamal\MetaMessaging\Messages\Templates\ProductTemplate;
use AsmaaGamal\MetaMessaging\Messages\Templates\ReceiptAddress;
use AsmaaGamal\MetaMessaging\Messages\Templates\ReceiptElement;
use AsmaaGamal\MetaMessaging\Messages\Templates\ReceiptSummary;
use AsmaaGamal\MetaMessaging\Messages\Templates\ReceiptTemplate;

/**
 * Builds a package template object from a rendered definition array.
 *
 * The definition uses Meta's own field names throughout, which keeps the stored
 * JSON readable next to Meta's documentation and makes the preview a direct
 * reading of what will be sent.
 */
class TemplateFactory
{
    public function __construct(private readonly ButtonFactory $buttons) {}

    /**
     * @param  array<string, mixed>  $definition  with every variable already substituted
     */
    public function make(TemplateType $type, array $definition): Template
    {
        return match ($type) {
            TemplateType::Generic => $this->generic($definition),
            TemplateType::Button => $this->button($definition),
            TemplateType::Media => $this->media($definition),
            TemplateType::Receipt => $this->receipt($definition),
            TemplateType::Product => $this->product($definition),
            TemplateType::CustomerFeedback => $this->customerFeedback($definition),
        };
    }

    /**
     * Quick reply chips are stored beside the template body rather than in it.
     *
     * @param  array<string, mixed>  $definition
     * @return array<int, QuickReply>
     */
    public function quickReplies(array $definition): array
    {
        return array_map(
            static fn (array $reply): QuickReply => match ($reply['content_type'] ?? 'text') {
                'user_email' => QuickReply::email(),
                'user_phone_number' => QuickReply::phone(),
                default => QuickReply::text(
                    (string) ($reply['title'] ?? ''),
                    (string) ($reply['payload'] ?? ''),
                    $reply['image_url'] ?? null,
                ),
            },
            array_values($definition['quick_replies'] ?? []),
        );
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function generic(array $definition): GenericTemplate
    {
        $template = GenericTemplate::make()
            ->square((bool) ($definition['square'] ?? false))
            ->sharable((bool) ($definition['sharable'] ?? false));

        foreach ($definition['cards'] ?? [] as $cardDefinition) {
            $template = $template->card($this->card($cardDefinition));
        }

        return $template;
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function card(array $definition): Card
    {
        $card = Card::make((string) ($definition['title'] ?? ''));

        if (filled($definition['subtitle'] ?? null)) {
            $card = $card->subtitle((string) $definition['subtitle']);
        }

        if (filled($definition['image_url'] ?? null)) {
            $card = $card->image((string) $definition['image_url']);
        }

        if (filled($definition['default_action'] ?? null)) {
            $card = $card->defaultAction($this->buttons->make($definition['default_action']));
        }

        return $card->buttons($this->buttons->makeMany($definition['buttons'] ?? []));
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function button(array $definition): ButtonTemplate
    {
        return ButtonTemplate::make((string) ($definition['text'] ?? ''))
            ->buttons($this->buttons->makeMany($definition['buttons'] ?? []));
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function media(array $definition): MediaTemplate
    {
        $mediaType = ($definition['media_type'] ?? 'image') === 'video' ? 'video' : 'image';

        $attachmentId = (string) ($definition['attachment_id'] ?? '');

        $template = match (true) {
            $attachmentId === '' => MediaTemplate::fromFacebookUrl($mediaType, (string) ($definition['url'] ?? '')),
            $mediaType === 'video' => MediaTemplate::video($attachmentId),
            default => MediaTemplate::image($attachmentId),
        };

        foreach ($this->buttons->makeMany($definition['buttons'] ?? []) as $button) {
            $template = $template->button($button);
        }

        return $template->sharable((bool) ($definition['sharable'] ?? false));
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function receipt(array $definition): ReceiptTemplate
    {
        $summary = $definition['summary'] ?? [];

        $receiptSummary = ReceiptSummary::make((float) ($summary['total_cost'] ?? 0));

        if (isset($summary['subtotal'])) {
            $receiptSummary = $receiptSummary->subtotal((float) $summary['subtotal']);
        }

        if (isset($summary['shipping_cost'])) {
            $receiptSummary = $receiptSummary->shipping((float) $summary['shipping_cost']);
        }

        if (isset($summary['total_tax'])) {
            $receiptSummary = $receiptSummary->tax((float) $summary['total_tax']);
        }

        $template = ReceiptTemplate::make(
            (string) ($definition['recipient_name'] ?? ''),
            (string) ($definition['order_number'] ?? ''),
            (string) ($definition['currency'] ?? 'USD'),
            (string) ($definition['payment_method'] ?? ''),
            $receiptSummary,
        );

        foreach ($definition['elements'] ?? [] as $element) {
            $template = $template->element($this->receiptElement($element));
        }

        foreach ($definition['adjustments'] ?? [] as $adjustment) {
            $template = $template->adjustment(
                (string) ($adjustment['name'] ?? ''),
                (float) ($adjustment['amount'] ?? 0),
            );
        }

        if (filled($definition['address'] ?? null)) {
            $template = $template->address($this->receiptAddress($definition['address']));
        }

        if (filled($definition['merchant_name'] ?? null)) {
            $template = $template->merchantName((string) $definition['merchant_name']);
        }

        if (filled($definition['order_url'] ?? null)) {
            $template = $template->orderUrl((string) $definition['order_url']);
        }

        return $template->timestamp((int) ($definition['timestamp'] ?? now()->timestamp));
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function receiptElement(array $definition): ReceiptElement
    {
        $element = ReceiptElement::make(
            (string) ($definition['title'] ?? ''),
            (float) ($definition['price'] ?? 0),
        );

        if (filled($definition['subtitle'] ?? null)) {
            $element = $element->subtitle((string) $definition['subtitle']);
        }

        if (isset($definition['quantity'])) {
            $element = $element->quantity((int) $definition['quantity']);
        }

        if (filled($definition['currency'] ?? null)) {
            $element = $element->currency((string) $definition['currency']);
        }

        if (filled($definition['image_url'] ?? null)) {
            $element = $element->image((string) $definition['image_url']);
        }

        return $element;
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function receiptAddress(array $definition): ReceiptAddress
    {
        return new ReceiptAddress(
            street1: (string) ($definition['street_1'] ?? ''),
            city: (string) ($definition['city'] ?? ''),
            postalCode: (string) ($definition['postal_code'] ?? ''),
            state: (string) ($definition['state'] ?? ''),
            country: (string) ($definition['country'] ?? ''),
            street2: $definition['street_2'] ?? null,
        );
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function product(array $definition): ProductTemplate
    {
        return ProductTemplate::make(array_map(
            static fn (mixed $id): string => (string) $id,
            array_values($definition['product_ids'] ?? []),
        ));
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function customerFeedback(array $definition): CustomerFeedbackTemplate
    {
        $template = CustomerFeedbackTemplate::make(
            (string) ($definition['title'] ?? ''),
            (string) ($definition['subtitle'] ?? ''),
            (string) ($definition['button_title'] ?? ''),
            (string) ($definition['privacy_url'] ?? ''),
        );

        foreach ($definition['questions'] ?? [] as $index => $question) {
            $id = (string) ($question['id'] ?? 'q'.($index + 1));
            $title = (string) ($question['title'] ?? '');
            $followUp = $question['follow_up'] ?? null;

            $template = match ($question['type'] ?? 'csat') {
                'nps' => $template->nps($id, $title, $followUp),
                'ces' => $template->ces($id, $title, $followUp),
                default => $template->csat($id, $title, $followUp),
            };
        }

        if (isset($definition['expires_in_days'])) {
            $template = $template->expiresInDays((int) $definition['expires_in_days']);
        }

        return $template;
    }
}
