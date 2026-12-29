<?php
declare(strict_types=1);

use D3werk\Blackjack\Service\Players;
use D3werk\Blackjack\Service\Statistics;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

require __DIR__ . '/DatabaseFixture.php';
require_once __DIR__ . '/../Classes/Domain/Game.php';
require_once __DIR__ . '/../Classes/Service/Players.php';
require_once __DIR__ . '/../Classes/Service/Statistics.php';

$players = new Players($pool);
$stats = new Statistics($pool);
verify($stats->overview(42, 7)['hands'] === 0, 'Empty report');

$users = [
    1 => ['usergroup' => '1,7,9', 'username' => 'A_B', 'email' => 'a@example.org', 'lastlogin' => 17],
    2 => ['username' => 'Newcomer', 'crdate' => 23],
    3 => ['usergroup' => '7,9', 'disable' => 1],
    4 => ['usergroup' => '8,7', 'endtime' => time() - 10],
    5 => ['starttime' => time() + 3600],
    6 => ['deleted' => 1],
    7 => ['usergroup' => '17'],
    8 => ['pid' => 99],
];
foreach ($users as $uid => $fields) {
    $db->insert('fe_users', ['uid' => $uid] + $fields);
    if ($uid !== 2) {
        $players->create($uid, 'player' . $uid);
        $db->update('tx_blackjack_player', ['best' => 1100 + $uid], ['player_id' => $uid]);
    }
}
verify($players->isMember(1, 42, 7) && !$players->isMember(7, 42, 7), 'Membership boundaries');
$overview = $stats->overview(42, 7);
verify($overview['logins'] === 1, 'Accounts with a login');
verify($overview['users'] === 5 && $overview['profiles'] === 4 && $overview['players'] === 0, 'Scope and registrations');
$accounts = $stats->users(42, 7)['rows'];
verify($accounts[0]['uid'] === 2 && $accounts[0]['rounds'] === 0, 'Newest account without profile');
verify(count(array_filter($accounts, fn ($row) => $row['active'])) === 2, 'Inactive accounts');
verify($stats->users(42, 7, 'A@EXA')['rows'][0]['lastlogin'] === 17, 'Email lookup and last login');
verify($stats->users(42, 7, 'PLAYER1')['total'] === 1, 'Alias lookup');
verify($stats->users(42, 7, '_')['total'] === 1 && $stats->users(42, 7, '%')['total'] === 0, 'Literal search');
$boards = $stats->rankings(42, 7);
verify($boards['best'] === [['rank' => 1, 'nickname' => 'player1', 'score' => 1101]], 'Private fields and inactive users excluded');
verify(!$boards['wins'] && !$boards['blackjacks'], 'No fabricated historical scores');

// Start from a saved 1.0 game with counters, but no round history.
$deal = function (array $cards, int $revision) use ($db, $players): void {
    $state = json_decode($players->find(1)['game_state'], true);
    if ($revision === 0) {
        $state['win'] = 7;
        $state['blackjacks'] = 2;
    }
    $state['shoe'] = array_merge(array_fill(0, 100, 2), array_reverse($cards));
    $db->update('tx_blackjack_player', ['game_state' => json_encode($state)], ['player_id' => 1]);
    $players->move(1, (string)$revision, 'deal', '10');
};
$deal([0, 8, 12, 7], 0);
try {
    $players->move(1, '0', 'deal', '10');
    throw new RuntimeException('Stale revision accepted');
} catch (DomainException) {
}
$players->move(1, '1', 'next', '');
$deal([0, 9, 0, 8, 9, 9], 2);
verify($stats->rounds(42, 7)['total'] === 1, 'Unfinished and stale rounds excluded');
$players->move(1, '3', 'split', '');
$players->move(1, '4', 'reset', '');
$deal([9, 0, 7, 10], 5);
$players->move(1, '6', 'insure', '');
$players->move(1, '7', 'next', '');
$deal([9, 8, 7, 8], 8);
$players->move(1, '9', 'stand', '');
$overview = $stats->overview(42, 7);
verify($overview['players'] === 1 && $overview['rounds'] === 4 && $overview['hands'] === 5, 'Split counts, reset and series');
verify($overview['wins'] === 3 && $overview['losses'] === 1 && $overview['pushes'] === 1, 'Hand outcomes');
verify($overview['winRate'] == 60 && $overview['blackjacks'] === 1, 'Win rate and natural blackjack');
verify($overview['stake'] === 55 && $overview['net'] === 35, 'Stake and net include insurance');
verify($stats->users(42, 7, 'player1')['rows'][0]['lastPlayed'] > 0, 'Last completed round');
verify($stats->recent(42, 7)[0]['pushes'] == 1, 'Stable history order');
$boards = $stats->rankings(42, 7);
verify($boards['wins'][0]['score'] === 3 && $boards['blackjacks'][0]['score'] === 1, 'Wins and naturals ranked');
verify($boards['best'][0]['score'] === 1101, 'Old high score preserved');

// A failed history write must also roll back high score, counters and the game state.
$players->move(1, '10', 'next', '');
$db->update('tx_blackjack_player', ['best' => 1000], ['player_id' => 1]);
$db->executeStatement('UPDATE tx_blackjack_round SET revision=12 WHERE player_id=1 AND revision=10');
try {
    $deal([0, 8, 12, 7], 11);
    throw new RuntimeException('Duplicate history entry accepted');
} catch (UniqueConstraintViolationException) {
}
$player = $players->find(1);
verify((int)$player['revision'] === 11 && (int)$player['total_rounds'] === 4 && (int)$player['best'] === 1000, 'Atomic rollback');
$db->executeStatement('UPDATE tx_blackjack_round SET revision=10 WHERE player_id=1 AND revision=12');
for ($uid = 9; $uid <= 31; $uid++) {
    $db->insert('fe_users', ['uid' => $uid]);
    $players->create($uid, 'guest' . $uid);
    $db->update('tx_blackjack_player', ['game_state' => $player['game_state']], ['player_id' => $uid]);
    $players->move($uid, '0', 'deal', '10');
}
verify(count($stats->rankings(42, 7)['best']) === 10, 'Public top ten limit');
verify(count($stats->recent(42, 7)) === 10, 'Dashboard history limit');
verify($stats->users(42, 7, '', -1)['next'] === 2 && count($stats->users(42, 7, '', 2)['rows']) === 3, 'User pagination');
$page = $stats->rounds(42, 7, 999);
verify($page['previous'] === 1 && !$page['next'] && count($page['rows']) === 2, 'Round pagination and clamping');
$deal([9, 8, 6, 9], 11);
$players->move(1, '12', 'stand', '');
verify($stats->users(42, 7, 'A_B')['rows'][0]['net'] === 25, 'Losses reduce the lifetime balance');
$db->update('fe_users', ['deleted' => 1], ['uid' => 1]);
verify($stats->rounds(42, 7)['total'] === 23 && $stats->overview(42, 7)['rounds'] === 23, 'Removed members excluded from reports');
echo "OK: schema, scope, accounts, rankings, settlements, rollback and pagination\n";
