<?php
/*
 * API da área de revenda. Só para quem entrou como revendedor.
 * O revendedor vê o catálogo (preços do site), os pedidos DELE e a comissão dele.
 * Nunca recebe custos, lucro, insumos nem pedidos de outras pessoas.
 * Preço e comissão são calculados aqui no servidor, nunca vêm do navegador.
 */
declare(strict_types=1);
require_once __DIR__ . '/lib/base.php';
require_once dirname(__DIR__) . '/api/lib.php'; // loja(), e-mail, modelo do CRM, prazo

function sair_json(int $code, array $d): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    exit;
}

/* catálogo para a revenda: produtos de categorias abertas no site, com foto e campo de personalização */
function revenda_catalogo(): array {
    $js = (string) file_get_contents(dirname(__DIR__) . '/config.js');
    $cats = [];
    if (preg_match('~categorias:\s*\[(.*?)\n\s*\],~s', $js, $m)) {
        preg_match_all('~\{\s*id:\s*"([a-z0-9-]+)",\s*emoji:\s*"([^"]*)",\s*nome:\s*"([^"]+)"[^}]*?status:\s*"([a-z-]+)"~u', $m[1], $cs, PREG_SET_ORDER);
        foreach ($cs as $c) if (in_array($c[4], ['ativa', 'personalizavel'], true)) $cats[$c[1]] = ['id' => $c[1], 'emoji' => $c[2], 'nome' => $c[3]];
    }
    $base = loja()['produtos'];
    $parte = substr($js, (int) strpos($js, 'produtos:'));
    $out = [];
    foreach (array_slice(preg_split('~\bid:\s*"~', $parte), 1) as $b) {
        if (!preg_match('~^([a-z0-9-]+)"~', $b, $id) || !isset($base[$id[1]])) continue;
        preg_match('~\bcol:\s*"([a-z0-9-]+)"~', $b, $col);
        if (!isset($col[1], $cats[$col[1]])) continue;
        preg_match('~\bfoto:\s*"([^"]+)"~', $b, $ft);
        preg_match('~\bpersonalizar:\s*\{[^}]*?\bmax:\s*(\d+)~', $b, $mx);
        preg_match('~\bpersonalizar:\s*\{[^}]*?\bexemplo:\s*"([^"]*)"~', $b, $ex);
        $p = $base[$id[1]];
        $out[] = ['id' => $p['id'], 'nome' => $p['nome'], 'tipo' => $p['tipo'], 'col' => $col[1], 'preco' => $p['preco'], 'pix' => $p['pix'],
            'foto' => isset($ft[1]) && !preg_match('~^(https?:|//)~', $ft[1]) ? SITE_URL . '/' . ltrim($ft[1], '/') : '',
            'perso' => $p['perso'], 'max' => isset($mx[1]) ? (int) $mx[1] : 30, 'exemplo' => $ex[1] ?? ''];
    }
    return ['categorias' => array_values(array_filter($cats, fn($c) => count(array_filter($out, fn($p) => $p['col'] === $c['id'])) > 0)), 'produtos' => $out];
}

/* o que o revendedor pode ver de um pedido dele */
/* o que o revendedor vê do próprio cadastro (nada além disso) */
function revenda_perfil(array $rv, float $com): array {
    return ['nome' => (string) $rv['nome'], 'email' => (string) $rv['email'], 'comissao' => $com,
        'whats' => (string) $rv['whats'], 'cidade' => (string) $rv['cidade'], 'pix' => (string) $rv['pix'],
        'pixTipo' => (string) $rv['pix_tipo'], 'pixTitular' => (string) $rv['pix_titular'], 'cadastroOk' => revendedor_cadastro_ok($rv)];
}

const REVENDA_PIX_TIPOS = ['CPF', 'CNPJ', 'Celular', 'E-mail', 'Chave aleatória'];

