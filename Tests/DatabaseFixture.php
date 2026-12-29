<?php
declare(strict_types=1);

use Doctrine\DBAL\Driver\PDO\SQLite\Driver;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Schema\Parser\Lexer;
use TYPO3\CMS\Core\Database\Schema\Parser\Parser;

// Run from the TYPO3 Composer project root with pdo_sqlite. No production data is loaded.
if (PHP_SAPI !== 'cli') {
    exit;
}
require 'vendor/autoload.php';

function verify(bool $condition, string $test): void
{
    if (!$condition) {
        throw new RuntimeException($test);
    }
}

$db = new class(['memory' => true], new Driver()) extends Connection {
    // No TYPO3 cache/container is bootstrapped for schema type inference in this test.
    protected function ensureDatabaseValueTypes(string $tableName, array &$data, array &$types): void {}
};
$pool = new class($db) extends ConnectionPool {
    public function __construct(private readonly Connection $db) {}

    public function getConnectionForTable(string $tableName): Connection
    {
        return $this->db;
    }
};
$parser = new Parser(new Lexer());
foreach (preg_split('/(?<=;)\s*/', file_get_contents(__DIR__ . '/../ext_tables.sql'), -1, PREG_SPLIT_NO_EMPTY) as $sql) {
    foreach ($parser->parse($sql) as $table) {
        $db->createSchemaManager()->createTable($table);
    }
}
$db->executeStatement('CREATE TABLE fe_users (
    uid INTEGER PRIMARY KEY, pid INTEGER DEFAULT 42, usergroup TEXT DEFAULT "7",
    username TEXT, email TEXT, crdate INTEGER DEFAULT 0, lastlogin INTEGER DEFAULT 0,
    deleted INTEGER DEFAULT 0, disable INTEGER DEFAULT 0, starttime INTEGER DEFAULT 0, endtime INTEGER DEFAULT 0
)');
