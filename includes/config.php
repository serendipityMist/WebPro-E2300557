<?php
// ============================================================
// EduSkill Marketplace System — Database Configuration
// ============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ems_db');
define('DB_PORT', 3306);
define('APP_NAME', 'EduSkill Marketplace System');
define('APP_URL',  'http://localhost/ems');
define('APP_VERSION', '1.0.0');

// Session config
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_start();
}

// ── Database Class ───────────────────────────────────────────
class DB {
    private static ?PDO $conn = null;

    public static function connect(): PDO {
        if (self::$conn === null) {
            try {
                $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";port=" . DB_PORT . ";charset=utf8mb4";
                self::$conn = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                die(json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]));
            }
        }
        return self::$conn;
    }

    public static function query(string $sql, array $params = []): array {
        $stmt = self::connect()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function row(string $sql, array $params = []): ?array {
        $stmt = self::connect()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function execute(string $sql, array $params = []): int {
        $stmt = self::connect()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public static function insert(string $sql, array $params = []): string {
        $stmt = self::connect()->prepare($sql);
        $stmt->execute($params);
        return self::connect()->lastInsertId();
    }
}

// ── Auth Helper ──────────────────────────────────────────────
class Auth {
    public static function isLoggedIn(): bool {
        return isset($_SESSION['user_id']);
    }

    public static function user(): ?array {
        if (!self::isLoggedIn()) return null;
        return [
            'id'   => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'] ?? '',
            'role' => $_SESSION['user_role'] ?? '',
            'email'=> $_SESSION['user_email'] ?? '',
        ];
    }

    public static function role(): string {
        return $_SESSION['user_role'] ?? '';
    }

    public static function requireLogin(string $redirect = '/ems/auth/login.php'): void {
        if (!self::isLoggedIn()) {
            header("Location: " . APP_URL . "/auth/login.php");
            exit;
        }
    }

    public static function requireRole(string $role): void {
        self::requireLogin();
        if (self::role() !== $role) {
            header("Location: " . APP_URL . "/auth/login.php?error=unauthorized");
            exit;
        }
    }

    public static function login(array $user): void {
        $_SESSION['user_id']    = $user['id'];
        $_SESSION['user_name']  = $user['name'];
        $_SESSION['user_role']  = $user['role'];
        $_SESSION['user_email'] = $user['email'];
    }

    public static function logout(): void {
        session_destroy();
        header("Location: " . APP_URL . "/auth/login.php");
        exit;
    }
}

// ── Sanitize & Utility ───────────────────────────────────────
function clean(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

/**
 * Safe HTML text output. Decodes one level of HTML entities first so values
 * stored as e.g. "IT &amp; Technology" render as "IT & Technology" instead of showing "&amp;".
 */
function esc_text(?string $val): string {
    if ($val === null || $val === '') {
        return '';
    }
    $decoded = html_entity_decode((string) $val, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return htmlspecialchars($decoded, ENT_QUOTES, 'UTF-8');
}

function jsonResponse(bool $success, string $message, array $data = []): void {
    header('Content-Type: application/json');
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit;
}

function generateToken(int $length = 32): string {
    return bin2hex(random_bytes($length));
}

function formatCurrency(float $amount): string {
    return 'RM ' . number_format($amount, 2);
}

function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'Just now';
    if ($diff < 3600)   return floor($diff/60) . 'm ago';
    if ($diff < 86400)  return floor($diff/3600) . 'h ago';
    if ($diff < 604800) return floor($diff/86400) . 'd ago';
    return date('d M Y', strtotime($datetime));
}

function uploadFile(array $file, string $dir, array $allowed = ['jpg','jpeg','png','pdf']): ?string {
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) return null;
    if ($file['size'] > 5 * 1024 * 1024) return null;
    $name = uniqid() . '_' . time() . '.' . $ext;
    $path = __DIR__ . '/../uploads/' . $dir . '/' . $name;
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0755, true);
    if (move_uploaded_file($file['tmp_name'], $path)) return $name;
    return null;
}

function generateReceiptNo(): string {
    return 'EMS-' . strtoupper(substr(uniqid(), -6)) . '-' . date('Y');
}
