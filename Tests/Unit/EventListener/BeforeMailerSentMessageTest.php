<?php

declare(strict_types=1);

namespace Ameos\AmeosMailredirect\Tests\Unit\EventListener;

use Ameos\AmeosMailredirect\EventListener\BeforeMailerSentMessage;
use Ameos\AmeosMailredirect\Service\RedirectService;
use Ameos\AmeosMailredirect\Tests\Unit\ExtensionConfigurationTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;
use TYPO3\CMS\Core\Mail\Event\BeforeMailerSentMessageEvent;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

#[CoversClass(BeforeMailerSentMessage::class)]
final class BeforeMailerSentMessageTest extends UnitTestCase
{
    use ExtensionConfigurationTrait;

    #[Test]
    public function emailMessageIsRedirected(): void
    {
        $message = new Email()->from('noreply@example.com')->to('customer@example.com')->subject('Hi')->text('Body');
        $listener = new BeforeMailerSentMessage(
            $this->createRedirectService(['activate' => '1', 'recipient' => 'dev@example.com', 'subject_prefix' => '[DEV]'])
        );

        $listener(new BeforeMailerSentMessageEvent($this->createStub(MailerInterface::class), $message));

        self::assertSame('[DEV] Hi', $message->getSubject());
        self::assertSame(['dev@example.com'], RedirectService::addressesToStrings($message->getTo()));
    }

    #[Test]
    public function rawMessageIsLeftUntouched(): void
    {
        $message = new RawMessage('raw content');
        $listener = new BeforeMailerSentMessage(
            $this->createRedirectService(['activate' => '1', 'recipient' => 'dev@example.com'])
        );

        $listener(new BeforeMailerSentMessageEvent($this->createStub(MailerInterface::class), $message));

        self::assertSame('raw content', $message->toString());
    }

    #[Test]
    public function explicitEnvelopeIsRedirected(): void
    {
        $message = new Email()->from('noreply@example.com')->to('customer@example.com')->bcc('secret@example.com')->text('Body');
        $envelope = new Envelope(new Address('noreply@example.com'), [new Address('customer@example.com'), new Address('secret@example.com')]);
        $listener = new BeforeMailerSentMessage(
            $this->createRedirectService(['activate' => '1', 'recipient' => 'dev@example.com'])
        );

        $listener(new BeforeMailerSentMessageEvent($this->createStub(MailerInterface::class), $message, $envelope));

        self::assertSame(['dev@example.com'], RedirectService::addressesToStrings($envelope->getRecipients()));
    }
}
