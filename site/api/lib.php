<?php
/*
 * Funções comuns do pagamento (Billie Billie).
 * As credenciais NÃO ficam aqui: ficam num arquivo privado, fora da pasta pública do site:
 *   domains/billiebillie.com.br/billie-privado/config.php
 */
declare(strict_types=1);

const SITE_URL = 'https://billiebillie.com.br';
date_default_timezone_set('America/Sao_Paulo');

function privado_dir(): string {
    return dirname(__DIR__, 2) . '/billie-privado';
}

function cfg_privada(): array {
    static $c = null;
    if ($c !== null) return $c;
    $f = privado_dir() . '/config.php';
    $c = is_file($f) ? (array) (include $f) : [];
    return $c;
}

function responder(int $code, array $data): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------- Catálogo e frete (lidos do config.js do site, a mesma fonte da loja) ---------- */
function loja(): array {
    static $l = null;
    if ($l !== null) return $l;
    $js = (string) file_get_contents(dirname(__DIR__) . '/config.js');
    if (!preg_match('~/\*FRETE\*/(.*?)/\*FIM-FRETE\*/~s', $js, $m)) throw new RuntimeException('frete não encontrado');
    $frete = json_decode(trim($m[1]), true);
    if (!is_array($frete)) throw new RuntimeException('frete inválido');
    $pos = strpos($js, 'produtos:');
    if ($pos === false) throw new RuntimeException('produtos não encontrados');
    $parte = substr($js, $pos);
    $prods = [];
    $blocos = preg_split('~\bid:\s*"~', $parte);
    array_shift($blocos);
    foreach ($blocos as $b) {
        if (!preg_match('~^([a-z0-9-]+)"~', $b, $id)) continue;
        if (!preg_match('~\bpreco:\s*([0-9.]+)~', $b, $pr)) continue;
        preg_match('~\bprecoPix:\s*([0-9.]+)~', $b, $px);
        preg_match('~\bnome:\s*"([^"]+)"~', $b, $nm);
        preg_match('~\bsku:\s*"([^"]+)"~', $b, $sk);
        preg_match('~\bpersonalizar:\s*\{\s*campo:\s*"([^"]+)"~', $b, $ps);
        preg_match('~\bmaterial:\s*"([^"]+)"~', $b, $mt);
        preg_match('~\bcapacidade:\s*"([^"]+)"~', $b, $cp);
        preg_match('~\bmodeloCRM:\s*"([^"]*)"~', $b, $mc);
        preg_match('~\btipo:\s*"([^"]+)"~', $b, $tp);
        $prods[$id[1]] = [
            'id' => $id[1],
            'nome' => $nm[1] ?? $id[1],
            'sku' => $sk[1] ?? '',
            'preco' => (float) $pr[1],
            'pix' => isset($px[1]) ? (float) $px[1] : (float) $pr[1],
            'perso' => $ps[1] ?? '',
            'material' => $mt[1] ?? '',
            'capacidade' => $cp[1] ?? '',
            'modeloCRM' => $mc[1] ?? null,
            'tipo' => $tp[1] ?? 'Caneca',
        ];
    }
    return $l = ['frete' => $frete, 'produtos' => $prods];
}

/* CEP -> UF -> região */
function uf_do_cep(string $cep): ?string {
    $n = (int) substr($cep, 0, 5);
    $faixas = [
        [1000, 19999, 'SP'], [20000, 28999, 'RJ'], [29000, 29999, 'ES'], [30000, 39999, 'MG'],
        [40000, 48999, 'BA'], [49000, 49999, 'SE'], [50000, 56999, 'PE'], [57000, 57999, 'AL'],
        [58000, 58999, 'PB'], [59000, 59999, 'RN'], [60000, 63999, 'CE'], [64000, 64999, 'PI'],
        [65000, 65999, 'MA'], [66000, 68899, 'PA'], [68900, 68999, 'AP'], [69000, 69299, 'AM'],
        [69300, 69399, 'RR'], [69400, 69899, 'AM'], [69900, 69999, 'AC'], [70000, 72799, 'DF'],
        [72800, 72999, 'GO'], [73000, 73699, 'DF'], [73700, 76799, 'GO'], [76800, 76999, 'RO'],
        [77000, 77999, 'TO'], [78000, 78899, 'MT'], [79000, 79999, 'MS'], [80000, 87999, 'PR'],
        [88000, 89999, 'SC'], [90000, 99999, 'RS'],
    ];
    foreach ($faixas as [$a, $b, $uf]) if ($n >= $a && $n <= $b) return $uf;
    return null;
}
function regiao_da_uf(string $uf): string {
    $r = ['PR' => 'sul', 'SC' => 'sul', 'RS' => 'sul',
          'SP' => 'sudeste', 'RJ' => 'sudeste', 'ES' => 'sudeste', 'MG' => 'sudeste',
          'DF' => 'centro-oeste', 'GO' => 'centro-oeste', 'MT' => 'centro-oeste', 'MS' => 'centro-oeste'];
    $ne = ['BA', 'SE', 'PE', 'AL', 'PB', 'RN', 'CE', 'PI', 'MA'];
    return $r[$uf] ?? (in_array($uf, $ne, true) ? 'nordeste' : 'norte');
}

