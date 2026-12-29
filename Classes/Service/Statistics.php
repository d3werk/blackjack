<?php
declare(strict_types=1);

namespace D3werk\Blackjack\Service;

use Doctrine\DBAL\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * All reports are scoped to current direct members of the selected folder and group.
 * Only rankings() is public-facing. Backend reports include disabled and expired accounts.
 */
final class Statistics
{
    private const PAGE_SIZE = 25;
    private const MEMBERS = ' FROM fe_users u LEFT JOIN tx_blackjack_player p ON p.player_id = u.uid';
    private const SCOPE = ' WHERE u.deleted = 0 AND u.pid = ?
        AND (u.usergroup = ? OR u.usergroup LIKE ? OR u.usergroup LIKE ? OR u.usergroup LIKE ?)';
    private const ACTIVE = 'u.disable = 0 AND u.starttime <= ? AND (u.endtime = 0 OR u.endtime > ?)';
    private const HISTORY = self::MEMBERS . ' JOIN tx_blackjack_round r ON r.player_id = p.player_id' . self::SCOPE;

    private readonly Connection $db;

    public function __construct(ConnectionPool $pool)
    {
        $this->db = $pool->getConnectionForTable('tx_blackjack_player');
    }

    private function scope(int $pid, int $group): array
    {
        if ($pid < 1 || $group < 1) {
            throw new \InvalidArgumentException('Benutzerordner und Gruppe fehlen.');
        }
        // Match whole numeric IDs in TYPO3's comma-separated list (7 must not match 17).
        return [$pid, (string)$group, "$group,%", "%,$group", "%,$group,%"];
    }

    public function rankings(int $pid, int $group): array
    {
        $now = time();
        $params = [...$this->scope($pid, $group), $now, $now];
        $boards = [];
        foreach (['best' => 'best', 'wins' => 'total_wins', 'blackjacks' => 'total_blackjacks'] as $name => $field) {
            $tie = $name === 'best' ? 'p.achieved ASC, ' : '';
            $rows = $this->db->fetchAllAssociative(
                "SELECT p.nickname, p.$field AS score" . self::MEMBERS . self::SCOPE
                . ' AND ' . self::ACTIVE . " AND p.$field > 0
                   ORDER BY p.$field DESC, {$tie}p.player_id ASC LIMIT 10",
                $params
            );
            $boards[$name] = [];
            foreach ($rows as $index => $row) {
                $boards[$name][] = [
                    'rank' => $index + 1,
                    'nickname' => $row['nickname'],
                    'score' => (int)$row['score'],
                ];
            }
        }
        return $boards;
    }

    public function overview(int $pid, int $group): array
    {
        $row = $this->db->fetchAssociative(
            'SELECT COUNT(u.uid) AS users, COUNT(p.player_id) AS profiles,
                    COUNT(CASE WHEN u.lastlogin > 0 THEN 1 END) AS logins,
                    COUNT(CASE WHEN p.total_rounds > 0 THEN 1 END) AS players,
                    SUM(p.total_rounds) AS rounds, SUM(p.total_wins) AS wins,
                    SUM(p.total_losses) AS losses, SUM(p.total_pushes) AS pushes,
                    SUM(p.total_blackjacks) AS blackjacks, SUM(p.total_stake) AS stake,
                    SUM(p.total_net) AS net' . self::MEMBERS . self::SCOPE,
            $this->scope($pid, $group)
        );
        $totals = array_map('intval', $row);
        $hands = $totals['wins'] + $totals['losses'] + $totals['pushes'];
        return $totals + [
            'hands' => $hands,
            'winRate' => $hands ? round(100 * $totals['wins'] / $hands, 1) : 0,
        ];
    }

    public function users(int $pid, int $group, string $search = '', int $page = 1): array
    {
        $params = $this->scope($pid, $group);
        $from = self::MEMBERS . self::SCOPE;
        $search = trim($search);
        if ($search !== '') {
            $from .= " AND (LOWER(u.username) LIKE ? ESCAPE '!' OR LOWER(u.email) LIKE ? ESCAPE '!'
                        OR LOWER(p.nickname) LIKE ? ESCAPE '!')";
            $pattern = '%' . strtr(mb_strtolower($search), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            array_push($params, $pattern, $pattern, $pattern);
        }
        $paging = $this->pagination($from, $params, $page);
        $offset = ($paging['page'] - 1) * self::PAGE_SIZE;
        $now = time();
        $rows = $this->db->fetchAllAssociative(
            'SELECT u.uid, u.username, u.email, u.crdate, u.lastlogin,
                    CASE WHEN ' . self::ACTIVE . ' THEN 1 ELSE 0 END AS active,
                    p.nickname, p.best, p.total_rounds AS rounds, p.total_wins AS wins,
                    p.total_losses AS losses, p.total_pushes AS pushes, p.total_blackjacks AS blackjacks,
                    p.total_net AS net, p.last_played' . $from
            . ' ORDER BY u.crdate DESC, u.uid DESC LIMIT ' . self::PAGE_SIZE . " OFFSET $offset",
            [$now, $now, ...$params]
        );
        foreach ($rows as &$row) {
            $row['active'] = (bool)$row['active'];
            $row['lastPlayed'] = (int)$row['last_played'];
            unset($row['last_played']);
            foreach (['uid', 'crdate', 'lastlogin', 'best', 'rounds', 'wins', 'losses', 'pushes', 'blackjacks', 'net'] as $key) {
                $row[$key] = (int)$row[$key];
            }
        }
        return $paging + ['rows' => $rows];
    }

    public function recent(int $pid, int $group): array
    {
        return $this->history($this->scope($pid, $group), 10, 0);
    }

    public function rounds(int $pid, int $group, int $page = 1): array
    {
        $params = $this->scope($pid, $group);
        $paging = $this->pagination(self::HISTORY, $params, $page);
        $offset = ($paging['page'] - 1) * self::PAGE_SIZE;
        return $paging + ['rows' => $this->history($params, self::PAGE_SIZE, $offset)];
    }

    private function history(array $params, int $limit, int $offset): array
    {
        $rows = $this->db->fetchAllAssociative(
            'SELECT p.nickname, r.played_at, r.stake, r.net, r.bank, r.wins, r.losses, r.pushes, r.blackjacks'
            . self::HISTORY . " ORDER BY r.played_at DESC, r.player_id DESC, r.revision DESC LIMIT $limit OFFSET $offset",
            $params
        );
        foreach ($rows as &$row) {
            $row['playedAt'] = (int)$row['played_at'];
            unset($row['played_at']);
        }
        return $rows;
    }

    private function pagination(string $from, array $params, int $page): array
    {
        $total = (int)$this->db->fetchOne('SELECT COUNT(*)' . $from, $params);
        $pages = max(1, (int)ceil($total / self::PAGE_SIZE));
        $page = max(1, min($page, $pages));
        return [
            'total' => $total,
            'pages' => $pages,
            'page' => $page,
            'previous' => $page - 1,
            'next' => $page < $pages ? $page + 1 : 0,
        ];
    }
}
