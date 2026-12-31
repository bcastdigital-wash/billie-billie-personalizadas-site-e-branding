<?php
/* Aviso do Mercado Pago quando um pagamento muda. Sempre confere o pagamento direto na API. */
declare(strict_types=1);
require __DIR__ . '/lib.php';

$in = json_decode((string) file_get_contents('php://input'), true) ?: [];
$tipo = (string) ($_GET['type'] ?? $_GET['topic'] ?? $in['type'] ?? $in['topic'] ?? '');
$id = (string) ($_GET['data_id'] ?? $_GET['id'] ?? ($in['data']['id'] ?? ''));
if (isset($_GET['data.id'])) $id = (string) $_GET['data.id'];
if ($tipo === 'payment' && $id !== '') {
    try { atualizar_pagamento($id); } catch (Throwable $ex) { responder(500, ['ok' => false]); }
}
responder(200, ['ok' => true]);
