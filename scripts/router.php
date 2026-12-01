<?php
// Somente para o servidor embutido do PHP, sempre com -t public.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (str_contains($path, '..') || str_starts_with($path, '/.')) { http_response_code(404); exit; }
if ($path === '/api' || $path === '/api/') { require __DIR__ . '/../public/api/index.php'; return true; }
return false;
