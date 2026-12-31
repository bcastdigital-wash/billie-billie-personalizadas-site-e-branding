<?php
/* Cria o pedido e o link de pagamento do Mercado Pago (Checkout Pro). */
declare(strict_types=1);
require __DIR__ . '/lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') responder(405, ['erro' => 'Use POST.']);
if (empty(cfg_privada()['mp_access_token'])) responder(503, ['erro' => 'pagamento_indisponivel']);

$in = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($in)) responder(400, ['erro' => 'Pedido inválido.']);

if (!crm_limite_site()) responder(429, ['erro' => 'Muitas tentativas seguidas. Espere alguns minutos e tente de novo.']);

try {
    $pedido = montar_pedido($in);
} catch (InvalidArgumentException $ex) {
    responder(422, ['erro' => $ex->getMessage()]);
} catch (Throwable $ex) {
    responder(500, ['erro' => 'Não foi possível calcular o pedido.']);
}
$id = novo_id_pedido();
$pedido = ['id' => $id, 'status' => 'aguardando'] + $pedido;
['metodo' => $metodo, 'itens' => $itens, 'entrega' => $entrega, 'cliente' => $cliente, 'total' => $total] = $pedido;

// preferência do Checkout Pro
$mpItens = array_map(fn($i) => ['id' => $i['sku'] ?: $i['id'], 'title' => mb_substr(($i['tipo'] ?? 'Caneca') . ' ' . $i['nome'] . (isset($i['personalizacao']) ? ' - ' . $i['perso'] . ': ' . $i['personalizacao'] : ''), 0, 250), 'quantity' => $i['qtd'],
    'unit_price' => $i['unit'], 'currency_id' => 'BRL', 'category_id' => 'home'], $itens);
if ($entrega['valor'] > 0) $mpItens[] = ['id' => 'frete', 'title' => 'Frete - ' . $entrega['nome'], 'quantity' => 1,
    'unit_price' => $entrega['valor'], 'currency_id' => 'BRL'];
$partes = explode(' ', $cliente['nome'], 2);
$excluir = $metodo === 'pix'
    ? [['id' => 'credit_card'], ['id' => 'debit_card'], ['id' => 'ticket'], ['id' => 'prepaid_card']]
    : [['id' => 'bank_transfer'], ['id' => 'ticket']];
$volta = SITE_URL . '/?pedido=' . $id;
$pref = [
    'items' => $mpItens,
    'payer' => ['name' => $partes[0], 'surname' => $partes[1] ?? '', 'email' => $cliente['email'],
        'phone' => ['area_code' => substr($cliente['tel'], 0, 2), 'number' => substr($cliente['tel'], 2)]],
    'payment_methods' => ['excluded_payment_types' => $excluir, 'installments' => 6],
    'back_urls' => ['success' => $volta, 'pending' => $volta, 'failure' => $volta],
    'auto_return' => 'approved',
    'external_reference' => $id,
    'notification_url' => SITE_URL . '/api/webhook.php?source_news=webhooks',
    'statement_descriptor' => 'BILLIEBILLIE',
    'metadata' => ['pedido' => $id],
];
try {
    $r = mp('POST', '/checkout/preferences', $pref, $id);
} catch (Throwable $ex) {
    responder(502, ['erro' => 'pagamento_indisponivel']);
}
$pedido['preferencia'] = (string) ($r['id'] ?? '');
salvar_pedido($pedido);
crm_pedidos_do_site($pedido, $metodo === 'pix' ? 'Pix' : 'Cartão'); // entra no CRM em "Novo", com pago = 0
responder(200, ['pedido' => $id, 'total' => $total, 'url' => (string) ($r['init_point'] ?? '')]);
