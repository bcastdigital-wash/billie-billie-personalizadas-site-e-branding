<?php
/* Atualização única do banco para a revenda (apagar logo depois de usar).
   v2: cidade, tipo da chave Pix e titular da conta, para o cadastro do revendedor.
   Acrescenta: WhatsApp, Pix e comissão por unidade no cadastro de acesso (crm_usuarios),
   e revendedorId/comissao nos pedidos (com índice). Pode rodar mais de uma vez sem estragar nada.
   Não mostra e-mails nem dados pessoais: só contagens. */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!hash_equals('__CHAVE__', (string) ($_GET['k'] ?? ''))) { http_response_code(404); exit; }
require dirname(__DIR__) . '/crm/lib/base.php';
try {
    $db = crm_pdo();
    $tem = function (string $tab, string $col) use ($db): bool {
        $st = $db->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $st->execute([$tab, $col]);
        return (int) $st->fetchColumn() > 0;
    };
    $feito = [];
    foreach ([['crm_usuarios', 'whats', 'VARCHAR(30) NULL'], ['crm_usuarios', 'pix', 'VARCHAR(160) NULL'],
              ['crm_usuarios', 'comissao', 'DOUBLE NULL'], ['pedidos', 'revendedorId', 'VARCHAR(255) NULL'],
              ['pedidos', 'comissao', 'DOUBLE NULL'], ['crm_usuarios', 'cidade', 'VARCHAR(80) NULL'],
              ['crm_usuarios', 'pix_tipo', 'VARCHAR(20) NULL'], ['crm_usuarios', 'pix_titular', 'VARCHAR(120) NULL']] as [$t, $c, $tipo]) {
        if (!$tem($t, $c)) { $db->exec("ALTER TABLE `$t` ADD COLUMN `$c` $tipo"); $feito[] = "$t.$c"; }
    }
    $st = $db->query("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pedidos' AND INDEX_NAME = 'idx_revendedor'");
    if ((int) $st->fetchColumn() === 0) { $db->exec('ALTER TABLE `pedidos` ADD KEY idx_revendedor (revendedorId)'); $feito[] = 'pedidos.idx_revendedor'; }
    $papeis = $db->query('SELECT papel, COUNT(*) n FROM crm_usuarios GROUP BY papel')->fetchAll(PDO::FETCH_KEY_PAIR);
    echo json_encode(['ok' => true, 'alterado_agora' => $feito, 'acessos_por_papel' => $papeis], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'erro' => $e->getMessage()]);
}