function revenda_digitos_ok(string $n, int $tam): bool { // dígitos verificadores de CPF (11) e CNPJ (14)
    if (strlen($n) !== $tam || preg_match('~^(\d)\1+$~', $n)) return false;
    $pesos = $tam === 11 ? [[10, 9, 8, 7, 6, 5, 4, 3, 2], [11, 10, 9, 8, 7, 6, 5, 4, 3, 2]]
        : [[5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2], [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]];
    foreach ($pesos as $k => $p) {
        $s = 0;
        foreach ($p as $i => $w) $s += (int) $n[$i] * $w;
        $d = $s % 11 < 2 ? 0 : 11 - $s % 11;
        if ((int) $n[$tam - 2 + $k] !== $d) return false;
    }
    return true;
}

function revenda_validar_cadastro(array $in): array {
    $txt = fn($v, int $max) => mb_substr(trim(preg_replace('~\s+~u', ' ', preg_replace('~[\x00-\x1F\x7F]+~u', ' ', (string) $v))), 0, $max);
    $nome = $txt($in['nome'] ?? '', 80);
    if (mb_strlen($nome) < 5 || !str_contains($nome, ' ')) sair_json(422, ['erro' => 'Coloque seu nome completo (nome e sobrenome).', 'campo' => 'nome']);
    $tel = preg_replace('~\D~', '', (string) ($in['whats'] ?? ''));
    if (strlen($tel) > 11 && str_starts_with($tel, '55')) $tel = substr($tel, 2);
    if (strlen($tel) < 10 || strlen($tel) > 11) sair_json(422, ['erro' => 'Coloque seu WhatsApp com DDD.', 'campo' => 'whats']);
    $cidade = $txt($in['cidade'] ?? '', 80);
    if (mb_strlen($cidade) < 2) sair_json(422, ['erro' => 'Coloque sua cidade.', 'campo' => 'cidade']);
    $tipo = (string) ($in['pixTipo'] ?? '');
    if (!in_array($tipo, REVENDA_PIX_TIPOS, true)) sair_json(422, ['erro' => 'Escolha o tipo da chave Pix.', 'campo' => 'pixTipo']);
    $chave = trim((string) ($in['pix'] ?? ''));
    $dig = preg_replace('~\D~', '', $chave);
    switch ($tipo) {
        case 'CPF':
            if (!revenda_digitos_ok($dig, 11)) sair_json(422, ['erro' => 'Esse CPF não parece certo. Confira os números.', 'campo' => 'pix']);
            $chave = $dig; break;
        case 'CNPJ':
            if (!revenda_digitos_ok($dig, 14)) sair_json(422, ['erro' => 'Esse CNPJ não parece certo. Confira os números.', 'campo' => 'pix']);
            $chave = $dig; break;
        case 'Celular':
            if (strlen($dig) > 11 && str_starts_with($dig, '55')) $dig = substr($dig, 2);
            if (strlen($dig) !== 11) sair_json(422, ['erro' => 'Coloque o celular da chave Pix com DDD (11 números).', 'campo' => 'pix']);
            $chave = '+55' . $dig; break;
        case 'E-mail':
            $chave = mb_strtolower($chave);
            if (strlen($chave) > 77 || !filter_var($chave, FILTER_VALIDATE_EMAIL)) sair_json(422, ['erro' => 'Esse e-mail da chave Pix não parece certo.', 'campo' => 'pix']);
            break;
        default:
            $chave = mb_strtolower($chave);
            if (!preg_match('~^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$~', $chave)) sair_json(422, ['erro' => 'A chave aleatória tem 32 letras e números separados por tracinhos. Copie e cole do app do banco.', 'campo' => 'pix']);
    }
    $titular = $txt($in['pixTitular'] ?? '', 120);
    if (mb_strlen($titular) < 5) sair_json(422, ['erro' => 'Coloque o nome do titular da conta, como aparece no banco.', 'campo' => 'pixTitular']);
    return ['nome' => $nome, 'whats' => crm_fone($tel), 'cidade' => $cidade, 'pix' => $chave, 'pix_tipo' => $tipo, 'pix_titular' => $titular];
}

