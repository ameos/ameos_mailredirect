<?php

declare(strict_types=1);

namespace Ameos\AmeosMailredirect\EventListener;

use Ameos\AmeosMailredirect\Service\RedirectService;
use Symfony\Component\Mime\Email;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Mail\Event\BeforeMailerSentMessageEvent;

/**
 * Redirects every mail sent through the TYPO3 mailer when redirection is enabled.
 */
#[AsEventListener(identifier: 'ameos/mailredirect/beforemailersentmessage')]
final readonly class BeforeMailerSentMessage
{
    public function __construct(
        private RedirectService $redirectService,
    ) {
    }

    public function __invoke(BeforeMailerSentMessageEvent $event): void
    {
        $message = $event->getMessage();
        if ($message instanceof Email) {
            $this->redirectService->redirect($message);
            $envelope = $event->getEnvelope();
            if ($envelope !== null) {
                $this->redirectService->redirectEnvelope($envelope, $message);
            }
        }
    }
}
