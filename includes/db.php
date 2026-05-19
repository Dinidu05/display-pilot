<?php
if (!defined('DB_HOST')) require_once dirname(__DIR__) . '/config.php';

class DB {
    private static $inst = null;
    private $pdo;

    private function __construct() {
        try {
            $this->pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER, DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
                ]
            );
        } catch (PDOException $e) {
            die('<div style="font-family:monospace;padding:30px;background:#1a1a2e;color:#ef4444;border:1px solid #ef4444;margin:40px auto;max-width:600px;border-radius:8px"><h3>Database Error</h3><p>' . htmlspecialchars($e->getMessage()) . '</p><p style="color:#8b949e;font-size:12px">Check config.php credentials</p></div>');
        }
    }

    public static function get(): self {
        if (!self::$inst) self::$inst = new self();
        return self::$inst;
    }

    public function run(string $sql, array $p = []): \PDOStatement {
        $s = $this->pdo->prepare($sql);
        $s->execute($p);
        return $s;
    }

    public function row(string $sql, array $p = []): ?array {
        $r = $this->run($sql, $p)->fetch();
        return $r ?: null;
    }

    public function rows(string $sql, array $p = []): array {
        return $this->run($sql, $p)->fetchAll();
    }

    public function insert(string $sql, array $p = []): string {
        $this->run($sql, $p);
        return $this->pdo->lastInsertId();
    }

    public function val(string $sql, array $p = [], string $col = 'c'): int {
        $r = $this->row($sql, $p);
        return (int)($r[$col] ?? 0);
    }

    public function exec(string $sql): void {
        try { $this->pdo->exec($sql); } catch (\Exception $e) { /* silent */ }
    }
}

function db(): DB { return DB::get(); }