function revenda_pedido_publico(string $id, array $d): array {
    $total = (float) ($d['total'] ?? ((float) ($d['qtd'] ?? 0) * (float) ($d['preco'] ?? 0)));
    $pago = $total > 0 && (float) ($d['pago'] ?? 0) >= $total - 0.005;
    $st = in_array($d['status'] ?? '', ['Novo', 'Produzindo', 'Pronto', 'Entregue'], true) ? $d['status'] : 'Novo';
    $etapa = ['Novo' => 0, 'Produzindo' => 1, 'Pronto' => 2, 'Entregue' => 4][$st];
    if ($st === 'Pronto' && !empty($d['enviado'])) $etapa = 3;
    return ['id' => $id, 'numero' => (string) ($d['numeroPedido'] ?? $id), 'data' => (string) ($d['data'] ?? ''), 'cliente' => (string) ($d['cliente'] ?? ''),
        'whats' => (string) ($d['whats'] ?? ''), 'produto' => (string) (($d['arte'] ?? '') !== '' ? $d['arte'] : ($d['modeloNome'] ?? 'Pedido personalizado')), 'qtd' => (int) ($d['qtd'] ?? 0),
        'total' => round($total, 2), 'pagamento' => (string) ($d['pagamento'] ?? ''), 'etapa' => $etapa, 'pago' => $pago,
        'comissao' => round((float) ($d['comissao'] ?? 0), 2), 'comissaoPaga' => (string) ($d['comissaoPaga'] ?? '')];
}

crm_headers();
if (!crm_https() && empty(crm_cfg()['dev'])) sair_json(403, ['erro' => 'Use HTTPS.']);
try { $u = crm_usuario(); } catch (Throwable $e) { sair_json(503, ['erro' => 'Banco indisponível.']); }
if (!$u) sair_json(401, ['erro' => 'Entre de novo.', 'code' => 'unauthenticated']);
if (!hash_equals($u['csrf'], (string) ($_SERVER['HTTP_X_CSRF'] ?? ''))) sair_json(403, ['erro' => 'Recarregue a página.', 'code' => 'csrf']);
if (!crm_eh_revendedor($u)) sair_json(403, ['erro' => 'Esta área é só para revendedores.', 'code' => 'forbidden']);

