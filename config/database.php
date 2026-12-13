<?php
/**
 * Krishna Shopping - Database Configuration (PDO)
 */

class Database {
    private static $host = 'localhost';
    private static $db_name = 'krishna_shopping';
    private static $username = 'root';
    private static $password = '';
    private static $conn = null;

    public static function getConnection() {
        if (self::$conn === null) {
            try {
                $dsn = "mysql:host=" . self::$host . ";dbname=" . self::$db_name . ";charset=utf8mb4";
                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
                ];
                self::$conn = new PDO($dsn, self::$username, self::$password, $options);
            } catch (PDOException $e) {
                die("<div style='font-family:sans-serif;padding:30px;background:#fee2e2;color:#991b1b;border-radius:8px;max-width:600px;margin:50px auto;'>
                    <h2 style='margin-top:0;'>Database Connection Error</h2>
                    <p>Unable to connect to MySQL database <strong>" . htmlspecialchars(self::$db_name) . "</strong>.</p>
                    <p><small>Error details: " . htmlspecialchars($e->getMessage()) . "</small></p>
                    <p>Please make sure MySQL is running in your XAMPP Control Panel.</p>
                </div>");
            }
        }
        return self::$conn;
    }
}
