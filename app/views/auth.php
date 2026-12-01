<?php
require __DIR__ . '/../bootstrap.php';
try { if (user()) { header('Location: /dashboard.php'); exit; } } catch (PDOException $error) { /* A página ainda informa falhas pela API. */ }
$titles = ['login'=>'Bom ter você de volta.', 'register'=>'Seu próximo capítulo começa aqui.', 'forgot'=>'Vamos recuperar seu acesso.', 'reset'=>'Um novo começo para sua senha.'];
$title = $titles[$page] . ' | EduTrack';
require __DIR__ . '/head.php';
?>
<div class="auth-layout">
<aside class="auth-story">
<a href="/" class="brand"><span class="brand-mark" aria-hidden="true"></span> EduTrack</a>
<div><span class="eyebrow light">MAIS CLAREZA. MAIS POSSIBILIDADES.</span><h1>Por trás de cada nota,<br>uma trajetória.</h1><p>Uma visão completa das suas turmas para acompanhar cada estudante com atenção.</p><div class="story-visual" aria-hidden="true"><div class="mini-stat">Aprendizagem em movimento <strong>↗</strong></div><div class="mini-bars"><i></i><i></i><i></i><i></i><i></i><i></i></div><span>O próximo passo começa com uma boa visão.</span></div></div>
<small>Feito para quem transforma a educação.</small>
</aside>
<main id="main" class="auth-main"><div class="auth-box"><a href="/" class="back-link">Página inicial</a><span class="eyebrow">ÁREA DO PROFESSOR</span><h2><?= e($titles[$page]) ?></h2><p class="muted"><?= $page === 'login' ? 'Acesse sua conta para acompanhar suas turmas.' : ($page === 'register' ? 'Crie sua conta e organize sua rotina de ensino.' : 'Siga as instruções para voltar às suas turmas.') ?></p>
<form id="auth-form" data-action="<?= e($page) ?>">
<?php if ($page === 'register'): ?><label for="name">Nome completo</label><input class="form-control" id="name" name="name" autocomplete="name" maxlength="120" required><?php endif; ?>
<?php if ($page !== 'reset'): ?><label for="email">E-mail</label><input class="form-control" id="email" name="email" type="email" autocomplete="email" maxlength="190" required placeholder="seu@email.com"><?php endif; ?>
<?php if ($page !== 'forgot'): ?><div class="label-row"><label for="password"><?= $page === 'reset' ? 'Nova senha' : 'Senha' ?></label><?php if ($page === 'login'): ?><a href="/forgot.php">Esqueci minha senha</a><?php endif; ?></div><input class="form-control" id="password" name="password" type="password" autocomplete="<?= $page === 'login' ? 'current-password' : 'new-password' ?>" <?= $page === 'login' ? '' : 'minlength="10"' ?> maxlength="72" required><?php endif; ?>
<?php if (in_array($page,['register','reset'])): ?><small class="muted">Use de 10 a 72 bytes. Prefira uma frase longa e exclusiva.</small><label for="confirmation">Confirme a senha</label><input class="form-control" id="confirmation" name="confirmation" type="password" autocomplete="new-password" minlength="10" maxlength="72" required><?php endif; ?>
<?php if ($page === 'reset'): ?><input type="hidden" name="token" value="<?= e($_GET['token'] ?? '') ?>"><?php endif; ?>
<div id="form-error" class="form-message" role="alert"></div><button class="btn btn-primary w-100" type="submit"><?= ['login'=>'Entrar na minha conta','register'=>'Criar minha conta','forgot'=>'Solicitar recuperação','reset'=>'Redefinir senha'][$page] ?></button>
</form>
<p class="auth-switch"><?= $page === 'login' ? 'Ainda não tem uma conta? <a href="/register.php">Comece aqui</a>' : 'Já tem acesso? <a href="/login.php">Entrar na conta</a>' ?></p>
<?php if ($page === 'login' && $config['environment'] === 'development'): ?><div class="demo-note"><strong>Conheça a demonstração</strong><p>Após inicializar os dados fictícios:</p><code>professor@edutrack.test</code><br><code>EduTrack!2026</code><button type="button" class="btn btn-outline-primary btn-sm mt-3" id="fill-demo">Preencher acesso de demonstração</button></div><?php endif; ?>
<?php if ($page === 'forgot'): ?><p class="small muted">No ambiente local, o envio é simulado. O operador encontra a mensagem na pasta privada <code>storage/mail</code>. Não há envio real de e-mail.</p><?php endif; ?>
</div></main></div></body></html>
