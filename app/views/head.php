<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="EduTrack: organize turmas, acompanhe avaliações e transforme dados acadêmicos em caminhos para ensinar melhor.">
<meta name="theme-color" content="#432555">
<meta name="csrf-token" content="<?= e($_SESSION['csrf']) ?>">
<title><?= e($title ?? 'EduTrack — Ensinar com clareza') ?></title>
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/vendor/bootstrap.min.css">
<link rel="stylesheet" href="/assets/app.css">
<link rel="stylesheet" href="/assets/garden.css">
<?php if (($page ?? '') === 'home'): ?><link rel="stylesheet" href="/assets/home.css"><?php endif; ?>
<script src="/assets/vendor/jquery.min.js" defer></script>
<script src="/assets/vendor/bootstrap.bundle.min.js" defer></script>
<script src="/assets/app.js" defer></script>
</head>
<body data-page="<?= e($page ?? 'home') ?>">
<a class="skip-link" href="#main">Pular para o conteúdo</a>
<div id="feedback" role="status" aria-live="polite"></div>
