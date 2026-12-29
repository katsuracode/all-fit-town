<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

class MailtrapSandboxTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $apiToken,
        private readonly string $inboxId,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if ($this->apiToken === '' || $this->inboxId === '') {
            throw new RuntimeException('Mailtrap sandbox API credentials are not configured.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $formatAddress = static fn (Address $address): array => array_filter([
            'email' => $address->getAddress(),
            'name' => $address->getName() !== '' ? $address->getName() : null,
        ], static fn ($value): bool => $value !== null);

        $from = $email->getFrom()[0] ?? null;
        $html = $email->getHtmlBody();
        $text = $email->getTextBody();

        $payload = array_filter([
            'from' => $from !== null ? $formatAddress($from) : null,
            'to' => array_values(array_map($formatAddress, $email->getTo())),
            'cc' => $email->getCc() !== [] ? array_values(array_map($formatAddress, $email->getCc())) : null,
            'bcc' => $email->getBcc() !== [] ? array_values(array_map($formatAddress, $email->getBcc())) : null,
            'subject' => $email->getSubject(),
            'text' => is_string($text) ? $text : null,
            'html' => is_string($html) ? $html : null,
        ], static fn ($value): bool => $value !== null);

        Http::withHeaders([
            'Api-Token' => $this->apiToken,
            'Content-Type' => 'application/json',
        ])->timeout(10)
            ->post("https://sandbox.api.mailtrap.io/api/send/{$this->inboxId}", $payload)
            ->throw();
    }

    public function __toString(): string
    {
        return 'mailtrap_sandbox';
    }
}