/* Valor do frete calculado no servidor (nunca confia no valor vindo do navegador) */
function calcular_frete(string $tipo, string $cep, int $qtd): array {
    $F = loja()['frete'];
    $local = $F['local'];
    if ($tipo === 'retirada') {
        if (empty($local['retirada'])) throw new InvalidArgumentException('Retirada indisponível.');
        return ['valor' => 0.0, 'nome' => 'Retirada em ' . $local['cidade']];
    }
    if (!preg_match('~^\d{8}$~', $cep)) throw new InvalidArgumentException('CEP inválido.');
    if ($tipo === 'local') {
        if ($cep < $local['cepInicio'] || $cep > $local['cepFim']) throw new InvalidArgumentException('Entrega local só para ' . $local['cidade'] . '.');
        return ['valor' => (float) $local['entrega'], 'nome' => 'Entrega local em ' . $local['cidade']];
    }
    if ($tipo !== 'pac' && $tipo !== 'sedex') throw new InvalidArgumentException('Tipo de entrega inválido.');
    $uf = uf_do_cep($cep);
    if (!$uf) throw new InvalidArgumentException('CEP inválido.');
    $reg = $F['regioes'][regiao_da_uf($uf)];
    $v = (float) $reg[$tipo] + max(0, $qtd - 1) * (float) $F['adicional'];
    return ['valor' => round($v, 2), 'nome' => strtoupper($tipo) . ' (' . $reg['nome'] . ')'];
}

