<?php

/**
 * Fix MySQL 1932 / 1813 on `migrations` (broken or orphan InnoDB tablespace).
 *
 *   php scripts/repair-mysql-migrations.php
 *       Drops `migrations` and recreates an empty one.
 *
 *   php scripts/repair-mysql-migrations.php --reset-database
 *       Tries DROP DATABASE + CREATE. On Windows (errno 41 / HY000 1010), drops all tables instead.
 *
 *   php scripts/repair-mysql-migrations.php --fresh-database=saas_platform2
 *       Creates a new empty database with a valid `migrations` table (update .env DB_DATABASE).
 *
 * If Laravel still uses the old database after editing .env:
 *   php artisan config:clear
 *
 *   php scripts/repair-mysql-migrations.php --show-datadir
 *       Prints where MySQL stores files (to remove orphan migrations.ibd after STOPPING MySQL).
 */

declare(strict_types=1);

$resetDatabase = in_array('--reset-database', $argv, true);
$showDatadir = in_array('--show-datadir', $argv, true);
$freshDatabase = null;
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--fresh-database=')) {
        $freshDatabase = substr($arg, strlen('--fresh-database='));
        $freshDatabase = trim($freshDatabase, " \t\n\r\0\x0B`'\"");
        break;
    }
}

require dirname(__DIR__).'/vendor/autoload.php';

$app = require_once dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$config = config('database.connections.'.config('database.default'));

if (($config['driver'] ?? '') !== 'mysql') {
    fwrite(STDERR, 'Default DB connection is not mysql (got: '.($config['driver'] ?? 'none').").\n");
    exit(1);
}

$host = $config['host'] ?? '127.0.0.1';
$port = (int) ($config['port'] ?? 3306);
$user = $config['username'] ?? 'root';
$pass = $config['password'] ?? '';
$database = $config['database'] ?? '';

if ($database === '') {
    fwrite(STDERR, "DB_DATABASE is empty.\n");
    exit(1);
}

$dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, $port);

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (PDOException $e) {
    fwrite(STDERR, 'Connection failed: '.$e->getMessage()."\n");
    exit(1);
}

$ident = static fn (string $name): string => '`'.str_replace('`', '``', $name).'`';

$printDatadirHints = static function (PDO $pdo, string $schemaName): void {
    try {
        $row = $pdo->query("SHOW VARIABLES LIKE 'datadir'")->fetch(PDO::FETCH_ASSOC);
        $datadir = $row['Value'] ?? '';
        if ($datadir === '') {
            echo "Could not read MySQL datadir.\n";

            return;
        }
        $datadir = rtrim(str_replace('\\', '/', $datadir), '/').'/';
        $schemaDir = $datadir.$schemaName.'/';
        echo "\nMySQL datadir: {$datadir}\n";
        echo "Schema folder: {$schemaDir}\n";
        echo "Orphan file to remove (MySQL must be STOPPED): {$schemaDir}migrations.ibd\n";
        echo "If 1813 persists, also remove if present: {$schemaDir}migrations.cfg (then start MySQL).\n\n";
        echo "After cleanup: CREATE DATABASE if needed, then php artisan migrate\n";
        echo "Or avoid manual cleanup: use a new DB name with --fresh-database=...\n";
    } catch (Throwable) {
        echo "Could not read datadir variable.\n";
    }
};

$createMigrationsSql = 'CREATE TABLE '.$ident('migrations').' (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

$dropAllTablesInDatabase = static function (PDO $pdo, string $dbName) use ($ident): void {
    $pdo->exec('USE '.$ident($dbName));
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    $stmt = $pdo->query('SHOW FULL TABLES');
    $drops = [];
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        $tableName = $row[0];
        $type = $row[1] ?? 'BASE TABLE';
        $drops[] = [$tableName, $type];
    }
    foreach ($drops as [$tableName, $type]) {
        $t = $ident($tableName);
        if ($type === 'VIEW') {
            $pdo->exec('DROP VIEW IF EXISTS '.$t);
        } else {
            $pdo->exec('DROP TABLE IF EXISTS '.$t);
        }
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
};

