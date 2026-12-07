# ameos_mailredirect

Mail redirection for developers in TYPO3 (v14.3+, PHP 8.4+).

Every mail sent through the TYPO3 mailer (and EXT:luxletter newsletters, when installed) can be:

- prefixed with a subject prefix,
- redirected to one or more debug recipients (`;` separated): "To" is replaced, "Bcc" is removed and "Cc" is removed
  (or replaced by the copy recipients when the copy option is enabled), so no original recipient receives the mail.
  The original addresses are appended to the body (`To : …`, `Cc : …`, `Bcc : …`),
- have its "Cc" recipients replaced by debug copy recipients (copy option, also usable without redirection).

Explicit SMTP envelopes passed to the mailer are redirected too.

Configure it in *Admin Tools > Settings > Extension Configuration > ameos_mailredirect*, or per environment:

```php
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['ameos_mailredirect'] = [
    'activate' => '1',
    'recipient' => 'dev@example.com;qa@example.com',
    'subject_prefix' => '[DEV]',
    'copy' => ['activate' => '0', 'recipient' => ''],
];
```

When redirection is enabled with no recipient, the message has no "To" header and the mailer refuses to send it:
mails never leak to real recipients because of a missing setting.

## Tests

```bash
vendor/bin/phpunit -c packages/ameos_mailredirect/Tests/Unit/UnitTests.xml
```
