<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Update Report',
    'description' => 'Reports the TYPO3, PHP and extension versions of a website to a central overview, for agencies that look after several TYPO3 websites',
    'category' => 'misc',
    'state' => 'stable',
    'author' => 'Yaman Saddour',
    'version' => '1.0.1',
    'constraints' => [
        'depends' => [
            'typo3' => '11.5.0-14.3.99',
            'php' => '7.4.0-8.5.99',
        ],
        'conflicts' => [],
        'suggests' => [
            'scheduler' => '',
        ],
    ],
];