try {
    $db = crm_pdo();
    $st = $db->prepare("SELECT id, nome, email, whats, cidade, pix, pix_tipo, pix_titular, comissao FROM crm_usuarios WHERE id = ? AND papel = 'revendedor' AND ativo = 1");
    $st->execute([$u['id']]);
    $rv = $st->fetch();
    if (!$rv) sair_json(401, ['erro' => 'Entre de novo.', 'code' => 'unauthenticated']);
    $com = $rv['comissao'] === null ? CRM_COMISSAO_PADRAO : (float) $rv['comissao'];
    $acao = (string) ($_GET['acao'] ?? '');

    if ($acao === 'dados' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        revendedor_marcar_uso((int) $rv['id'], ($_SERVER['HTTP_X_APP'] ?? '') === 'tela-inicial');
        $st = $db->prepare('SELECT id, doc FROM pedidos WHERE apagado = 0 AND revendedorId = ? ORDER BY criado DESC LIMIT 500');
        $st->execute([(string) $rv['id']]);
        $peds = [];
        foreach ($st as $r) $peds[] = revenda_pedido_publico($r['id'], (array) json_decode($r['doc'], true));
        sair_json(200, ['revendedor' => revenda_perfil($rv, $com), 'catalogo' => revenda_catalogo(), 'pedidos' => $peds]);
    }

    if ($acao === 'cadastro' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!crm_limite('revenda-cadastro:' . $rv['id'], 15, 3600)) sair_json(429, ['erro' => 'Muitas alterações seguidas. Espere um pouco e tente de novo.']);
        $in = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($in)) sair_json(400, ['erro' => 'Cadastro inválido.']);
        $novo = revenda_validar_cadastro($in); // sai com 422 e a mensagem se algo estiver errado
        $db->prepare("UPDATE crm_usuarios SET nome = ?, whats = ?, cidade = ?, pix = ?, pix_tipo = ?, pix_titular = ? WHERE id = ? AND papel = 'revendedor'")
            ->execute([$novo['nome'], $novo['whats'], $novo['cidade'], $novo['pix'], $novo['pix_tipo'], $novo['pix_titular'], $rv['id']]);
        $pixMudou = $novo['pix'] !== (string) $rv['pix'] || $novo['pix_tipo'] !== (string) $rv['pix_tipo'] || $novo['pix_titular'] !== (string) $rv['pix_titular'];
        if ($pixMudou) {
            $antes = trim((string) $rv['pix']) !== '';
            try { // a loja fica sabendo de todo Pix novo ou trocado
                $para = (string) (cfg_privada()['email_aviso'] ?? '');
                $tit = $antes ? 'Revendedor trocou o Pix' : 'Revendedor cadastrou o Pix';
                if ($para !== '') enviar_email($para, $tit . ' - ' . $novo['nome'],
                    email_layout($tit, $tit,
                        '<p style="margin:0 0 10px"><b>' . h($novo['nome']) . '</b> ' . ($antes ? 'trocou' : 'cadastrou') . ' a chave Pix no app de revenda.</p>'
                        . '<p style="margin:0 0 10px">Chave (' . h($novo['pix_tipo']) . '): <b>' . h($novo['pix']) . '</b><br>Titular: ' . h($novo['pix_titular']) . '</p>'
                        . '<p style="margin:0;font-size:13px;color:#6B4A6D">Antes de pagar uma comissão, confira se o nome do titular bate com o revendedor.</p>'),
                    "$tit\n{$novo['nome']}\nChave ({$novo['pix_tipo']}): {$novo['pix']}\nTitular: {$novo['pix_titular']}");
                if ($antes) enviar_email((string) $rv['email'], 'Sua chave Pix foi alterada - Billie Billie',
                    email_layout('Chave Pix alterada', 'Sua chave Pix foi alterada',
                        '<p style="margin:0 0 10px">Oi, ' . h(explode(' ', $novo['nome'])[0]) . '! A chave Pix para receber suas comissões foi trocada agora no app de revenda.</p>'
                        . '<p style="margin:0">Se não foi você, responda este e-mail ou chame a Billie Billie no WhatsApp antes do próximo pagamento.</p>'),
                    "A chave Pix para receber suas comissões foi trocada agora no app de revenda. Se não foi você, chame a Billie Billie no WhatsApp.");
            } catch (Throwable $e) { error_log('revenda (aviso pix ' . $rv['id'] . '): ' . $e->getMessage()); }
        }
        sair_json(200, ['ok' => true, 'revendedor' => revenda_perfil(array_merge($rv, $novo), $com)]);
    }

    if ($acao === 'pedido' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!crm_limite('revenda-pedido:' . $rv['id'], 40, 3600)) sair_json(429, ['erro' => 'Muitos pedidos seguidos. Espere um pouco e tente de novo.']);
        $in = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($in)) sair_json(400, ['erro' => 'Pedido inválido.']);
        $cat = revenda_catalogo();
        $prod = null;
        foreach ($cat['produtos'] as $p) if ($p['id'] === (string) ($in['produto'] ?? '')) $prod = $p;
        if (!$prod) sair_json(422, ['erro' => 'Escolha um produto da lista.']);
        $qtd = (int) ($in['qtd'] ?? 0);
        if ($qtd < 1 || $qtd > 100) sair_json(422, ['erro' => 'A quantidade vai de 1 a 100.']);
        $limpa = fn($v, int $max) => mb_substr(trim(preg_replace('~[\x00-\x1F\x7F]+~u', ' ', (string) $v)), 0, $max);
        // só guarda a personalização quando o produto tem esse campo
        $perso = $prod['perso'] !== '' ? $limpa($in['perso'] ?? '', max(1, $prod['max'])) : '';
        if ($prod['perso'] !== '' && $perso === '') sair_json(422, ['erro' => 'Informe o ' . mb_strtolower($prod['perso']) . '.']);
        $cliente = $limpa($in['cliente'] ?? '', 80);
        if (mb_strlen($cliente) < 2) sair_json(422, ['erro' => 'Coloque o nome do cliente.']);
        $tel = preg_replace('~\D~', '', (string) ($in['whats'] ?? ''));
        if (strlen($tel) > 11 && str_starts_with($tel, '55')) $tel = substr($tel, 2);
        if (strlen($tel) < 10 || strlen($tel) > 11) sair_json(422, ['erro' => 'Coloque o WhatsApp do cliente com DDD.']);
        $pag = ($in['pagamento'] ?? '') === 'Cartão' ? 'Cartão' : 'Pix';
        $obs = mb_substr(trim((string) ($in['obs'] ?? '')), 0, 500);
        $unit = $pag === 'Pix' ? (float) $prod['pix'] : (float) $prod['preco'];
        $modeloId = crm_modelo_do_produto(loja()['produtos'][$prod['id']] ?? []);
        $modelo = $modeloId !== '' ? crm_ler('modelos', $modeloId) : null;
        if (!$modelo) $modeloId = '';
        $id = 'RV' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 5));
        $agora = crm_agora_ms();
        $nomeProd = $prod['tipo'] . ' ' . $prod['nome'];
        $doc = [
            'cliente' => $cliente, 'whats' => crm_fone($tel),
            'arte' => $nomeProd . ($perso !== '' ? ' — ' . $prod['perso'] . ': ' . $perso : ''),
            'modeloId' => $modeloId, 'modeloNome' => $modelo['nome'] ?? '', 'qtd' => $qtd, 'preco' => $unit, 'total' => round($qtd * $unit, 2),
            'tipo' => 'Pedido', 'prazo' => crm_prazo_padrao(), 'origem' => 'Revendedor', 'status' => 'Novo', 'pago' => 0,
            'obs' => 'Pedido do revendedor ' . $rv['nome'] . ' · comissão ' . brl($qtd * $com) . ($obs !== '' ? "\nObs.: " . $obs : ''),
            'pagamento' => $pag, 'numeroPedido' => $id, 'data' => date('Y-m-d'), 'loteId' => '', 'entregue' => '',
            'revendedorId' => (string) $rv['id'], 'revendedorNome' => $rv['nome'], 'comissaoUnit' => $com, 'comissao' => round($qtd * $com, 2), 'comissaoPaga' => '',
            'criado' => $agora, 'atualizado' => $agora,
        ];
        crm_gravar('pedidos', $id, $doc);
        try { // aviso para a loja (se falhar, o pedido já está no CRM)
            $para = (string) (cfg_privada()['email_aviso'] ?? '');
            if ($para !== '') enviar_email($para, "Pedido de revenda $id - " . $rv['nome'],
                email_layout("Pedido de revenda $id", 'Novo pedido de revenda',
                    '<p style="margin:0 0 10px"><b>' . h($rv['nome']) . '</b> fez um pedido no app de revenda.</p>'
                    . '<p style="margin:0 0 10px">' . h($qtd . ' × ' . $doc['arte']) . '<br>Cliente: ' . h($cliente) . ' · ' . h($doc['whats']) . '<br>Total: ' . h(brl($doc['total'])) . ' no ' . h($pag) . '</p>'
                    . '<p style="margin:0;font-size:13px;color:#6B4A6D">O pedido já está no CRM, na etapa Pedido. Combine o pagamento com o cliente.</p>'),
                "Pedido de revenda $id\n{$rv['nome']}: $qtd x {$doc['arte']}\nCliente: $cliente {$doc['whats']}\nTotal: " . brl($doc['total']) . " no $pag");
        } catch (Throwable $e) { error_log('revenda (aviso ' . $id . '): ' . $e->getMessage()); }
        sair_json(200, ['ok' => true, 'pedido' => revenda_pedido_publico($id, $doc)]);
    }
    sair_json(400, ['erro' => 'Ação inválida.']);
} catch (Throwable $e) {
    error_log('revenda api: ' . $e->getMessage());
    sair_json(500, ['erro' => 'Não consegui agora. Tente de novo.']);
}
