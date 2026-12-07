<?php

declare(strict_types=1);

/** @var array<string, array<string, mixed>> $EM_CONF */
$EM_CONF['ameos_mailredirect'] = [
    'title' => 'Mail redirect for debug',
    'description' => 'This extension redirect all mail send with TYPO3 API to a debug address for developpement period.',
    'category' => 'misc',
    'version' => '4.0.0',
    'state' => 'stable',
    'author' => 'Ameos Team',
    'author_email' => 'typo3dev@ameos.com',
    'author_company' => 'Ameos',
    'constraints' => [
        'depends' => [
            'typo3' => '14.3.0-14.3.99',
            'php' => '8.4.0-8.5.99',
        ],
        'conflicts' => [],
        'suggests' => [
            'luxletter' => '',
        ],
    ],
];
