<?php
// Shared application setup.
$localConfig = file_exists(__DIR__ . '/config.local.php')
    ? require __DIR__ . '/config.local.php'
    : [];
$localConfig = is_array($localConfig) ? $localConfig : [];
$dbConfig = $localConfig['database'] ?? [];
$dbHost = $dbConfig['host'] ?? getenv('DEGREEPATH_DB_HOST') ?: 'localhost';
$dbName = $dbConfig['name'] ?? getenv('DEGREEPATH_DB_NAME') ?: 'degreepath';
$dbUser = $dbConfig['user'] ?? getenv('DEGREEPATH_DB_USER') ?: 'root';
$dbPass = $dbConfig['password'] ?? getenv('DEGREEPATH_DB_PASSWORD') ?: '';
$adminSetupKey = $localConfig['admin_setup_key'] ?? getenv('DEGREEPATH_ADMIN_SETUP_KEY') ?: '';

session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

try {
    $pdo = new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    http_response_code(500);
    exit('Database connection failed. Check your local configuration and ensure MySQL is running.');
}

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function is_admin(): bool {
    return isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin';
}
function require_login(): void {
    if (empty($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
}
function require_admin(): void {
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Access denied. Administrator permission is required.');
    }
}
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}
function verify_csrf(): void {
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals($_SESSION['csrf_token'] ?? '', $submitted)) {
        http_response_code(403);
        exit('Invalid form token. Refresh the page and try again.');
    }
}
function flash(string $message = '', string $type = 'success') {
    if ($message !== '') {
        $_SESSION['flash'] = [$message, $type];
        return null;
    }
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}
function missing_prereqs(PDO $pdo, int $userId, int $courseId): array {
    $statement = $pdo->prepare("SELECT prerequisite.code
        FROM prerequisites relation
        JOIN courses prerequisite ON prerequisite.course_id = relation.prereq_id
        WHERE relation.course_id = :course_id
          AND relation.prereq_id NOT IN (
            SELECT course_id FROM student_courses
            WHERE user_id = :user_id AND status = 'Completed'
          )
        ORDER BY prerequisite.code");
    $statement->execute(['course_id' => $courseId, 'user_id' => $userId]);
    return array_column($statement->fetchAll(), 'code');
}
function valid_grade(string $grade): bool {
    return $grade === '' || preg_match('/^(A\+?|A-|B\+?|B-|C\+?|C-|D|F|P)$/i', $grade) === 1;
}
