<?php

declare(strict_types=1);

namespace In2code\Luxletter\Events;

use Symfony\Component\Mime\Email;

/**
 * Minimal stand-in for the EXT:luxletter event, used by static analysis and unit tests
 * when EXT:luxletter is not installed.
 */
final readonly class SendMailSendNewsletterBeforeMailMessageEvent
{
    /**
     * @param array<string, string> $receiver
     */
    public function __construct(
        private Email $mailMessage,
        private array $receiver,
    ) {
    }

    public function getMailMessage(): Email
    {
        return $this->mailMessage;
    }

    /**
     * @return array<string, string>
     */
    public function getReceiver(): array
    {
        return $this->receiver;
    }
}
