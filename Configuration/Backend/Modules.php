<?php
declare(strict_types=1);

use D3werk\Blackjack\Controller\Backend\DashboardController;

return [
    'site_blackjack' => [
        'parent' => 'site',
        'access' => 'admin',
        'path' => '/module/site/blackjack',
        'iconIdentifier' => 'blackjack-table',
        'labels' => [
            'title' => 'Blackjack',
            'shortDescription' => 'Spielerkonten, Spielrunden und Ranglisten',
            'description' => 'Blackjack je Website auswerten und die Einrichtung prüfen.',
        ],
        'routes' => [
            '_default' => ['target' => DashboardController::class . '::handleRequest'],
        ],
    ],
];
