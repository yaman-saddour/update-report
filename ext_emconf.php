<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Update Report',
    'description' => 'Sends the TYPO3, PHP and extension versions of a website to an online overview where agencies see which of their TYPO3 websites need updates',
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