if ($showDatadir) {
    $pdo->exec('USE '.$ident($database));
    echo "Current .env / config database: `{$database}`\n";
    $printDatadirHints($pdo, $database);
    if ($database !== 'saas_platform') {
        echo "\n(You also had errors for `saas_platform` — same paths with that folder name.)\n";
        $printDatadirHints($pdo, 'saas_platform');
    }
    exit(0);
}

if ($freshDatabase !== null && $freshDatabase !== '') {
    if (! preg_match('/^[a-zA-Z0-9_]+$/', $freshDatabase)) {
        fwrite(STDERR, "Invalid database name (letters, numbers, underscore only).\n");
        exit(1);
    }
    echo "Creating fresh database `{$freshDatabase}`...\n";
    $pdo->exec('CREATE DATABASE IF NOT EXISTS '.$ident($freshDatabase).' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE '.$ident($freshDatabase));
    $pdo->exec($createMigrationsSql);
    echo "Done. Set in .env:\n  DB_DATABASE={$freshDatabase}\n\nThen: php artisan migrate\n";
    exit(0);
}

if ($resetDatabase) {
    echo "Resetting database `{$database}`...\n";
    try {
        $pdo->exec('DROP DATABASE IF EXISTS '.$ident($database));
        $pdo->exec('CREATE DATABASE '.$ident($database).' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        echo "Database dropped and recreated.\n";
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        if (str_contains($msg, '1010') || str_contains($msg, "can't rmdir") || str_contains($msg, 'Directory not empty')) {
            echo "DROP DATABASE failed (common on Windows). Dropping all tables in `{$database}` instead...\n";
            try {
                $dropAllTablesInDatabase($pdo, $database);
                echo "All tables dropped.\n";
            } catch (PDOException $e2) {
                fwrite(STDERR, "Could not empty database: {$e2->getMessage()}\n");
                fwrite(STDERR, "Create a new database instead:\n  php scripts/repair-mysql-migrations.php --fresh-database=saas_platform2\n");
                exit(1);
            }
        } else {
            fwrite(STDERR, "DROP DATABASE failed: {$msg}\n");
            exit(1);
        }
    }
    $pdo->exec('USE '.$ident($database));
    try {
        $pdo->exec($createMigrationsSql);
        echo "Created empty `migrations` table.\n";
    } catch (PDOException $e) {
        fwrite(STDERR, "CREATE migrations failed: {$e->getMessage()}\n");
        fwrite(STDERR, "Orphan InnoDB file may remain under MySQL data directory for this schema.\n");
        $printDatadirHints($pdo, $database);
        fwrite(STDERR, "Options:\n");
        fwrite(STDERR, "  1) Stop MySQL, delete orphan file(s) above, start MySQL, run this script again with --reset-database.\n");
        fwrite(STDERR, "  2) Use a new database name:\n     php scripts/repair-mysql-migrations.php --fresh-database=saas_platform2\n");
        fwrite(STDERR, "  3) If .env already points to the new DB but errors still name `saas_platform`:\n     php artisan config:clear\n");
        exit(1);
    }
} else {
    echo "Repairing `migrations` in `{$database}`...\n";
    $pdo->exec('USE '.$ident($database));

    try {
        $pdo->exec('DROP TABLE IF EXISTS '.$ident('migrations'));
        echo "Dropped `migrations` (if it existed).\n";
    } catch (PDOException $e) {
        fwrite(STDERR, "DROP TABLE failed: {$e->getMessage()}\n");
        fwrite(STDERR, "Try: php scripts/repair-mysql-migrations.php --reset-database\n");
        exit(1);
    }

    try {
        $pdo->exec($createMigrationsSql);
        echo "Created a fresh empty `migrations` table.\n";
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        fwrite(STDERR, "CREATE TABLE failed: {$msg}\n");
        if (str_contains($msg, '1813') || str_contains($msg, 'Tablespace')) {
            fwrite(STDERR, "InnoDB orphan tablespace. Try:\n  php scripts/repair-mysql-migrations.php --reset-database\n");
            fwrite(STDERR, "Or a new DB name:\n  php scripts/repair-mysql-migrations.php --fresh-database=saas_platform2\n");
            $printDatadirHints($pdo, $database);
        }
        fwrite(STDERR, "If Laravel shows the wrong database name, run: php artisan config:clear\n");
        exit(1);
    }
}

echo "\nNext: php artisan migrate\n";
