<?php
class Database {
    private static ?self $instance = null;
    private PDO $pdo;

    private function __construct() {
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $name = $_ENV['DB_NAME'] ?? 'imbonimart';
        $user = $_ENV['DB_USER'] ?? 'root';
        $pass = $_ENV['DB_PASS'] ?? '';
        $dsn  = "mysql:host={$host};dbname={$name};charset=utf8mb4";
        $opts = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $this->pdo = new PDO($dsn, $user, $pass, $opts);
        } catch (PDOException $e) {
            // --- Localhost fallback: auto-retry with XAMPP defaults (root / no password) ---
            $bare_host = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
            $is_local  = in_array($bare_host, ['localhost', '127.0.0.1', '::1']);

            if ($is_local && ($user !== 'root' || $pass !== '')) {
                try {
                    $this->pdo = new PDO($dsn, 'root', '', $opts);
                    return; // Connected with XAMPP fallback — no error shown
                } catch (PDOException $e2) {
                    $e = $e2; // Report the second (root) failure instead
                }
            }
            // --- End fallback ---

            error_log('Database connection failed: ' . $e->getMessage());
            $debug = defined('APP_DEBUG') ? APP_DEBUG : (($_ENV['APP_DEBUG'] ?? 'false') !== 'false');
            if ($debug) {
                die('<div style="font-family:sans-serif;padding:20px;background:#fee2e2;border-left:4px solid #ef4444">'
                    . '<strong>Database Error:</strong> ' . htmlspecialchars($e->getMessage())
                    . '<br><small>Check your .env DB credentials or ensure MySQL is running.</small></div>');
            } else {
                die('<div style="font-family:sans-serif;padding:20px;background:#fee2e2;border-left:4px solid #ef4444">'
                    . '<strong>Database Connection Error</strong><br><small>Please contact support.</small></div>');
            }
        }
    }

    public static function getInstance(): self {
        if (!self::$instance) self::$instance = new self();
        return self::$instance;
    }

    public function getConnection(): PDO { return $this->pdo; }

    public function query(string $sql, array $p = []): PDOStatement {
        $s = $this->pdo->prepare($sql);
        $s->execute($p);
        return $s;
    }

    public function fetch(string $sql, array $p = []): ?array {
        return $this->query($sql, $p)->fetch() ?: null;
    }

    public function fetchAll(string $sql, array $p = []): array {
        return $this->query($sql, $p)->fetchAll();
    }

    public function insert(string $table, array $data): int {
        $cols = implode(',', array_keys($data));
        $ph   = implode(',', array_fill(0, count($data), '?'));
        $this->query("INSERT INTO `$table` ($cols) VALUES ($ph)", array_values($data));
        return (int)$this->pdo->lastInsertId();
    }

    public function update(string $table, array $data, string $where, array $wp = []): int {
        $set = implode(',', array_map(fn($k) => "`$k`=?", array_keys($data)));
        return $this->query("UPDATE `$table` SET $set WHERE $where", [...array_values($data), ...$wp])->rowCount();
    }

    public function delete(string $table, string $where, array $wp = []): int {
        return $this->query("DELETE FROM `$table` WHERE $where", $wp)->rowCount();
    }
}
