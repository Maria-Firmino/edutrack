<?php
declare(strict_types=1);

function throttle(string $action, string $email): void {
    // Limites por IP e por conta; alterar o e-mail não contorna o limite de IP.
    foreach ([$action . ':ip:' . ($_SERVER['REMOTE_ADDR'] ?? 'local'), $action . ':account:' . $email] as $key) {
        $bucket = hash('sha256', $key);
        query('INSERT IGNORE INTO auth_attempts(bucket,attempts,window_start) VALUES(?,0,?)', [$bucket,time()]);
        query('UPDATE auth_attempts SET attempts = IF(window_start < ?, 1, attempts + 1), window_start = IF(window_start < ?, ?, window_start) WHERE bucket = ?', [time()-900,time()-900,time(),$bucket]);
        if ((int)query('SELECT attempts FROM auth_attempts WHERE bucket = ?', [$bucket])->fetchColumn() > 15) fail('Muitas tentativas. Aguarde 15 minutos.', 429);
    }
}
function authenticate(array $teacher): never {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$teacher['id'];
    $_SESSION['version'] = (int)$teacher['session_version'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    respond(['user' => ['id' => $teacher['id'], 'name' => $teacher['name'], 'email' => $teacher['email']], 'csrf' => $_SESSION['csrf']]);
}
function authAction(string $action, array $data): never {
    global $config;
    if ($action === 'reset') {
        $password = (string)($data['password'] ?? '');
        if (!passwordValid($password) || $password !== ($data['confirmation'] ?? '')) fail('Use uma senha de 10 a 72 bytes e confirme a mesma senha.');
        $token = (string)($data['token'] ?? '');
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) fail('Link inválido ou expirado.');
        db()->beginTransaction();
        try {
            $reset = query('SELECT * FROM password_resets WHERE token_hash = ? AND expires_at > UTC_TIMESTAMP() FOR UPDATE', [hash('sha256',$token)])->fetch();
            if (!$reset) { db()->rollBack(); fail('Link inválido ou expirado.'); }
            query('UPDATE teachers SET password_hash = ?, session_version = session_version + 1 WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT),$reset['teacher_id']]);
            query('DELETE FROM password_resets WHERE teacher_id = ?', [$reset['teacher_id']]);
            db()->commit();
        } catch (Throwable $error) { if (db()->inTransaction()) db()->rollBack(); throw $error; }
        respond(['message' => 'Senha redefinida. Entre com a nova senha.']);
    }
    $email = emailField($data);
    throttle($action, $email);
    if ($action === 'forgot') {
        $teacher = query('SELECT id FROM teachers WHERE email = ?', [$email])->fetch();
        if ($teacher) {
            $token = bin2hex(random_bytes(32));
            db()->beginTransaction();
            try {
                query('DELETE FROM password_resets WHERE teacher_id = ?', [$teacher['id']]);
                query('INSERT INTO password_resets(teacher_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 MINUTE))', [$teacher['id'], hash('sha256',$token)]);
                // Nenhum token é retornado à API. Arquivos são acessíveis somente pelo operador local.
                if ($config['environment'] === 'development' && $config['mail_transport'] === 'local') {
                    $directory = ROOT . '/storage/mail';
                    if (!is_dir($directory)) mkdir($directory, 0700, true);
                    $path = $directory . '/' . bin2hex(random_bytes(16)) . '.txt';
                    $message = "SIMULAÇÃO LOCAL — não enviado por e-mail\nPara: $email\n" . rtrim($config['base_url'], '/') . '/reset.php?token=' . $token . "\nVálido por 30 minutos.\n";
                    if (file_put_contents($path, $message, LOCK_EX) === false) throw new RuntimeException('Falha na caixa local');
                    chmod($path, 0600);
                } else {
                    // Transporte real deve ser implementado antes de habilitar recuperação em produção.
                    throw new RuntimeException('Transporte de e-mail não configurado');
                }
                db()->commit();
            } catch (Throwable $error) { if (db()->inTransaction()) db()->rollBack(); }
        }
        respond(['message' => 'Se houver uma conta com esse e-mail, as instruções serão encaminhadas. No desenvolvimento, consulte a caixa local documentada.']);
    }
    $password = (string)($data['password'] ?? '');
    if ($action === 'register') {
        $name = textField($data, 'name');
        if (!passwordValid($password) || $password !== ($data['confirmation'] ?? '')) fail('Use uma senha de 10 a 72 bytes e confirme a mesma senha.');
        if (query('SELECT id FROM teachers WHERE email = ?', [$email])->fetch()) fail('E-mail indisponível para cadastro.', 409);
        query('INSERT INTO teachers(name,email,password_hash) VALUES(?,?,?)', [$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
        authenticate(['id' => (int)db()->lastInsertId(), 'name' => $name, 'email' => $email, 'session_version' => 1]);
    }
    $teacher = query('SELECT * FROM teachers WHERE email = ?', [$email])->fetch();
    $dummy = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    if (!password_verify($password, $teacher['password_hash'] ?? $dummy) || !$teacher) fail('E-mail ou senha incorretos.', 401);
    authenticate($teacher);
}
function profileAction(string $method, array $data, array $teacher): never {
    if ($method === 'GET') respond($teacher);
    if ($method !== 'PUT') fail('Método não permitido.',405);
    $name = textField($data,'name');
    $email = emailField($data);
    $current = query('SELECT password_hash FROM teachers WHERE id = ?', [$teacher['id']])->fetchColumn();
    if (!password_verify((string)($data['current_password'] ?? ''), $current)) fail('A senha atual está incorreta.');
    $password = (string)($data['password'] ?? '');
    if ($password !== '' && (!passwordValid($password) || $password !== ($data['confirmation'] ?? ''))) fail('Confira a nova senha (10 a 72 bytes) e a confirmação.');
    db()->beginTransaction();
    try {
        query('UPDATE teachers SET name = ?, email = ?, password_hash = ?, session_version = session_version + 1 WHERE id = ?', [$name,$email,$password === '' ? $current : password_hash($password,PASSWORD_DEFAULT),$teacher['id']]);
        query('DELETE FROM password_resets WHERE teacher_id = ?', [$teacher['id']]);
        db()->commit();
    } catch (Throwable $error) { db()->rollBack(); throw $error; }
    $_SESSION['version']++;
    session_regenerate_id(true);
    respond(['message' => 'Perfil atualizado.']);
}
