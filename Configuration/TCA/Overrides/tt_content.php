<?php
declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::registerPlugin(
    'Blackjack',
    'Table',
    'Blackjack – Spieltisch',
    'blackjack-table',
    'plugins',
    'Spiel mit Profil, Registrierung und Top 10. Ohne Benutzerordner und Gruppe startet eine Gastpartie. Einrichtung unter Site → Blackjack.',
    'FILE:EXT:blackjack/Configuration/FlexForms/Table.xml',
);
ExtensionUtility::registerPlugin(
    'Blackjack',
    'Ranking',
    'Blackjack – Ranglisten',
    'blackjack-ranking',
    'plugins',
    'Öffentliche Top 10 nach Chiprekord, gewonnenen Händen und Blackjacks. Zeigt nur Spielernamen und Werte.',
    'FILE:EXT:blackjack/Configuration/FlexForms/Ranking.xml',
);
