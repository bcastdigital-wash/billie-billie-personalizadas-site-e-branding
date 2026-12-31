<?php
/* "Prefiro finalizar pelo WhatsApp": registra o pedido (no site e no CRM) antes de abrir a conversa.
   Rota pública: valida tudo no servidor, tem limite por IP e só devolve o número do pedido. */
declare(strict_types=1);
require __DIR__ . '/lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') responder(405, ['erro' => 'Use POST.']);
if (!str_starts_with((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) responder(415, ['erro' => 'Formato inválido.']);
$in = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($in)) responder(400, ['erro' => 'Pedido inválido.']);
if (!crm_limite_site()) responder(429, ['erro' => 'Muitas tentativas seguidas.']);

try {
    $pedido = montar_pedido($in);
} catch (InvalidArgumentException $ex) {
    responder(422, ['erro' => $ex->getMessage()]);
} catch (Throwable $ex) {
    responder(500, ['erro' => 'Não foi possível registrar o pedido.']);
}
$id = novo_id_pedido();
$pedido = ['id' => $id, 'status' => 'whatsapp'] + $pedido;
salvar_pedido($pedido);
crm_pedidos_do_site($pedido, 'WhatsApp');
responder(200, ['pedido' => $id]);
