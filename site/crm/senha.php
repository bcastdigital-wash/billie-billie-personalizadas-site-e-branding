<?php
/*
 * Criar ou trocar a senha do CRM.
 * 1) A pessoa digita o e-mail. Se ele tiver acesso, chega um link (vale 1 hora, uso único).
 * 2) O link abre o formulário da senha nova. A senha é guardada só como hash.
 */
declare(strict_types=1);
require __DIR__ . '/lib/base.php';
require __DIR__ . '/lib/visual.php';

crm_exigir_https();
crm_headers();

$url = rtrim((string) (crm_cfg()['url'] ?? ''), '/');
$tk = (string) ($_GET['t'] ?? $_POST['t'] ?? '');
$f = crm_form_token();

function usuario_do_token(string $tk): ?array {
    if (!preg_match('~^[a-f0-9]{64}$~', $tk)) return null;
    $st = crm_pdo()->prepare('SELECT id, nome, email, token_expira FROM crm_usuarios WHERE token_hash = ? AND ativo = 1');
    $st->execute([hash('sha256', $tk)]);
    $u = $st->fetch();
    return $u && (int) $u['token_expira'] >= time() ? $u : null;
}

/* ---------- passo 2: com o link ---------- */
if ($tk !== '') {
    $u = usuario_do_token($tk);
    if (!$u) crm_tela('Link vencido', '<h1>Link vencido</h1><p>Este link já foi usado ou passou do prazo.</p><p class="lk"><a href="senha.php">Pedir um link novo</a></p>');
    $erro = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $s1 = (string) ($_POST['s1'] ?? '');
        $s2 = (string) ($_POST['s2'] ?? '');
        if (!crm_form_ok()) $erro = 'A página expirou. Tente de novo.';
        elseif (mb_strlen($s1) < 10) $erro = 'Use pelo menos 10 caracteres.';
        elseif (mb_strlen($s1) > 200) $erro = 'Senha longa demais.';
        elseif ($s1 !== $s2) $erro = 'As duas senhas não estão iguais.';
        elseif (preg_match('~^(.)\1+$~u', $s1) || in_array(mb_strtolower($s1), ['1234567890', '0123456789', 'billiebillie', 'billiebillie1', 'senha12345'], true)) $erro = 'Essa senha é fácil demais. Escolha outra.';
        else {
            $db = crm_pdo();
            $db->prepare('UPDATE crm_usuarios SET senha_hash = ?, token_hash = NULL, token_expira = NULL WHERE id = ?')
                ->execute([password_hash($s1, PASSWORD_DEFAULT), $u['id']]);
            $db->prepare('DELETE FROM crm_sessoes WHERE usuario_id = ?')->execute([$u['id']]); // sai de todos os aparelhos
            header('Location: login.php?ok=senha', true, 302);
            exit;
        }
    }
    crm_tela('Nova senha', '<h1>Nova senha</h1><p class="mute">Para ' . h($u['email']) . '. Use pelo menos 10 caracteres. Uma frase curta é fácil de lembrar e difícil de adivinhar.</p>'
        . ($erro ? '<p class="msg err" role="alert">' . h($erro) . '</p>' : '')
        . '<form method="post"><input type="hidden" name="f" value="' . h($f) . '"><input type="hidden" name="t" value="' . h($tk) . '">'
        . '<input type="email" name="email" value="' . h($u['email']) . '" autocomplete="username" hidden>'
        . '<label>Senha nova<input type="password" name="s1" autocomplete="new-password" minlength="10" required autofocus></label>'
        . '<label>Repita a senha<input type="password" name="s2" autocomplete="new-password" minlength="10" required></label>'
        . '<button type="submit">Salvar senha</button></form>');
}

/* ---------- passo 1: pedir o link ---------- */
$enviado = false;
$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    if (!crm_form_ok()) $erro = 'A página expirou. Tente de novo.';
    elseif (!crm_limite('senha-ip:' . crm_ip(), 5, 3600) || !crm_limite('senha-email:' . $email, 3, 3600)) $erro = 'Muitos pedidos de link. Espere 1 hora e tente de novo.';
    else {
        $st = crm_pdo()->prepare('SELECT id, nome, email FROM crm_usuarios WHERE email = ? AND ativo = 1');
        $st->execute([$email]);
        if ($u = $st->fetch()) {
            $novo = bin2hex(random_bytes(32));
            crm_pdo()->prepare('UPDATE crm_usuarios SET token_hash = ?, token_expira = ? WHERE id = ?')
                ->execute([hash('sha256', $novo), time() + 3600, $u['id']]);
            $link = $url . '/senha.php?t=' . $novo;
            require_once dirname(__DIR__) . '/api/lib.php'; // envio de e-mail do site (remetente contato@)
            $html = email_layout('Link para criar a senha do CRM', 'Senha do CRM',
                '<p style="margin:0 0 14px">Oi! Recebemos um pedido para criar ou trocar a senha do CRM da Billie Billie.</p>'
                . '<p style="margin:0 0 18px">' . botao($link, 'Criar minha senha', '#3F0941') . '</p>'
                . '<p style="margin:0;font-size:13px;color:#6B4A6D">O link vale por 1 hora e só funciona uma vez. Se não foi você, ignore este e-mail: a senha atual continua valendo.</p>');
            enviar_email($u['email'], 'Senha do CRM - Billie Billie', $html,
                "Para criar ou trocar a senha do CRM da Billie Billie, abra este link (vale 1 hora, uso único):\n$link\n\nSe não foi você, ignore este e-mail.");
        }
        $enviado = true; // mesma resposta com ou sem conta, para não revelar quais e-mails existem
    }
}
if ($enviado) crm_tela('Confira seu e-mail', '<h1>Confira seu e-mail</h1><p>Se esse e-mail tiver acesso ao CRM, enviamos um link para criar a senha. Ele vale por 1 hora.</p><p class="mute">Não chegou? Olhe o Spam e as abas Promoções e Atualizações.</p><p class="lk"><a href="login.php">Voltar para entrar</a></p>');
crm_tela('Criar ou trocar a senha', '<h1>Criar ou trocar a senha</h1><p class="mute">Digite o e-mail de acesso. Enviamos um link para você criar a senha.</p>'
    . ($erro ? '<p class="msg err" role="alert">' . h($erro) . '</p>' : '')
    . '<form method="post"><input type="hidden" name="f" value="' . h($f) . '">'
    . '<label>E-mail<input type="email" name="email" autocomplete="username" required autofocus></label>'
    . '<button type="submit">Enviar o link</button></form><p class="lk"><a href="login.php">Voltar para entrar</a></p>');
