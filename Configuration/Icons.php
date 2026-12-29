<?php
declare(strict_types=1);

use TYPO3\CMS\Core\Imaging\IconProvider\SvgIconProvider;

return [
    'blackjack-ranking' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:blackjack/Resources/Public/Icons/Ranking.svg',
    ],
    'blackjack-table' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:blackjack/Resources/Public/Icons/Extension.svg',
    ],
];
