<?php

declare(strict_types=1);

namespace Ameos\AmeosMailredirect\Tests\Unit\Service;

use Ameos\AmeosMailredirect\Service\RedirectService;
use Ameos\AmeosMailredirect\Tests\Unit\ExtensionConfigurationTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

#[CoversClass(RedirectService::class)]
final class RedirectServiceTest extends UnitTestCase
{
    use ExtensionConfigurationTrait;

    #[Test]
    public function settingsAreReadFromExtensionConfiguration(): void
    {
        $subject = $this->createRedirectService([
            'activate' => '1',
            'subject_prefix' => ' [DEV] ',
            'recipient' => 'dev1@example.com; dev2@example.com;',
            'copy' => ['activate' => '0', 'recipient' => ''],
        ]);

        self::assertTrue($subject->isEnabled());
        self::assertFalse($subject->isCopyEnabled());
        self::assertSame('[DEV]', $subject->getSubjectPrefix());
        self::assertSame(
            ['dev1@example.com', 'dev2@example.com'],
            RedirectService::addressesToStrings($subject->getRecipients())
        );
        self::assertSame([], $subject->getRecipientsForCopy());
    }

    #[Test]
    public function missingConfigurationDisablesEverything(): void
    {
        $subject = $this->createRedirectService(null);

        self::assertFalse($subject->isEnabled());
        self::assertFalse($subject->isCopyEnabled());
        self::assertSame('', $subject->getSubjectPrefix());
        self::assertSame([], $subject->getRecipients());
    }

    #[Test]
    public function disabledRedirectionOnlyPrefixesSubject(): void
    {
        $message = $this->createMessage();
        $this->createRedirectService(['activate' => '0', 'subject_prefix' => '[DEV]'])->redirect($message);

        self::assertSame('[DEV] Hello', $message->getSubject());
        self::assertSame(['customer@example.com'], RedirectService::addressesToStrings($message->getTo()));
        self::assertSame('<p>Body</p>', $message->getHtmlBody());
        self::assertSame('Body', $message->getTextBody());
    }

    #[Test]
    public function withoutPrefixSubjectIsUnchanged(): void
    {
        $message = $this->createMessage();
        $this->createRedirectService(['activate' => '0', 'subject_prefix' => ''])->redirect($message);

        self::assertSame('Hello', $message->getSubject());
    }

    #[Test]
    public function enabledRedirectionReplacesRecipientsAndAppendsOriginalOnes(): void
    {
        $message = $this->createMessage();
        $message->addTo('other@example.com');

        $this->createRedirectService([
            'activate' => '1',
            'recipient' => 'dev1@example.com;dev2@example.com',
        ])->redirect($message);

        self::assertSame(
            ['dev1@example.com', 'dev2@example.com'],
            RedirectService::addressesToStrings($message->getTo())
        );
        self::assertSame(
            '<p>Body</p><br />To : customer@example.com;other@example.com<br />Cc : cc@example.com',
            $message->getHtmlBody()
        );
        self::assertSame(
            'Body' . PHP_EOL . 'To : customer@example.com;other@example.com' . PHP_EOL . 'Cc : cc@example.com',
            $message->getTextBody()
        );
    }

    #[Test]
    public function enabledRedirectionRemovesCcAndBcc(): void
    {
        $message = $this->createMessage()->bcc('secret@example.com', 'secret2@example.com');
        $this->createRedirectService(['activate' => '1', 'recipient' => 'dev@example.com'])->redirect($message);

        self::assertSame(['dev@example.com'], RedirectService::addressesToStrings($message->getTo()));
        self::assertSame([], $message->getCc());
        self::assertSame([], $message->getBcc());
        self::assertFalse($message->getHeaders()->has('Cc'));
        self::assertFalse($message->getHeaders()->has('Bcc'));
        self::assertSame(
            'Body' . PHP_EOL . 'To : customer@example.com' . PHP_EOL . 'Cc : cc@example.com'
            . PHP_EOL . 'Bcc : secret@example.com;secret2@example.com',
            $message->getTextBody()
        );
    }

    #[Test]
    public function noNoticeIsAddedForAbsentCcAndBcc(): void
    {
        $message = new Email()->from('noreply@example.com')->to('customer@example.com')->text('Body');
        $this->createRedirectService(['activate' => '1', 'recipient' => 'dev@example.com'])->redirect($message);

        self::assertSame('Body' . PHP_EOL . 'To : customer@example.com', $message->getTextBody());
    }

    #[Test]
    public function disabledRedirectionKeepsBccEvenWithCopyEnabled(): void
    {
        $message = $this->createMessage()->bcc('secret@example.com');
        $this->createRedirectService([
            'activate' => '0',
            'copy' => ['activate' => '1', 'recipient' => 'copy@example.com'],
        ])->redirect($message);

        self::assertSame(['secret@example.com'], RedirectService::addressesToStrings($message->getBcc()));
        self::assertSame(['copy@example.com'], RedirectService::addressesToStrings($message->getCc()));
    }

