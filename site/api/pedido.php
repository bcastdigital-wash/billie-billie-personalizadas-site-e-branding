<?php
/* Situação de um pedido (página de retorno do pagamento). Não devolve dados pessoais. */
declare(strict_types=1);
require __DIR__ . '/lib.php';

$id = (string) ($_GET['id'] ?? '');
$p = ler_pedido($id);
if (!$p) responder(404, ['erro' => 'Pedido não encontrado.']);
$pay = preg_replace('~\D~', '', (string) ($_GET['payment_id'] ?? ''));
if ($pay !== '' && ($p['status'] ?? '') !== 'approved') {
    try { $p = atualizar_pagamento($pay) ?? $p; } catch (Throwable $ex) {}
    if (($p['id'] ?? '') !== $id) $p = ler_pedido($id);
}
responder(200, ['pedido' => $p['id'], 'status' => $p['status'], 'metodo' => $p['metodo'], 'total' => $p['total'],
    'entrega' => $p['entrega']['nome'], 'itens' => array_map(fn($i) => ['nome' => $i['nome'], 'qtd' => $i['qtd']], $p['itens'])]);
