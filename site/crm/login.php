<?php
/* Tela de entrar no CRM. */
declare(strict_types=1);
require __DIR__ . '/lib/base.php';
require __DIR__ . '/lib/visual.php';

crm_exigir_https();
crm_headers();
if (crm_usuario()) { header('Location: ./', true, 302); exit; }

$erro = '';
$email = '';
$aviso = ($_GET['ok'] ?? '') === 'senha' ? 'Senha criada. Agora é só entrar.' : (($_GET['saiu'] ?? '') ? 'Você saiu do CRM.' : '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $senha = (string) ($_POST['senha'] ?? '');
    $kIp = 'login-ip:' . crm_ip();
    $kEm = 'login-email:' . $email;
    if (!crm_form_ok()) {
        $erro = 'A página expirou. Tente de novo.';
    } elseif (!crm_limite($kIp, 20, 900, false) || !crm_limite($kEm, 6, 900, false)) {
        $erro = 'Muitas tentativas. Espere 15 minutos e tente de novo.';
    } else {
        $st = crm_pdo()->prepare('SELECT id, senha_hash FROM crm_usuarios WHERE email = ? AND ativo = 1');
        $st->execute([$email]);
        $u = $st->fetch();
        // compara mesmo sem usuário, para não revelar quais e-mails existem
        $hash = !empty($u['senha_hash']) ? $u['senha_hash'] : password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
        $ok = password_verify($senha, (string) $hash) && !empty($u['senha_hash']);
        if ($ok) {
            if (password_needs_rehash($u['senha_hash'], PASSWORD_DEFAULT))
                crm_pdo()->prepare('UPDATE crm_usuarios SET senha_hash = ? WHERE id = ?')->execute([password_hash($senha, PASSWORD_DEFAULT), $u['id']]);
            crm_limite_limpar($kEm);
            crm_criar_sessao((int) $u['id']);
            header('Location: ./', true, 302);
            exit;
        }
        crm_limite($kIp, 20, 900);
        crm_limite($kEm, 6, 900);
        sleep(1);
        $erro = 'E-mail ou senha não conferem.';
    }
}
$f = crm_form_token();
crm_tela('Entrar', '<h1>Entrar</h1><p class="mute">Área interna da Billie Billie.</p>'
    . ($aviso ? '<p class="msg">' . h($aviso) . '</p>' : '') . ($erro ? '<p class="msg err" role="alert">' . h($erro) . '</p>' : '')
    . '<form method="post" autocomplete="on"><input type="hidden" name="f" value="' . h($f) . '">'
    . '<label>E-mail<input type="email" name="email" value="' . h($email) . '" autocomplete="username" required autofocus></label>'
    . '<label>Senha<input type="password" name="senha" autocomplete="current-password" required></label>'
    . '<button type="submit">Entrar</button></form>'
    . '<p class="lk"><a href="senha.php">Criar ou trocar a senha</a></p>');
