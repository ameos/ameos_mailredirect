<?php

declare(strict_types=1);

namespace Ameos\AmeosMailredirect\EventListener;

use Ameos\AmeosMailredirect\Service\RedirectService;
use In2code\Luxletter\Events\SendMailSendNewsletterBeforeMailMessageEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;

/**
 * Redirects newsletters sent by EXT:luxletter (only dispatched when that extension is installed).
 */
#[AsEventListener(
    identifier: 'ameos/mailredirect/luxsendmailsendnewsletterbeforeMailmessageevent',
    event: SendMailSendNewsletterBeforeMailMessageEvent::class,
)]
final readonly class LuxSendMailSendNewsletterBeforeMailMessageEvent
{
    public function __construct(
        private RedirectService $redirectService,
    ) {
    }

    public function __invoke(SendMailSendNewsletterBeforeMailMessageEvent $event): void
    {
        $originalRecipients = array_map(strval(...), array_keys($event->getReceiver()));
        $this->redirectService->redirect($event->getMailMessage(), $originalRecipients);
    }
}
