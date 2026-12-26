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
        $game->play($move, preg_match('/^[0-9]{1,7}$/D',$bet) ? (int)$bet : 0);
        $v = $game->view();
        $changes = ['revision'=>(int)$revision+1, 'game_state'=>$game->save()];
        if ($v['phase']==='done' && $v['bank'] > (int)$p['best']) {
            $changes += ['best'=>$v['bank'], 'hands'=>$v['count'], 'achieved'=>time()];
        }
        // Compare and swap: state, balance and high score share one write.
        if ($this->db->update('tx_blackjack_player', $changes, ['player_id'=>$uid,'revision'=>(int)$revision]) !== 1) {
            throw new DomainException($conflict);
        }
    }

    public function leaders(int $pid, int $group): array
    {
        $rows = $this->db->fetchAllAssociative(
            'SELECT p.nickname, p.best, p.hands, p.achieved FROM tx_blackjack_player p
             INNER JOIN fe_users u ON u.uid=p.player_id
             WHERE u.pid=? AND u.deleted=0 AND u.disable=0 AND u.starttime<=?
             AND (u.endtime=0 OR u.endtime>?) AND p.best>0
             AND (u.usergroup=? OR u.usergroup LIKE ? OR u.usergroup LIKE ? OR u.usergroup LIKE ?)
             ORDER BY p.best DESC,p.achieved ASC,p.player_id ASC LIMIT 10',
            [$pid,time(),time(),(string)$group,"$group,%","%,$group","%,$group,%"]
        );
        foreach ($rows as &$row) {
            $row['date'] = date('d.m.Y',(int)$row['achieved']);
        }
        return $rows;
    }
}
