<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';
require ROOT . '/app/auth.php';
require ROOT . '/app/academic.php';

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $resource = trim((string)($_GET['resource'] ?? ''), '/');
    $id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    if (!in_array($method, ['GET','POST','PUT','DELETE'], true)) fail('Método não permitido.', 405);
    $data = [];
    if ($method !== 'GET') {
        if (!hash_equals($_SESSION['csrf'], (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) fail('Sessão de formulário inválida. Atualize a página.', 403);
        if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 100000) fail('Requisição muito grande.', 413);
        $data = json_decode(file_get_contents('php://input'), true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($data)) fail('Formato inválido.');
    }
    if ($resource === 'session' && $method === 'GET') respond(['user' => user(), 'csrf' => $_SESSION['csrf']]);
    if (in_array($resource, ['login','register','forgot','reset'], true)) {
        if ($method !== 'POST') fail('Método não permitido.', 405);
        authAction($resource, $data);
    }
    $teacher = user();
    if (!$teacher) fail('Entre na sua conta para continuar.', 401);
    if ($resource === 'logout' && $method === 'POST') {
        $_SESSION = [];
        setcookie(session_name(), '', ['expires' => time()-42000, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'httponly' => true, 'samesite' => 'Lax']);
        session_destroy();
        respond(['message' => 'Sessão encerrada.']);
    }
    if ($resource === 'profile') profileAction($method, $data, $teacher);
    academicAction($resource, $method, $id, $data, (int)$teacher['id']);
} catch (JsonException $error) {
    fail('JSON inválido.', 400);
} catch (PDOException $error) {
    if ($error->getCode() === '23000') fail('Dados duplicados ou relacionamento inválido. Verifique os campos.', 409);
    fail('Não foi possível acessar os dados. Verifique a configuração do ambiente.', 503);
} catch (Throwable $error) {
    fail('Não foi possível concluir a operação.', 500);
}
