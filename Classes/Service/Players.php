<?php
declare(strict_types=1);

namespace D3werk\Blackjack\Service;

use D3werk\Blackjack\Domain\Game;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use DomainException;
use TYPO3\CMS\Core\Database\ConnectionPool;

final class Players
{
    private readonly Connection $db;

    public function __construct(ConnectionPool $pool)
    {
        $this->db = $pool->getConnectionForTable('tx_blackjack_player');
    }

    public function isMember(int $uid, int $pid, int $group): bool
    {
        $groups = $this->db->fetchOne(
            'SELECT usergroup FROM fe_users WHERE uid=? AND pid=? AND disable=0 AND deleted=0
             AND starttime<=? AND (endtime=0 OR endtime>?)',
            [$uid,$pid,time(),time()]
        );
        return in_array((string)$group,explode(',',(string)$groups),true);
    }

    public function find(int $uid): array|false
    {
        return $this->db->fetchAssociative('SELECT * FROM tx_blackjack_player WHERE player_id=?', [$uid]);
    }

    public function create(int $uid, string $alias): void
    {
        if (!preg_match('/^[a-zA-Z0-9_-]{3,12}$/D', $alias)) {
            throw new DomainException('Bitte verwende 3–12 Zeichen aus A–Z, a–z, 0–9, _ oder -.');
        }
        try {
            $this->db->insert('tx_blackjack_player', [
                'player_id'=>$uid, 'nickname'=>strtolower($alias), 'game_state'=>(new Game())->save(),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new DomainException('Spielername bereits vergeben oder Profil bereits vorhanden.');
        }
    }

    public function move(int $uid, string $revision, string $move, string $bet): void
    {
        $p = $this->find($uid);
        $conflict = 'Der Spielstand hat sich geändert. Prüfe den aktuellen Tisch.';
        if (!$p || (string)$p['revision'] !== $revision) {
            throw new DomainException($conflict);
        }
        $game = new Game($p['game_state']);
        $before = $game->view();
        $game->play($move, preg_match('/^[0-9]{1,7}$/D', $bet) ? (int)$bet : 0);
        $after = $game->view();
        $changes = ['revision' => (int)$revision + 1, 'game_state' => $game->save()];
        $round = null;
        if ($after['phase'] === 'done') {
            $now = time();
            if ($after['bank'] > (int)$p['best']) {
                $changes += ['best' => $after['bank'], 'hands' => $after['count'], 'achieved' => $now];
            }
            // Count only newly settled hands. Series counters can predate the upgrade or be reset.
            $round = [
                'player_id' => $uid,
                'revision' => $changes['revision'],
                'played_at' => $now,
                'bank' => $after['bank'],
                'stake' => $after['stake'],
                'net' => $after['net'],
                'wins' => $after['win'] - $before['win'],
                'losses' => $after['loss'] - $before['loss'],
                'pushes' => $after['push'] - $before['push'],
                'blackjacks' => $after['blackjacks'] - $before['blackjacks'],
            ];
            $changes['last_played'] = $now;
            $changes['total_rounds'] = (int)$p['total_rounds'] + 1;
            foreach (['stake', 'net', 'wins', 'losses', 'pushes', 'blackjacks'] as $metric) {
                $changes['total_' . $metric] = (int)$p['total_' . $metric] + $round[$metric];
            }
        }

        // A stale move must never publish a result. A failed insert must also roll back the move.
        $criteria = ['player_id' => $uid, 'revision' => (int)$revision];
        $this->db->transactional(function () use ($changes, $criteria, $conflict, $round): void {
            if ($this->db->update('tx_blackjack_player', $changes, $criteria) !== 1) {
                throw new DomainException($conflict);
            }
            if ($round !== null) {
                $this->db->insert('tx_blackjack_round', $round);
            }
        });
    }
}
