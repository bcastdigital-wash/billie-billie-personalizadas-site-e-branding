<?php
/* Abre o CRM só para quem entrou. O HTML do CRM fica em lib/, que não abre direto pelo navegador. */
declare(strict_types=1);
require __DIR__ . '/lib/base.php';

crm_exigir_https();
crm_headers();
$u = crm_exigir_login();
header('Content-Type: text/html; charset=utf-8');
// revendedor vê só a área de revenda (pedidos e comissão dele)
$html = (string) file_get_contents(__DIR__ . (crm_eh_revendedor($u) ? '/lib/revenda.html' : '/lib/app.html'));
$meta = '<meta name="crm-csrf" content="' . h($u['csrf']) . '"><meta name="crm-usuario" content="' . h($u['nome']) . '">';
echo str_replace('<!--CRM-META-->', $meta, $html);
