<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'OAuth2 Server',
    'description' => 'OAuth2 server for TYPO3 based on PHP League\'s OAuth2 Server.',
    'category' => 'fe',
    'author' => 'R3 H6',
    'author_email' => 'r3h6@outlook.com',
    'state' => 'beta',
    'version' => '2.2.0',
    'constraints' => [
        'depends' => [
            'typo3' => '12.4.33-14.3.99',
        ],
        'conflicts' => [],
        'suggests' => [
            'scheduler' => '12.4.33-14.3.99',
        ],
    ],
];
