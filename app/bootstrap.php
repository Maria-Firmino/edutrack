<?php
declare(strict_types=1);

const ROOT = __DIR__ . '/..';
$config = require ROOT . '/config/' . (is_file(ROOT . '/config/local.php') ? 'local.php' : 'example.php');
date_default_timezone_set('America/Sao_Paulo');
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
session_name('edutrack');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'), 'httponly' => true, 'samesite' => 'Lax']);
session_start();
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > $config['session_lifetime']) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['last_activity'] = time();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function db(): PDO {
    static $pdo;
    global $config;
    if (!$pdo) {
        $d = $config['db'];
        $pdo = new PDO("mysql:host={$d['host']};port={$d['port']};dbname={$d['name']};charset=utf8mb4", $d['user'], $d['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
    }
    return $pdo;
}
function query(string $sql, array $params = []): PDOStatement {
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}
function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function respond(mixed $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}
function fail(string $message, int $status = 422): never { respond(['error' => $message], $status); }
function user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $u = query('SELECT id, name, email, session_version FROM teachers WHERE id = ?', [$_SESSION['user_id']])->fetch();
    if (!$u || (int)$u['session_version'] !== (int)($_SESSION['version'] ?? -1)) {
        unset($_SESSION['user_id']);
        return null;
    }
    unset($u['session_version']);
    return $u;
}
function passwordValid(string $password): bool { return strlen($password) >= 10 && strlen($password) <= 72; }
function textField(array $data, string $key, int $max = 120): string {
    $value = trim((string)($data[$key] ?? ''));
    if ($value === '' || strlen($value) > $max) fail('Preencha ' . $key . ' corretamente (até ' . $max . ' caracteres).');
    return $value;
}
function emailField(array $data): string {
    $email = strtolower(trim((string)($data['email'] ?? '')));
    if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Informe um e-mail válido.');
    return $email;
}
function owned(string $table, int $id, int $teacher): array {
    if (!in_array($table, ['classes', 'students', 'assessments'], true)) throw new LogicException('Entidade inválida');
    $record = query("SELECT * FROM $table WHERE id = ? AND teacher_id = ?", [$id, $teacher])->fetch();
    if (!$record) fail('Registro não encontrado.', 404);
    return $record;
}