/* ---------- Monta o pedido a partir do formulário do checkout (preços e frete sempre do servidor) ---------- */
function txt_limpo($v, int $max): string {
    return mb_substr(trim(preg_replace('~\s+~u', ' ', (string) $v)), 0, $max);
}
/* Devolve o pedido sem id. Lança InvalidArgumentException com a mensagem para o cliente. */
function montar_pedido(array $in): array {
    $L = loja();
    $metodo = ($in['metodo'] ?? '') === 'pix' ? 'pix' : 'cartao';
    $itens = []; $qtdTotal = 0; $sub = 0.0;
    foreach ((array) ($in['itens'] ?? []) as $i) {
        if (!is_array($i)) throw new InvalidArgumentException('Item inválido na sacola.');
        $p = $L['produtos'][(string) ($i['id'] ?? '')] ?? null;
        $q = (int) ($i['qtd'] ?? 0);
        if (!$p || $q < 1 || $q > 20) throw new InvalidArgumentException('Item inválido na sacola.');
        $unit = $metodo === 'pix' ? $p['pix'] : $p['preco'];
        $item = ['id' => $p['id'], 'sku' => $p['sku'], 'nome' => $p['nome'], 'tipo' => $p['tipo'], 'qtd' => $q, 'unit' => $unit];
        if (!empty($p['perso'])) {
            $pn = txt_limpo($i['nome'] ?? '', 30);
            if ($pn === '') throw new InvalidArgumentException('Informe o ' . mb_strtolower($p['perso']) . ' para ' . $p['tipo'] . ' ' . $p['nome'] . '.');
            $item['perso'] = $p['perso']; $item['personalizacao'] = $pn;
        }
        $itens[] = $item;
        $qtdTotal += $q; $sub += $unit * $q;
    }
    if (!$itens || count($itens) > 15 || $qtdTotal > 30) throw new InvalidArgumentException('Sacola vazia ou grande demais.');

    $c = (array) ($in['cliente'] ?? []);
    $cliente = ['nome' => txt_limpo($c['nome'] ?? '', 80), 'tel' => preg_replace('~\D~', '', (string) ($c['tel'] ?? '')), 'email' => txt_limpo($c['email'] ?? '', 120)];
    if (mb_strlen($cliente['nome']) < 3) throw new InvalidArgumentException('Informe seu nome.');
    if (strlen($cliente['tel']) < 10 || strlen($cliente['tel']) > 11) throw new InvalidArgumentException('Informe um WhatsApp com DDD.');
    if (!filter_var($cliente['email'], FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Informe um e-mail válido.');

    $e = (array) ($in['entrega'] ?? []);
    $tipo = (string) ($e['tipo'] ?? '');
    $cep = preg_replace('~\D~', '', (string) ($e['cep'] ?? ''));
    $fr = calcular_frete($tipo, $cep, $qtdTotal);
    $entrega = ['tipo' => $tipo, 'nome' => $fr['nome'], 'valor' => $fr['valor'], 'cep' => $cep,
        'rua' => txt_limpo($e['rua'] ?? '', 120), 'numero' => txt_limpo($e['numero'] ?? '', 20), 'compl' => txt_limpo($e['compl'] ?? '', 60),
        'bairro' => txt_limpo($e['bairro'] ?? '', 80), 'cidade' => txt_limpo($e['cidade'] ?? '', 80), 'uf' => strtoupper(txt_limpo($e['uf'] ?? '', 2))];
    if ($tipo !== 'retirada' && (mb_strlen($entrega['rua']) < 3 || $entrega['numero'] === '' || $entrega['cidade'] === ''))
        throw new InvalidArgumentException('Complete o endereço de entrega.');
    return ['criado' => date('c'), 'metodo' => $metodo, 'itens' => $itens, 'subtotal' => round($sub, 2), 'entrega' => $entrega,
        'total' => round($sub + $entrega['valor'], 2), 'cliente' => $cliente, 'obs' => txt_limpo($in['obs'] ?? '', 300)];
}
function novo_id_pedido(): string {
    return 'BB' . date('ymd') . '-' . substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 5);
}

/* ---------- Pedidos (guardados fora da pasta pública) ---------- */
function pedidos_dir(): string {
    $d = privado_dir() . '/pedidos';
    if (!is_dir($d)) @mkdir($d, 0700, true);
    return $d;
}
function salvar_pedido(array $p): void {
    $f = pedidos_dir() . '/' . $p['id'] . '.json';
    file_put_contents($f, json_encode($p, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
}
function ler_pedido(string $id): ?array {
    if (!preg_match('~^BB\d{6}-[A-Z0-9]{5}$~', $id)) return null;
    $f = pedidos_dir() . '/' . $id . '.json';
    return is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
}

/* ---------- Mercado Pago ---------- */
function mp(string $metodo, string $caminho, ?array $corpo = null, ?string $idem = null): array {
    $tk = cfg_privada()['mp_access_token'] ?? '';
    if ($tk === '') throw new RuntimeException('sem token');
    $base = cfg_privada()['mp_api'] ?? 'https://api.mercadopago.com';
    $h = ['Authorization: Bearer ' . $tk, 'Content-Type: application/json'];
    if ($idem) $h[] = 'X-Idempotency-Key: ' . $idem;
    $ch = curl_init($base . $caminho);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $metodo,
        CURLOPT_HTTPHEADER => $h,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
    ]);
    if ($corpo !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($corpo, JSON_UNESCAPED_UNICODE));
    $r = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $j = is_string($r) ? json_decode($r, true) : null;
    if ($code < 200 || $code >= 300 || !is_array($j)) throw new RuntimeException('Mercado Pago respondeu ' . $code);
    return $j;
}

function brl(float $v): string { return 'R$ ' . number_format($v, 2, ',', '.'); }

/* Busca o pagamento no Mercado Pago e atualiza o pedido. Devolve o pedido atualizado (ou null). */
function atualizar_pagamento(string $payment_id): ?array {
    if (!preg_match('~^\d{5,20}$~', $payment_id)) return null;
    $pg = mp('GET', '/v1/payments/' . $payment_id);
    $ref = (string) ($pg['external_reference'] ?? '');
    if (!ler_pedido($ref)) return null;
    // trava o pedido: o aviso do Mercado Pago e a volta do cliente podem chegar ao mesmo tempo
    $lk = fopen(pedidos_dir() . '/' . $ref . '.lock', 'c');
    if ($lk) flock($lk, LOCK_EX);
    $p = ler_pedido($ref);
    $p['status'] = (string) ($pg['status'] ?? 'desconhecido');
    $p['pagamento'] = [
        'id' => (string) $pg['id'],
        'status_detail' => (string) ($pg['status_detail'] ?? ''),
        'tipo' => (string) ($pg['payment_type_id'] ?? ''),
        'valor' => (float) ($pg['transaction_amount'] ?? 0),
        'parcelas' => (int) ($pg['installments'] ?? 1),
        'data' => (string) ($pg['date_approved'] ?? $pg['date_created'] ?? ''),
    ];
    $p['atualizado'] = date('c');
    if ($p['status'] === 'approved' && empty($p['emails']['pago'])) {
        $p['emails']['pago'] = ['data' => date('c'), 'cliente' => email_cliente_pago($p), 'loja' => avisar_email($p)];
    }
    salvar_pedido($p);
    crm_atualizar_pago_site($p); // ainda com a trava, para não atualizar o CRM duas vezes
    if ($lk) { flock($lk, LOCK_UN); fclose($lk); }
    return $p;
}

require_once __DIR__ . '/emails.php';
require_once __DIR__ . '/crm.php';
