<?php

declare(strict_types=1);

namespace Ameos\AmeosMailredirect\Tests\Unit\EventListener;

use Ameos\AmeosMailredirect\EventListener\LuxSendMailSendNewsletterBeforeMailMessageEvent;
use Ameos\AmeosMailredirect\Service\RedirectService;
use Ameos\AmeosMailredirect\Tests\Unit\ExtensionConfigurationTrait;
use In2code\Luxletter\Events\SendMailSendNewsletterBeforeMailMessageEvent;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Mime\Email;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

#[CoversClass(LuxSendMailSendNewsletterBeforeMailMessageEvent::class)]
final class LuxSendMailSendNewsletterBeforeMailMessageEventTest extends UnitTestCase
{
    use ExtensionConfigurationTrait;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        if (!class_exists(SendMailSendNewsletterBeforeMailMessageEvent::class)) {
            require_once __DIR__ . '/../../Stubs/SendMailSendNewsletterBeforeMailMessageEvent.php';
        }
    }

    #[Test]
    public function newsletterIsRedirectedAndReceiverIsNoticed(): void
    {
        $message = new Email()
            ->from('noreply@example.com')
            ->to('reader@example.com')
            ->subject('Newsletter')
            ->html('<p>News</p>')
            ->text('News');
        $listener = new LuxSendMailSendNewsletterBeforeMailMessageEvent(
            $this->createRedirectService(['activate' => '1', 'recipient' => 'dev@example.com', 'subject_prefix' => '[DEV]'])
        );

        $listener(new SendMailSendNewsletterBeforeMailMessageEvent($message, ['reader@example.com' => 'Reader']));

        self::assertSame('[DEV] Newsletter', $message->getSubject());
        self::assertSame(['dev@example.com'], RedirectService::addressesToStrings($message->getTo()));
        self::assertSame('<p>News</p><br />To : reader@example.com', $message->getHtmlBody());
        self::assertSame('News' . PHP_EOL . 'To : reader@example.com', $message->getTextBody());
    }
}
