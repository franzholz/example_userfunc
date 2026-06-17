<?php

########################################################################
# Extension Manager/Repository config file for ext "example_userfunc".
########################################################################

$EM_CONF[$_EXTKEY] = [
    'title' => 'Example extension for userfunc',
    'description' => 'Only for study purposes',
    'category' => 'plugin',
    'version' => '1.0.0',
    'state' => 'stable',
    'author' => 'Franz Holzinger',
    'author_email' => 'franz@ttproducts.de',
    'author_company' => 'jambage.com',
    'constraints' => [
        'depends' => [
            'typo3' => '14.3.0-14.3.99',
            'div2007' => '2.4.2-0.0.0',
        ],
        'conflicts' => [
        ],
        'suggests' => [
        ],
    ],
];
