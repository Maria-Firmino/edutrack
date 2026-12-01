<?php
// Copie para local.php. Nunca versione a configuração local.
return [
    'environment' => 'development',
    'base_url' => 'http://127.0.0.1:8080',
    'db' => ['host' => '127.0.0.1', 'port' => 3306, 'name' => 'edutrack', 'user' => 'edutrack', 'password' => ''],
    'session_lifetime' => 1800,
    'mail_transport' => 'local',
];
