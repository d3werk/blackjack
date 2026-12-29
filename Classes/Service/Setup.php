<?php
declare(strict_types=1);

namespace D3werk\Blackjack\Service;

use Doctrine\DBAL\Exception;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Set\SetRegistry;

/** The backend diagnosis and both plugins use exactly the same access boundaries. */
final readonly class Setup
{
    public function __construct(private ConnectionPool $pool, private SetRegistry $sets) {}

    public function inspect(Site $site): array
    {
        $settings = $site->getSettings();
        $pid = (int)$settings->get('blackjack.storagePid', 0);
        $group = (int)$settings->get('blackjack.groupUid', 0);
        $login = (int)$settings->get('blackjack.loginPid', 0);
        $sender = trim((string)$settings->get('blackjack.sender', ''));
        $hasSet = in_array('d3werk/blackjack', array_column($this->sets->getSets(...$site->getSets()), 'name'), true);

        $pages = $this->pool->getConnectionForTable('pages');
        $folder = $pid > 0 ? $pages->fetchOne(
            'SELECT title FROM pages WHERE uid=? AND doktype=254 AND deleted=0', [$pid]
        ) : false;
        $groupTitle = $group > 0 && $folder !== false ? $this->pool->getConnectionForTable('fe_groups')->fetchOne(
            'SELECT title FROM fe_groups WHERE uid=? AND pid=? AND deleted=0 AND hidden=0', [$group, $pid]
        ) : false;
        $loginValid = $login === 0 || ($login > 0 && $pages->fetchOne(
            'SELECT uid FROM pages WHERE uid=? AND deleted=0 AND hidden=0', [$login]
        ));
        $mailValid = (bool)filter_var($sender, FILTER_VALIDATE_EMAIL);
        $database = $this->databaseReady();
        $ready = $database && $folder !== false && $groupTitle !== false;

        return [
            'storagePid' => $pid,
            'validFolder' => $folder !== false,
            'groupUid' => $group,
            'sender' => $sender,
            'loginPid' => $loginValid ? $login : 0,
            'ready' => $ready,
            'registration' => $ready && $mailValid,
            'checks' => [
                [
                    'label' => 'Site Set',
                    'ok' => $hasSet,
                    'message' => $hasSet ? 'd3werk/blackjack ist eingebunden.'
                        : 'In der Site-Konfiguration „Blackjack – Spieltisch und Ranglisten“ hinzufügen und speichern.',
                ],
                [
                    'label' => 'Datenbank',
                    'ok' => $database,
                    'message' => $database ? 'Profile, Spielrunden und Registrierung sind verfügbar.'
                        : 'Schema mit vendor/bin/typo3 extension:setup aktualisieren. Die drei Blackjack-Tabellen und fe_users benötigen dieselbe Verbindung.',
                ],
                [
                    'label' => 'Benutzerordner',
                    'ok' => $folder !== false,
                    'message' => $folder !== false ? "$folder (UID $pid)"
                        : 'Einen Ordner für Website-Benutzer anlegen und unter blackjack.storagePid auswählen.',
                ],
                [
                    'label' => 'Spielergruppe',
                    'ok' => $groupTitle !== false,
                    'message' => $groupTitle !== false ? "$groupTitle (UID $group)"
                        : 'Eine aktive Website-Benutzergruppe im Benutzerordner anlegen und ihre UID unter blackjack.groupUid eintragen.',
                ],
                [
                    'label' => 'Anmeldeseite',
                    'ok' => $loginValid,
                    'message' => !$loginValid ? 'Unter blackjack.loginPid eine sichtbare Seite auswählen.'
                        : ($login ? "Frontend-Login auf Seite $login einfügen." : 'Frontend-Login über dem Spieltisch einfügen.'),
                ],
                [
                    'label' => 'Selbstregistrierung',
                    'ok' => $sender === '' || $mailValid,
                    'message' => $sender === '' ? 'Deaktiviert. Bei Bedarf unter blackjack.sender eine freigegebene Absenderadresse eintragen.'
                        : ($mailValid ? 'Absenderformat gültig. Versand mit einem Testkonto prüfen.' : 'E-Mail-Adresse unter blackjack.sender korrigieren oder leeren.'),
                ],
            ],
        ];
    }

    /** Show available UIDs only to the backend administrator. Never infer a registration group. */
    public function groupsInFolder(int $pid): array
    {
        return $this->pool->getConnectionForTable('fe_groups')->fetchAllAssociative(
            'SELECT uid, title FROM fe_groups WHERE pid=? AND deleted=0 AND hidden=0 ORDER BY title, uid',
            [$pid]
        );
    }

    private function databaseReady(): bool
    {
        $db = $this->pool->getConnectionForTable('fe_users');
        foreach (['tx_blackjack_player', 'tx_blackjack_round', 'tx_blackjack_ticket'] as $table) {
            if ($this->pool->getConnectionForTable($table) !== $db) {
                return false;
            }
        }
        // Validate even partially upgraded installations without scanning records or reading card data.
        try {
            $db->executeQuery('SELECT p.player_id, p.revision, p.nickname, p.game_state, p.best, p.hands,
                p.achieved, p.total_rounds, p.total_wins, p.total_losses, p.total_pushes, p.total_blackjacks,
                p.total_stake, p.total_net, p.last_played, r.player_id, r.revision, r.played_at,
                r.stake, r.net, r.bank, r.wins, r.losses, r.pushes, r.blackjacks,
                t.ticket_id, t.digest, t.attempts, t.expires
                FROM tx_blackjack_player p, tx_blackjack_round r, tx_blackjack_ticket t WHERE 1=0')->free();
            return true;
        } catch (Exception) {
            return false;
        }
    }
}
