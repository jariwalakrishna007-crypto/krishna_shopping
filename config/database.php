<?php
/**
 * Krishna Shopping - Database Configuration (PDO)
 * Supports Railway MySQL environment variables and local XAMPP defaults,
 * and auto-initializes schema/seed data from database.sql if tables are missing.
 */

class Database {
    private static $conn = null;
    private static $schemaChecked = false;

    private static function env($key, $default = null) {
        $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        return ($val !== false && $val !== null && $val !== '') ? $val : $default;
    }

    private static function getConfig() {
        $url = self::env('MYSQL_URL') ?? self::env('MYSQL_PUBLIC_URL') ?? self::env('DATABASE_URL');
        if ($url) {
            $parts = parse_url($url);
            if ($parts !== false && !empty($parts['host'])) {
                return [
                    'host' => $parts['host'],
                    'port' => (string)($parts['port'] ?? 3306),
                    'db'   => ltrim($parts['path'] ?? 'railway', '/'),
                    'user' => urldecode($parts['user'] ?? 'root'),
                    'pass' => urldecode($parts['pass'] ?? ''),
                ];
            }
        }

        return [
            'host' => self::env('MYSQLHOST', self::env('DB_HOST', 'localhost')),
            'port' => self::env('MYSQLPORT', self::env('DB_PORT', '3306')),
            'db'   => self::env('MYSQLDATABASE', self::env('MYSQL_DATABASE', self::env('DB_NAME', 'krishna_shopping'))),
            'user' => self::env('MYSQLUSER', self::env('DB_USER', 'root')),
            'pass' => self::env('MYSQLPASSWORD', self::env('MYSQL_ROOT_PASSWORD', self::env('DB_PASS', ''))),
        ];
    }

    public static function getConnection() {
        if (self::$conn === null) {
            $cfg = self::getConfig();
            $isLocal = in_array($cfg['host'], ['localhost', '127.0.0.1'], true);

            if (!extension_loaded('pdo_mysql')) {
                self::renderError($cfg['db'], 'PHP extension pdo_mysql is not enabled.', $isLocal);
            }

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            if (defined('Pdo\\Mysql::ATTR_INIT_COMMAND')) {
                $options[constant('Pdo\\Mysql::ATTR_INIT_COMMAND')] = "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci";
            } elseif (defined('PDO::MYSQL_ATTR_INIT_COMMAND')) {
                $options[PDO::MYSQL_ATTR_INIT_COMMAND] = "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci";
            }

            try {
                $dsn = "mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['db']};charset=utf8mb4";
                self::$conn = new PDO($dsn, $cfg['user'], $cfg['pass'], $options);
            } catch (PDOException $e) {
                if ($isLocal && (int)$e->getCode() === 1049) {
                    try {
                        $serverDsn = "mysql:host={$cfg['host']};port={$cfg['port']};charset=utf8mb4";
                        $tmpConn = new PDO($serverDsn, $cfg['user'], $cfg['pass'], $options);
                        $dbSafe = str_replace('`', '``', $cfg['db']);
                        $tmpConn->exec("CREATE DATABASE IF NOT EXISTS `{$dbSafe}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                        $dsn = "mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['db']};charset=utf8mb4";
                        self::$conn = new PDO($dsn, $cfg['user'], $cfg['pass'], $options);
                    } catch (PDOException $inner) {
                        self::renderError($cfg['db'], $inner->getMessage(), $isLocal);
                    }
                } else {
                    self::renderError($cfg['db'], $e->getMessage(), $isLocal);
                }
            }
        }

        if (!self::$schemaChecked) {
            self::$schemaChecked = true;
            self::ensureSchemaInitialized(self::$conn);
        }

        return self::$conn;
    }

    private static function ensureSchemaInitialized(PDO $pdo) {
        $stmt = $pdo->query("SHOW TABLES LIKE 'admins'");
        if ($stmt->fetchColumn() !== false) {
            return;
        }

        $sqlFile = dirname(__DIR__) . '/database.sql';
        if (!is_file($sqlFile)) {
            return;
        }

        $lockAcquired = false;
        try {
            $lockStmt = $pdo->query("SELECT GET_LOCK('krishna_shopping_init', 30)");
            $lockAcquired = ((int)$lockStmt->fetchColumn() === 1);

            $stmt = $pdo->query("SHOW TABLES LIKE 'admins'");
            if ($stmt->fetchColumn() !== false) {
                return;
            }

            $sql = file_get_contents($sqlFile);
            if ($sql === false) {
                return;
            }

            foreach (self::splitSqlStatements($sql) as $statement) {
                $pdo->exec($statement);
            }
        } finally {
            if ($lockAcquired) {
                $pdo->query("SELECT RELEASE_LOCK('krishna_shopping_init')");
            }
        }
    }

    /**
     * Splits a SQL script into individual statements outside quotes and comments.
     */
    private static function splitSqlStatements($sql) {
        $statements = [];
        $buffer = '';
        $len = strlen($sql);
        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

            if (!$inSingle && !$inDouble && !$inBacktick) {
                if ($ch === '-' && $next === '-' && ($i + 2 >= $len || ctype_space($sql[$i + 2]))) {
                    while ($i < $len && $sql[$i] !== "\n") {
                        $i++;
                    }
                    continue;
                }
                if ($ch === '#') {
                    while ($i < $len && $sql[$i] !== "\n") {
                        $i++;
                    }
                    continue;
                }
                if ($ch === '/' && $next === '*') {
                    $i += 2;
                    while ($i + 1 < $len && !($sql[$i] === '*' && $sql[$i + 1] === '/')) {
                        $i++;
                    }
                    $i++;
                    continue;
                }
            }

            if ($ch === "'" && !$inDouble && !$inBacktick) {
                if ($inSingle && $next === "'") {
                    $buffer .= "''";
                    $i++;
                    continue;
                }
                $inSingle = !$inSingle;
            } elseif ($ch === '"' && !$inSingle && !$inBacktick) {
                $inDouble = !$inDouble;
            } elseif ($ch === '`' && !$inSingle && !$inDouble) {
                $inBacktick = !$inBacktick;
            } elseif ($ch === '\\' && ($inSingle || $inDouble) && $i + 1 < $len) {
                $buffer .= $ch . $next;
                $i++;
                continue;
            }

            if ($ch === ';' && !$inSingle && !$inDouble && !$inBacktick) {
                $trimmed = trim($buffer);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buffer = '';
            } else {
                $buffer .= $ch;
            }
        }

        $trimmed = trim($buffer);
        if ($trimmed !== '') {
            $statements[] = $trimmed;
        }

        return $statements;
    }

    private static function renderError($dbName, $message, $isLocal) {
        $hint = $isLocal
            ? '<p>Please make sure MySQL is running in your XAMPP Control Panel.</p>'
            : '<p>Please verify your MySQL service and environment variables (<code>MYSQLHOST</code>, <code>MYSQLPORT</code>, <code>MYSQLDATABASE</code>, <code>MYSQLUSER</code>, <code>MYSQLPASSWORD</code>).</p>';

        die("<div style='font-family:sans-serif;padding:30px;background:#fee2e2;color:#991b1b;border-radius:8px;max-width:600px;margin:50px auto;'>
            <h2 style='margin-top:0;'>Database Connection Error</h2>
            <p>Unable to connect to MySQL database <strong>" . htmlspecialchars((string)$dbName) . "</strong>.</p>
            <p><small>Error details: " . htmlspecialchars((string)$message) . "</small></p>
            {$hint}
        </div>");
    }
}
