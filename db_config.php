<?php
declare(strict_types=1);

/**
 * AI-SAMS Unified PDO Database Bootstrap & Configuration
 *
 * Supports:
 *  - SQLite (default zero-setup demo & CI mode — auto-initializes schema + synthetic seed data)
 *  - MySQL / MariaDB (XAMPP / production mode via .env or environment variables)
 */

if (!function_exists('sams_load_dotenv')) {
    function sams_load_dotenv(string $envPath): void
    {
        if (!is_file($envPath) || !is_readable($envPath)) {
            return;
        }
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            $val = trim(substr($trimmed, $pos + 1));
            $val = trim($val, "\"'");
            if ($key !== '' && getenv($key) === false) {
                putenv("{$key}={$val}");
                $_ENV[$key] = $val;
            }
        }
    }
}

if (!function_exists('sams_env')) {
    function sams_env(string $key, string $default = ''): string
    {
        $val = getenv($key);
        if ($val === false || $val === '') {
            return $default;
        }
        return (string) $val;
    }
}

if (!function_exists('sams_hash_password')) {
    function sams_hash_password(string $plain): string
    {
        return password_hash($plain, PASSWORD_BCRYPT);
    }
}

if (!function_exists('sams_verify_password')) {
    function sams_verify_password(string $plain, string $stored): bool
    {
        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$') || str_starts_with($stored, '$argon2')) {
            return password_verify($plain, $stored);
        }
        // Fallback only for legacy plaintext / MD5 rows during migration
        if (strlen($stored) === 32 && ctype_xdigit($stored)) {
            return hash_equals(strtolower($stored), md5($plain));
        }
        return hash_equals($stored, $plain);
    }
}

if (!function_exists('sams_now')) {
    function sams_now(): string
    {
        return date('Y-m-d H:i:s');
    }
}

if (!function_exists('sams_connect')) {
    function sams_connect(): PDO
    {
        $rootDir = __DIR__;
        sams_load_dotenv($rootDir . DIRECTORY_SEPARATOR . '.env');

        $driver = strtolower(sams_env('DB_DRIVER', 'sqlite'));
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_CASE => PDO::CASE_UPPER,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        if ($driver === 'mysql') {
            $host = sams_env('DB_HOST', '127.0.0.1');
            $port = sams_env('DB_PORT', '3306');
            $dbName = sams_env('DB_NAME', 'sams_db');
            $user = sams_env('DB_USER', 'root');
            $pass = sams_env('DB_PASS', '');
            $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";
            return new PDO($dsn, $user, $pass, $options);
        }

        // Default: SQLite zero-setup demo mode
        $relativePath = sams_env('SQLITE_PATH', 'storage/sams_demo.sqlite');
        $isAbsolute = preg_match('/^(?:[A-Za-z]:[\\\\\\/]|\\/)/', $relativePath) === 1;
        $dbPath = $isAbsolute ? $relativePath : ($rootDir . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath));

        $dir = dirname($dbPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $pdo = new PDO('sqlite:' . $dbPath, null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON;');

        // Auto-initialize schema and synthetic seed data on fresh SQLite DB
        $check = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='STAFFS'");
        if (!$check || !$check->fetch()) {
            $schemaSql = file_get_contents($rootDir . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'schema_sqlite.sql');
            if ($schemaSql === false) {
                throw new RuntimeException('Unable to read database/schema_sqlite.sql');
            }
            $pdo->exec($schemaSql);
        }

        return $pdo;
    }
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    try {
        $pdo = sams_connect();
        $conn = $pdo; // Keep legacy $conn variable alias for drop-in compatibility
    } catch (Throwable $e) {
        http_response_code(500);
        die('Database connection failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
    }
}
