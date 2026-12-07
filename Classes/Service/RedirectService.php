<?php

declare(strict_types=1);

namespace Ameos\AmeosMailredirect\Service;

use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationPathDoesNotExistException;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Redirects outgoing mails to the debug recipients configured in the extension settings.
 */
final readonly class RedirectService
{
    private const string EXTENSION_KEY = 'ameos_mailredirect';
    private const string ADDRESS_SEPARATOR = ';';

    public function __construct(
        private ExtensionConfiguration $extensionConfiguration,
    ) {
    }

    public function isEnabled(): bool
    {
        return (bool)$this->getConfiguration('activate');
    }

    public function isCopyEnabled(): bool
    {
        return (bool)$this->getConfiguration('copy/activate');
    }

    public function getSubjectPrefix(): string
    {
        return trim($this->getConfiguration('subject_prefix'));
    }

    /**
     * @return list<Address>
     */
    public function getRecipients(): array
    {
        return $this->getAddresses('recipient');
    }

    /**
     * @return list<Address>
     */
    public function getRecipientsForCopy(): array
    {
        return $this->getAddresses('copy/recipient');
    }

    /**
     * Applies subject prefix and recipient redirection to the given message.
     *
     * When redirection is enabled, "To" is replaced by the debug recipients, "Bcc" is removed and "Cc" is
     * either replaced by the copy recipients (copy enabled) or removed: no original recipient receives the mail.
     *
     * @param list<string>|null $originalRecipients Original "To" addresses; read from the message when null
     */
    public function redirect(Email $message, ?array $originalRecipients = null): void
    {
        $this->prefixSubject($message);
        $redirectionEnabled = $this->isEnabled();

        if ($redirectionEnabled) {
            $originalRecipients ??= self::addressesToStrings($message->getTo());
            $message->to(...$this->getRecipients());
            self::appendRecipientNotice($message, 'To', $originalRecipients);
        }

        if ($this->isCopyEnabled()) {
            $originalCopyRecipients = self::addressesToStrings($message->getCc());
            $message->cc(...$this->getRecipientsForCopy());
            self::appendRecipientNotice($message, 'Cc', $originalCopyRecipients);
        } elseif ($redirectionEnabled) {
            self::removeRecipients($message, 'Cc', $message->getCc());
        }

        if ($redirectionEnabled) {
            self::removeRecipients($message, 'Bcc', $message->getBcc());
        }
    }

    /**
     * Aligns explicit envelope recipients with the (redirected) message headers,
     * as the transport delivers to the envelope recipients, not to the headers.
     */
    public function redirectEnvelope(Envelope $envelope, Email $message): void
    {
        if (!$this->isEnabled() && !$this->isCopyEnabled()) {
            return;
        }

        $envelope->setRecipients([...$message->getTo(), ...$message->getCc(), ...$message->getBcc()]);
    }

    /**
     * @param array<Address> $addresses
     * @return list<string>
     */
    public static function addressesToStrings(array $addresses): array
    {
        return array_values(array_map(static fn (Address $address): string => $address->getAddress(), $addresses));
    }

    private function prefixSubject(Email $message): void
    {
        $prefix = $this->getSubjectPrefix();
        if ($prefix !== '') {
            $message->subject(trim($prefix . ' ' . ($message->getSubject() ?? '')));
        }
    }

    /**
     * @param array<Address> $addresses
     */
    private static function removeRecipients(Email $message, string $header, array $addresses): void
    {
        $message->getHeaders()->remove($header);
        if ($addresses !== []) {
            self::appendRecipientNotice($message, $header, self::addressesToStrings($addresses));
        }
    }

    /**
     * @param list<string> $addresses
     */
    private static function appendRecipientNotice(Email $message, string $label, array $addresses): void
    {
        $recipientList = implode(self::ADDRESS_SEPARATOR, $addresses);

        $htmlBody = $message->getHtmlBody();
        if (is_string($htmlBody) && $htmlBody !== '') {
            $message->html(
                sprintf('%s<br />%s : %s', $htmlBody, $label, htmlspecialchars($recipientList, ENT_QUOTES | ENT_HTML5)),
                $message->getHtmlCharset() ?? 'utf-8'
            );
        }

        $textBody = $message->getTextBody();
        if (is_string($textBody) && $textBody !== '') {
            $message->text(
                sprintf('%s%s%s : %s', $textBody, PHP_EOL, $label, $recipientList),
                $message->getTextCharset() ?? 'utf-8'
            );
        }
    }

    /**
     * @return list<Address>
     */
    private function getAddresses(string $path): array
    {
        $addresses = GeneralUtility::trimExplode(self::ADDRESS_SEPARATOR, $this->getConfiguration($path), true);

        return array_map(static fn (string $address): Address => new Address($address), $addresses);
    }

    private function getConfiguration(string $path): string
    {
        try {
            return self::toString($this->extensionConfiguration->get(self::EXTENSION_KEY, $path));
        } catch (ExtensionConfigurationExtensionNotConfiguredException | ExtensionConfigurationPathDoesNotExistException) {
            return '';
        }
    }

    private static function toString(mixed $value): string
    {
        return is_scalar($value) ? (string)$value : '';
    }
}
