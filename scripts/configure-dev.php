<?php
// Inicializa SOMENTE um MySQL temporário novo, sem senha, restrito a loopback.
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--temporary') exit("Uso exclusivo do ambiente temporário de desenvolvimento.\n");
$port = (int)($argv[2] ?? 3307);
$root = new PDO("mysql:host=127.0.0.1;port=$port;charset=utf8mb4",'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if ($root->query("SHOW DATABASES LIKE 'edutrack'")->fetch()) exit("O banco já existe. Nenhuma alteração realizada.\n");
$root->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$password = bin2hex(random_bytes(24));
$rootPassword = bin2hex(random_bytes(24));
$root->exec("CREATE USER 'edutrack'@'127.0.0.1' IDENTIFIED BY '$password'");
$root->exec("GRANT SELECT,INSERT,UPDATE,DELETE ON edutrack.* TO 'edutrack'@'127.0.0.1'");
$root->exec("ALTER USER 'root'@'localhost' IDENTIFIED BY '$rootPassword'");
$config = require __DIR__ . '/../config/example.php';
$config['db']['port'] = $port;
$config['db']['password'] = $password;
$config['base_url'] = 'http://127.0.0.1:' . (int)($argv[4] ?? 8080);
if (!empty($argv[3])) {
    $adminFile = rtrim($argv[3], '/\\') . '/mysql-admin.ini';
    file_put_contents($adminFile, "[client]\nuser=root\npassword=$rootPassword\nhost=127.0.0.1\nport=$port\n");
    chmod($adminFile, 0600);
}
file_put_contents(__DIR__ . '/../config/local.php', "<?php\nreturn " . var_export($config,true) . ";\n");
echo "Banco temporário e configuração local criados. Credenciais geradas não exibidas.\n";
