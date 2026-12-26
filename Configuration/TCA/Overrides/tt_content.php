<?php
declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();
ExtensionUtility::registerPlugin('Blackjack', 'Table', 'Blackjack – Spieltisch und Registrierung', 'blackjack-table');
