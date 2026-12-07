<?php

declare(strict_types=1);

namespace Ameos\AmeosMailredirect\Tests\Unit;

use Ameos\AmeosMailredirect\Service\RedirectService;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Utility\ArrayUtility;

/**
 * Builds a RedirectService backed by an in-memory extension configuration.
 */
trait ExtensionConfigurationTrait
{
    /**
     * @param array<string, mixed>|null $configuration null simulates a not configured extension
     */
    private function createRedirectService(?array $configuration): RedirectService
    {
        $extensionConfiguration = $this->createStub(ExtensionConfiguration::class);
        $extensionConfiguration->method('get')->willReturnCallback(
            static function (string $extension, string $path = '') use ($configuration): mixed {
                if ($configuration === null) {
                    throw new ExtensionConfigurationExtensionNotConfiguredException('Not configured', 1764590000);
                }

                return ArrayUtility::isValidPath($configuration, $path)
                    ? ArrayUtility::getValueByPath($configuration, $path)
                    : null;
            }
        );

        return new RedirectService($extensionConfiguration);
    }
}
