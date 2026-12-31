<?php
/* Cria as tabelas do CRM e importa o crm-dados.json. Usado só na instalação. */
declare(strict_types=1);
require_once __DIR__ . '/base.php';

function crm_criar_tabelas(PDO $db): void {
    $tipos = ['t' => 'VARCHAR(255) NULL', 'x' => 'TEXT NULL', 'n' => 'DOUBLE NULL'];
    foreach (CRM_CAMPOS as $col => $campos) {
        $extra = '';
        foreach ($campos as $c => $t) $extra .= ",\n  `$c` {$tipos[$t]}";
        $idx = $col === 'pedidos' ? ",\n  KEY idx_numero (numeroPedido),\n  KEY idx_status (status),\n  KEY idx_revendedor (revendedorId)" : '';
        $db->exec("CREATE TABLE IF NOT EXISTS `$col` (
  id VARCHAR(64) NOT NULL PRIMARY KEY,
  doc LONGTEXT NOT NULL,
  criado BIGINT NOT NULL DEFAULT 0,
  atualizado BIGINT NOT NULL DEFAULT 0,
  versao BIGINT NOT NULL DEFAULT 0,
  apagado TINYINT NOT NULL DEFAULT 0$extra,
  KEY idx_versao (versao)$idx
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    $db->exec("CREATE TABLE IF NOT EXISTS crm_versao (k TINYINT NOT NULL PRIMARY KEY, v BIGINT NOT NULL) ENGINE=InnoDB");
    $db->exec("INSERT IGNORE INTO crm_versao (k, v) VALUES (1, 0)");
    $db->exec("CREATE TABLE IF NOT EXISTS crm_usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(80) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  senha_hash VARCHAR(255) NULL,
  papel VARCHAR(20) NOT NULL DEFAULT 'dono',
  whats VARCHAR(30) NULL,
  pix VARCHAR(160) NULL,
  pix_tipo VARCHAR(20) NULL,
  pix_titular VARCHAR(120) NULL,
  cidade VARCHAR(80) NULL,
  comissao DOUBLE NULL,
  ativo TINYINT NOT NULL DEFAULT 1,
  token_hash CHAR(64) NULL,
  token_expira INT NULL,
  criado INT NOT NULL,
  ultimo_login INT NULL,
  ultimo_uso INT NULL,
  app_instalado INT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->exec("CREATE TABLE IF NOT EXISTS crm_sessoes (
  token_hash CHAR(64) NOT NULL PRIMARY KEY,
  usuario_id INT NOT NULL,
  csrf CHAR(32) NOT NULL,
  criado INT NOT NULL,
  ultimo INT NOT NULL,
  expira INT NOT NULL,
  agente VARCHAR(200) NULL,
  KEY idx_usuario (usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->exec("CREATE TABLE IF NOT EXISTS crm_tentativas (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  chave CHAR(64) NOT NULL,
  quando INT NOT NULL,
  KEY idx_chave (chave, quando)
) ENGINE=InnoDB");
}

/* importa mantendo os ids. Devolve a contagem por tabela. Não sobrescreve o que já existe. */
function crm_importar(array $dados): array {
    $n = [];
    foreach (CRM_COLECOES as $col) {
        $n[$col] = 0;
        foreach ((array) ($dados[$col] ?? []) as $d) {
            $id = (string) ($d['id'] ?? '');
            if (!crm_id_valido($id) || crm_ler($col, $id)) continue;
            crm_gravar($col, $id, $d);
            $n[$col]++;
        }
    }
    return $n;
}

function crm_contar(): array {
    $n = [];
    foreach (CRM_COLECOES as $col) $n[$col] = (int) crm_pdo()->query("SELECT COUNT(*) FROM `$col` WHERE apagado = 0")->fetchColumn();
    return $n;
}

/* cria o usuário dono (sem senha: ele cria pela tela "Criar ou trocar senha") */
function crm_criar_dono(string $nome, string $email): bool {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
    $st = crm_pdo()->prepare('INSERT IGNORE INTO crm_usuarios (nome, email, papel, ativo, criado) VALUES (?, ?, ?, 1, ?)');
    $st->execute([$nome, mb_strtolower($email), 'dono', time()]);
    return true;
}
