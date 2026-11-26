<?php
declare(strict_types=1);

/**
 * Shared PDO connection. Always use prepared statements:
 *   $stmt = db()->prepare('SELECT * FROM events WHERE id = ?');
 *   $stmt->execute([$id]);
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $ex) {
            error_log('Database connection failed: ' . $ex->getMessage());
            http_response_code(500);
            header('Content-Type: text/plain; charset=UTF-8');
            echo APP_ENV === 'development'
                ? 'Database connection failed: ' . $ex->getMessage() . "\nCheck the DB_* values in config/config.php.\n"
                : "The site is temporarily unavailable. Please try again later.\n";
            exit;
        }

        // Match MySQL's NOW() to PHP's time zone. The offset comes from DateTime
        // in the fixed "+08:00" format, never from user input.
        $offset = (new DateTime())->format('P');
        $pdo->exec("SET time_zone = '" . $offset . "'");
    }

    return $pdo;
}