    #[Test]
    public function envelopeRecipientsFollowRedirectedHeaders(): void
    {
        $message = $this->createMessage()->bcc('secret@example.com');
        $envelope = new Envelope(new Address('noreply@example.com'), [new Address('customer@example.com'), new Address('secret@example.com')]);
        $subject = $this->createRedirectService([
            'activate' => '1',
            'recipient' => 'dev@example.com',
            'copy' => ['activate' => '1', 'recipient' => 'copy@example.com'],
        ]);

        $subject->redirect($message);
        $subject->redirectEnvelope($envelope, $message);

        self::assertSame(['dev@example.com', 'copy@example.com'], RedirectService::addressesToStrings($envelope->getRecipients()));
        self::assertSame('noreply@example.com', $envelope->getSender()->getAddress());
    }

    #[Test]
    public function envelopeIsUntouchedWhenNothingIsRedirected(): void
    {
        $message = $this->createMessage();
        $envelope = new Envelope(new Address('noreply@example.com'), [new Address('other@example.com')]);

        $this->createRedirectService(['activate' => '0'])->redirectEnvelope($envelope, $message);

        self::assertSame(['other@example.com'], RedirectService::addressesToStrings($envelope->getRecipients()));
    }

    #[Test]
    public function explicitOriginalRecipientsAreUsedForNotice(): void
    {
        $message = $this->createMessage();
        $this->createRedirectService(['activate' => '1', 'recipient' => 'dev@example.com'])
            ->redirect($message, ['reader@example.com']);

        self::assertSame('Body' . PHP_EOL . 'To : reader@example.com' . PHP_EOL . 'Cc : cc@example.com', $message->getTextBody());
    }

    #[Test]
    public function emptyBodiesAreNotCreated(): void
    {
        $message = new Email()->from('noreply@example.com')->to('customer@example.com')->text('Only text');
        $this->createRedirectService(['activate' => '1', 'recipient' => 'dev@example.com'])->redirect($message);

        self::assertNull($message->getHtmlBody());
        self::assertSame('Only text' . PHP_EOL . 'To : customer@example.com', $message->getTextBody());
    }

    #[Test]
    public function htmlNoticeIsEscaped(): void
    {
        $message = new Email()
            ->from('noreply@example.com')
            ->to(new Address('o\'brien@example.com'))
            ->html('<p>Body</p>');
        $this->createRedirectService(['activate' => '1', 'recipient' => 'dev@example.com'])->redirect($message);

        self::assertSame('<p>Body</p><br />To : o&apos;brien@example.com', $message->getHtmlBody());
    }

    #[Test]
    public function copyRedirectionReplacesCcAndAppendsOriginalOnes(): void
    {
        $message = $this->createMessage();
        $this->createRedirectService([
            'activate' => '0',
            'copy' => ['activate' => '1', 'recipient' => 'copy@example.com'],
        ])->redirect($message);

        self::assertSame(['customer@example.com'], RedirectService::addressesToStrings($message->getTo()));
        self::assertSame(['copy@example.com'], RedirectService::addressesToStrings($message->getCc()));
        self::assertSame('<p>Body</p><br />Cc : cc@example.com', $message->getHtmlBody());
        self::assertSame('Body' . PHP_EOL . 'Cc : cc@example.com', $message->getTextBody());
    }

    #[Test]
    public function redirectionAndCopyCanBeCombined(): void
    {
        $message = $this->createMessage()->bcc('secret@example.com');
        $this->createRedirectService([
            'activate' => '1',
            'recipient' => 'dev@example.com',
            'subject_prefix' => '[DEV]',
            'copy' => ['activate' => '1', 'recipient' => 'copy@example.com'],
        ])->redirect($message);

        self::assertSame('[DEV] Hello', $message->getSubject());
        self::assertSame(['dev@example.com'], RedirectService::addressesToStrings($message->getTo()));
        self::assertSame(['copy@example.com'], RedirectService::addressesToStrings($message->getCc()));
        self::assertSame(
            'Body' . PHP_EOL . 'To : customer@example.com' . PHP_EOL . 'Cc : cc@example.com'
            . PHP_EOL . 'Bcc : secret@example.com',
            $message->getTextBody()
        );
        self::assertSame([], $message->getBcc());
    }

    private function createMessage(): Email
    {
        return new Email()
            ->from('noreply@example.com')
            ->to('customer@example.com')
            ->cc('cc@example.com')
            ->subject('Hello')
            ->html('<p>Body</p>')
            ->text('Body');
    }
}
