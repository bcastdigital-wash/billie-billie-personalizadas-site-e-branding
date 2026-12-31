<?php
/* Lista de pedidos (só para a loja). A senha fica no config privado: "senha_pedidos". */
declare(strict_types=1);
require __DIR__ . '/lib.php';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
header('Content-Type: text/html; charset=utf-8');
$senha = (string) (cfg_privada()['senha_pedidos'] ?? '');
$ok = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ok = $senha !== '' && hash_equals($senha, (string) ($_POST['senha'] ?? ''));
    if (!$ok) sleep(2);
}
$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$ST = ['approved' => ['Pago', '#1a7f37'], 'pending' => ['Pendente', '#b26b00'], 'in_process' => ['Em análise', '#b26b00'],
       'aguardando' => ['Não pago', '#888'], 'rejected' => ['Recusado', '#c62828'], 'cancelled' => ['Cancelado', '#888'],
       'refunded' => ['Devolvido', '#888'], 'whatsapp' => ['Pelo WhatsApp', '#25a35a']];
$todos = isset($_POST['todos']);
$campos = fn() => '<input type="hidden" name="senha" value="' . $h($_POST['senha'] ?? '') . '">' . ($todos ? '<input type="hidden" name="todos" value="1">' : '');

/* ações do painel (só com a senha certa) */
$aviso = ''; $avisoWa = '';
if ($ok && isset($_POST['acao'])) {
    $acao = (string) $_POST['acao'];
    if ($acao === 'teste') {
        $loja = (string) (cfg_privada()['email_aviso'] ?? '');
        $ex = ['id' => 'BB000000-TESTE', 'criado' => date('c'), 'status' => 'approved', 'metodo' => 'pix',
            'itens' => [['id' => 'caneca-advogado', 'sku' => 'BB-PRO-004', 'nome' => 'Advogado', 'qtd' => 1, 'unit' => 39.9, 'perso' => 'Nome no crachá', 'personalizacao' => 'Dr. Exemplo'],
                        ['id' => 'caneca-oxente', 'sku' => 'BB-SOT-001', 'nome' => 'Oxente!', 'qtd' => 1, 'unit' => 29.9]],
            'subtotal' => 69.8, 'entrega' => ['tipo' => 'pac', 'nome' => 'PAC (Sul)', 'valor' => 22.9, 'cep' => '86010000', 'rua' => 'Rua Exemplo', 'numero' => '100', 'compl' => '', 'bairro' => 'Centro', 'cidade' => 'Londrina', 'uf' => 'PR'],
            'total' => 92.7, 'cliente' => ['nome' => 'Cliente Teste', 'tel' => '43991914271', 'email' => $loja], 'obs' => '', 'envio' => ['codigo' => 'AA123456789BR']];
        $r = [avisar_email($ex), email_cliente_pago($ex), email_cliente_enviado($ex)];
        $aviso = $loja === '' ? 'Falta o "email_aviso" no config privado.'
            : (in_array(false, $r, true) ? 'O servidor recusou algum envio. Confira se a caixa ' . email_remetente() . ' está ativa.'
            : '3 e-mails de teste enviados para o e-mail de aviso da loja: aviso de pedido, confirmação do cliente e envio. Confira a caixa de entrada e o spam.');
    } elseif (($p = ler_pedido((string) ($_POST['id'] ?? ''))) && ($p['status'] ?? '') === 'approved') {
        if ($acao === 'enviar') {
            $cod = strtoupper(preg_replace('~\s+~', '', (string) ($_POST['codigo'] ?? '')));
            $precisa = !in_array($p['entrega']['tipo'], ['retirada', 'local'], true);
            if ($precisa && !preg_match('~^[A-Z0-9]{8,30}$~', $cod)) $aviso = 'Digite o código de rastreio (ex.: AB123456789BR).';
            else {
                $p['envio'] = ['codigo' => $precisa ? $cod : '', 'data' => date('c')];
                $p['envio']['email'] = email_cliente_enviado($p);
                salvar_pedido($p);
                $aviso = "Pedido {$p['id']} marcado como " . ($p['entrega']['tipo'] === 'retirada' ? 'pronto para retirar' : 'enviado') . '. '
                    . ($p['envio']['email'] ? 'O cliente recebeu o e-mail.' : 'O e-mail não saiu: avise pelo WhatsApp.');
                $avisoWa = whats_envio_cliente($p);
            }
        } elseif ($acao === 'reenviar_pago') {
            $p['emails']['pago']['cliente'] = email_cliente_pago($p); $p['emails']['pago']['data'] = date('c');
            salvar_pedido($p);
            $aviso = $p['emails']['pago']['cliente'] ? 'Confirmação reenviada para o cliente.' : 'O e-mail não saiu: avise pelo WhatsApp.';
        }
    }
}
?><!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex"><title>Pedidos | Billie Billie</title>
<style>
body{margin:0;font:15px/1.45 system-ui,sans-serif;background:#F8F4F8;color:#3F0941}
main{max-width:860px;margin:0 auto;padding:20px}
h1{font-size:1.5rem}
form.l{display:flex;gap:8px}input,button{font:inherit;padding:10px 14px;border-radius:10px;border:2px solid #3F0941}
button{background:#3F0941;color:#FEE33F;font-weight:700;cursor:pointer}
button.sec{background:#fff;color:#3F0941;padding:6px 12px;font-size:.85rem}
.p{background:#fff;border-radius:16px;padding:16px 18px;margin:12px 0;box-shadow:0 2px 0 rgb(63 9 65/.08)}
.p header{display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;font-weight:700}
.s{color:#fff;border-radius:999px;padding:2px 10px;font-size:.8rem;margin-left:4px}
.p ul{margin:8px 0;padding-left:18px}.m{color:#6B4A6D;font-size:.9rem}
.env{margin-top:12px;padding-top:12px;border-top:1px dashed #E3D3E4;display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.env input{flex:1;min-width:200px;text-transform:uppercase}
.ok{background:#E8F5EC;border-radius:12px;padding:12px 14px;margin:12px 0}
.wa{display:inline-block;background:#1a7f37;color:#fff!important;text-decoration:none;font-weight:700;padding:8px 14px;border-radius:10px}
.top{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
a{color:#FC4436}
</style></head><body><main>
<div class="top"><h1>Pedidos do site</h1>
<?php if ($ok): ?><form method="post"><?= $campos() ?><input type="hidden" name="acao" value="teste"><button class="sec">Enviar e-mails de teste para a loja</button></form><?php endif; ?></div>
<?php if ($senha === ''): ?>
<p>Falta colocar <b>senha_pedidos</b> no arquivo privado de configuração.</p>
<?php elseif (!$ok): ?>
<form class="l" method="post"><input type="password" name="senha" placeholder="Senha" autocomplete="current-password" required><button>Entrar</button></form>
<?php else:
    if ($aviso !== '') echo '<div class="ok">' . $h($aviso) . ($avisoWa ? ' <a class="wa" href="' . $h($avisoWa) . '" target="_blank" rel="noopener">Mandar também no WhatsApp</a>' : '') . '</div>';
    $fs = glob(pedidos_dir() . '/*.json') ?: [];
    usort($fs, fn($a, $b) => filemtime($b) <=> filemtime($a));
    $n = 0;
    foreach ($fs as $f) {
        $p = json_decode((string) file_get_contents($f), true);
        if (!$p) continue;
        if (!$todos && ($p['status'] ?? '') === 'aguardando' && strtotime($p['criado']) < time() - 86400) continue;
        $n++;
        [$lbl, $cor] = $ST[$p['status']] ?? [$p['status'], '#888'];
        $e = $p['entrega']; $c = $p['cliente']; $env = $p['envio'] ?? null;
        $tel = '55' . $c['tel'];
        $badges = '<span class="s" style="background:' . $cor . '">' . $h($lbl) . '</span>'
            . ($env ? '<span class="s" style="background:#3F0941">' . ($e['tipo'] === 'retirada' ? 'Pronto p/ retirar' : 'Enviado') . '</span>' : '');
        echo '<article class="p"><header><span>' . $h($p['id']) . ' · ' . $h(date('d/m H:i', strtotime($p['criado']))) . '</span><span>' . $badges . '</span></header><ul>';
        foreach ($p['itens'] as $i) echo '<li>' . (int) $i['qtd'] . 'x ' . $h($i['nome']) . ' <span class="m">(' . $h($i['sku']) . ')</span>' . (isset($i['personalizacao']) ? ' — <b>' . $h($i['perso']) . ': ' . $h($i['personalizacao']) . '</b>' : '') . '</li>';
        echo '</ul><div>' . $h($e['nome']) . ': ' . brl((float) $e['valor']) . ' · <b>Total ' . brl((float) $p['total']) . '</b> ('
           . ($p['metodo'] === 'pix' ? 'Pix' : 'cartão') . ')</div>';
        echo '<div class="m">' . $h($c['nome']) . ' · <a href="https://wa.me/' . $h($tel) . '" target="_blank" rel="noopener">WhatsApp ' . $h($c['tel']) . '</a> · ' . $h($c['email']) . '</div>';
        if ($e['tipo'] !== 'retirada') echo '<div class="m">' . $h("{$e['rua']}, {$e['numero']} {$e['compl']} - {$e['bairro']} - {$e['cidade']}/{$e['uf']} - CEP {$e['cep']}") . '</div>';
        if (!empty($p['obs'])) echo '<div class="m">Obs.: ' . $h($p['obs']) . '</div>';
        if (($p['status'] ?? '') === 'approved') {
            $pe = $p['emails']['pago'] ?? null;
            echo '<div class="env"><span class="m">E-mail de confirmação: ' . ($pe ? (!empty($pe['cliente']) ? '✓ enviado em ' . $h(date('d/m H:i', strtotime($pe['data']))) : '✗ não saiu') : '—') . '</span>'
               . '<form method="post">' . $campos() . '<input type="hidden" name="acao" value="reenviar_pago"><input type="hidden" name="id" value="' . $h($p['id']) . '"><button class="sec">Reenviar confirmação</button></form></div>';
            if ($env) {
                echo '<div class="env"><span class="m">' . ($e['tipo'] === 'retirada' ? 'Avisado que está pronto' : 'Enviado') . ' em ' . $h(date('d/m H:i', strtotime($env['data'])))
                   . ($env['codigo'] ? ' · código <b>' . $h($env['codigo']) . '</b>' : '') . ' · e-mail ' . (!empty($env['email']) ? '✓' : '✗') . '</span>'
                   . '<a class="wa" href="' . $h(whats_envio_cliente($p)) . '" target="_blank" rel="noopener">Avisar no WhatsApp</a></div>';
            }
            $btn = $e['tipo'] === 'retirada' ? 'Avisar: pronto para retirar' : ($e['tipo'] === 'local' ? 'Avisar: saiu para entrega' : 'Marcar como enviado e avisar');
            echo '<form class="env" method="post">' . $campos() . '<input type="hidden" name="acao" value="enviar"><input type="hidden" name="id" value="' . $h($p['id']) . '">'
               . (in_array($e['tipo'], ['retirada', 'local'], true) ? '' : '<input name="codigo" placeholder="Código de rastreio (ex.: AB123456789BR)" value="' . $h($env['codigo'] ?? '') . '" autocomplete="off">')
               . '<button>' . ($env ? 'Reenviar aviso' : $btn) . '</button></form>';
        }
        echo '</article>';
    }
    if (!$n) echo '<p>Nenhum pedido ainda.</p>';
    if (!$todos) echo '<form method="post"><input type="hidden" name="senha" value="' . $h($_POST['senha']) . '"><input type="hidden" name="todos" value="1"><button>Mostrar também os não pagos antigos</button></form>';
endif; ?>
</main></body></html>
