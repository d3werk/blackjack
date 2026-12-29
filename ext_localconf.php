<?php
declare(strict_types=1);

use D3werk\Blackjack\Controller\RankingController;
use D3werk\Blackjack\Controller\TableController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin('Blackjack', 'Table', [TableController::class => 'index'], [TableController::class => 'index']);
ExtensionUtility::configurePlugin('Blackjack', 'Ranking', [RankingController::class => 'index'], [RankingController::class => 'index']);
