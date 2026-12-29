<?php
declare(strict_types=1);

use D3werk\Blackjack\Service\Setup;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteSettings;
use TYPO3\CMS\Core\Site\Set\SetRegistry;

require __DIR__ . '/DatabaseFixture.php';
require_once __DIR__ . '/../Classes/Service/Setup.php';

$site = new class extends Site {
    public function __construct()
    {
        $this->sets = ['d3werk/blackjack'];
    }

    public function configure(array $settings): void
    {
        $this->settings = SiteSettings::createFromSettingsTree(['blackjack' => $settings]);
    }
};
$registry = new class extends SetRegistry {
    public function __construct() {}

    public function getSets(string ...$setNames): array
    {
        return array_map(fn ($name) => (object)['name' => $name], $setNames);
    }
};
$setup = new Setup($pool, $registry);
$db->executeStatement('CREATE TABLE pages (uid INTEGER PRIMARY KEY, title TEXT, doktype INTEGER, hidden INTEGER, deleted INTEGER)');
$db->executeStatement('CREATE TABLE fe_groups (uid INTEGER PRIMARY KEY, title TEXT, pid INTEGER, hidden INTEGER, deleted INTEGER)');
$db->executeStatement("INSERT INTO pages VALUES (42,'Konten',254,0,0), (43,'Login',1,0,0)");
$db->executeStatement("INSERT INTO fe_groups VALUES (7,'Spieler',42,0,0), (8,'Andere',15,0,0), (9,'Inaktiv',42,1,0)");
verify(count($setup->groupsInFolder(42)) === 1, 'Group suggestions scoped to folder and visibility');
foreach ([[0, 0], [42, 0], [43, 7], [42, 8], [42, 9]] as [$pid, $group]) {
    $site->configure(['storagePid' => $pid, 'groupUid' => $group, 'sender' => 'club@example.org']);
    $state = $setup->inspect($site);
    verify(!$state['ready'] && !$state['registration'], 'No accounts for invalid folder or group');
}
$members = ['storagePid' => 42, 'groupUid' => 7];
foreach (['', 'not-an-address'] as $sender) {
    $site->configure($members + ['sender' => $sender, 'loginPid' => 987]);
    $state = $setup->inspect($site);
    verify($state['ready'] && !$state['registration'] && !$state['loginPid'], 'Optional settings cannot block play');
}
$site->configure($members + ['sender' => 'club@example.org', 'loginPid' => 43]);
$state = $setup->inspect($site);
verify($state['registration'] && $state['loginPid'] === 43 && !in_array(false, array_column($state['checks'], 'ok'), true), 'Ready for registration');
$db->executeStatement('DROP TABLE tx_blackjack_round');
verify(!$setup->inspect($site)['ready'], 'Missing migration triggers guest mode');
echo "OK: setup, membership boundaries and optional registration\n";
