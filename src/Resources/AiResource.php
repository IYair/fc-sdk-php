<?php

declare(strict_types=1);

namespace FactuLink\Resources;

use FactuLink\Dto\AiCopilotResponse;
use FactuLink\Dto\AiInvoicePreview;
use FactuLink\Dto\Cfdi;
use FactuLink\HttpClient;

final class AiResource
{
    public function __construct(private readonly HttpClient $client)
    {
    }

    public function createFromText(string $text, ?bool $confirm = null): AiInvoicePreview
    {
        $body = ['text' => $text];
        if ($confirm !== null) {
            $body['confirm'] = $confirm;
        }
        /** @var array<string, mixed> $data */
        $data = $this->client->post('/api/v1/ai/invoice-from-text', $body);

        return AiInvoicePreview::fromArray($data);
    }

    public function confirmInvoice(string $token): Cfdi
    {
        /** @var array<string, mixed> $data */
        $data = $this->client->post('/api/v1/ai/invoice-from-text/confirm', [
            'confirmation_token' => $token,
        ]);

        return Cfdi::fromArray($data);
    }

    public function copilot(string $message, ?string $conversationId = null): AiCopilotResponse
    {
        $body = ['message' => $message];
        if ($conversationId !== null) {
            $body['conversation_id'] = $conversationId;
        }
        /** @var array<string, mixed> $data */
        $data = $this->client->post('/api/v1/ai/copilot', $body);

        return AiCopilotResponse::fromArray($data);
    }
}
