<?php
/*
 * Ligação do site com o CRM: cada compra vira pedidos no CRM (um por item da sacola).
 * Só grava e atualiza o "pago". Nunca devolve dados do CRM para o navegador.
 * Se o CRM estiver fora do ar, a compra continua normalmente (o erro vai para o log).
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/crm/lib/base.php';

/* produto do site -> modelo do CRM.
   1) "modeloCRM" no produto do config.js, se existir (use "" para deixar sem modelo);
   2) senão, pela descrição: cerâmica branca 325 ml = Caneca Prime (caneca-branca-325). */
function crm_modelo_do_produto(array $p): string {
    if (isset($p['modeloCRM']) && $p['modeloCRM'] !== null) return (string) $p['modeloCRM'];
    $m = mb_strtolower(($p['material'] ?? '') . ' ' . ($p['capacidade'] ?? ''));
    if (str_contains($m, 'cerâmica branca') && str_contains($m, '325')) return 'caneca-branca-325';
    return '';
}

/* prazo: hoje + dias úteis de produção do config (frete.producao) */
function crm_prazo_padrao(): string {
    $dias = (int) (loja()['frete']['producao'] ?? 0);
    if ($dias < 1) return '';
    $d = new DateTime('today');
    while ($dias > 0) { $d->modify('+1 day'); if ((int) $d->format('N') <= 5) $dias--; }
    return $d->format('Y-m-d');
}

function crm_fone(string $t): string {
    return strlen($t) === 11 ? sprintf('(%s) %s-%s', substr($t, 0, 2), substr($t, 2, 5), substr($t, 7))
        : (strlen($t) === 10 ? sprintf('(%s) %s-%s', substr($t, 0, 2), substr($t, 2, 4), substr($t, 6)) : $t);
}

/* grava no CRM um pedido por item da compra. $pagamento: Pix, Cartão ou WhatsApp. Devolve quantos gravou. */
function crm_pedidos_do_site(array $p, string $pagamento): int {
    try {
        $L = loja();
        $e = $p['entrega'];
        $end = $e['tipo'] === 'retirada' ? 'Retirada em ' . ($L['frete']['local']['cidade'] ?? 'Londrina')
            : trim($e['rua'] . ', ' . $e['numero'] . ($e['compl'] ? ' ' . $e['compl'] : '') . ' - ' . $e['bairro'] . ' - ' . $e['cidade'] . '/' . $e['uf'], ' -');
        $itensSite = array_map(fn($i) => array_filter(['sku' => $i['sku'], 'produto' => $i['nome'], 'qtd' => $i['qtd'], 'preco' => $i['unit'],
            'personalizacao' => isset($i['personalizacao']) ? $i['perso'] . ': ' . $i['personalizacao'] : null], fn($v) => $v !== null), $p['itens']);
        $n = count($p['itens']);
        $agora = crm_agora_ms();
        $prazo = crm_prazo_padrao();
        $gravados = 0;
        foreach ($p['itens'] as $k => $i) {
            $id = $p['id'] . '-' . ($k + 1);
            if (crm_ler('pedidos', $id)) continue; // já gravado (não duplica)
            $prod = $L['produtos'][$i['id']] ?? [];
            $modeloId = crm_modelo_do_produto($prod);
            $modelo = $modeloId !== '' ? crm_ler('modelos', $modeloId) : null;
            if (!$modelo) $modeloId = '';
            $obs = 'Compra no site ' . $p['id'] . ($n > 1 ? ' · item ' . ($k + 1) . ' de ' . $n : '')
                . ' · Entrega: ' . $e['nome'] . ($e['valor'] > 0 ? ' ' . brl((float) $e['valor']) : '')
                . ' · Total da compra: ' . brl((float) $p['total'])
                . (isset($i['personalizacao']) ? "\n" . $i['perso'] . ': ' . $i['personalizacao'] : '')
                . ($p['obs'] !== '' ? "\nObs. do cliente: " . $p['obs'] : '');
            $doc = [
                'cliente' => $p['cliente']['nome'], 'whats' => crm_fone($p['cliente']['tel']),
                'arte' => $i['nome'] . (isset($i['personalizacao']) ? ' — ' . $i['perso'] . ': ' . $i['personalizacao'] : ''),
                'modeloId' => $modeloId, 'qtd' => (int) $i['qtd'], 'preco' => (float) $i['unit'], 'tipo' => 'Pedido',
                'prazo' => $prazo, 'origem' => 'Site', 'status' => 'Novo', 'pago' => 0, 'obs' => $obs,
                'email' => $p['cliente']['email'], 'endereco' => $end, 'cep' => $e['cep'] ?? '',
                'pagamento' => $pagamento, 'numeroPedido' => $p['id'], 'itensSite' => array_values($itensSite),
                'modeloNome' => $modelo['nome'] ?? '', 'total' => round($i['qtd'] * $i['unit'], 2),
                'data' => date('Y-m-d'), 'loteId' => '', 'entregue' => '', 'criado' => $agora, 'atualizado' => $agora,
            ];
            crm_gravar('pedidos', $id, $doc);
            $gravados++;
        }
        return $gravados;
    } catch (Throwable $ex) {
        error_log('CRM (pedido do site ' . ($p['id'] ?? '?') . '): ' . $ex->getMessage());
        return 0;
    }
}

/* pagamento confirmado (ou devolvido) pelo Mercado Pago: atualiza o "pago" dos pedidos dessa compra no CRM */
function crm_atualizar_pago_site(array $p): void {
    try {
        $st = (string) ($p['status'] ?? '');
        $pago = $st === 'approved';
        $voltou = in_array($st, ['refunded', 'charged_back', 'cancelled'], true);
        if (!$pago && !$voltou) return;
        $q = crm_pdo()->prepare('SELECT id FROM pedidos WHERE numeroPedido = ? AND apagado = 0');
        $q->execute([(string) $p['id']]);
        foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $id) {
            $d = crm_ler('pedidos', $id);
            if (!$d) continue;
            $novo = $pago ? round((float) ($d['total'] ?? 0), 2) : 0.0;
            $marca = $pago ? 'pago' : 'devolvido';
            if (($d['pagoSite'] ?? '') === $marca) continue; // já atualizado
            $d['pago'] = $novo;
            $d['pagoEm'] = $pago ? date('Y-m-d') : ''; // o CRM conta a entrada no dia do pagamento
            $d['pagoSite'] = $marca;
            $d['obs'] = ($pago ? 'Pagamento confirmado pelo Mercado Pago em ' : 'Pagamento devolvido/cancelado em ') . date('d/m/Y H:i') . ".\n" . ($d['obs'] ?? '');
            $d['atualizado'] = crm_agora_ms();
            crm_gravar('pedidos', $id, $d);
        }
    } catch (Throwable $ex) {
        error_log('CRM (pago ' . ($p['id'] ?? '?') . '): ' . $ex->getMessage());
    }
}

/* limite de pedidos por IP (rota pública). Se o CRM estiver fora, não bloqueia a venda. */
function crm_limite_site(int $max = 12, int $janela = 600): bool {
    try { return crm_limite('site-pedido:' . crm_ip(), $max, $janela); }
    catch (Throwable $ex) { return true; }
}
