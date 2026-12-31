<?php
/* Instalação única do CRM (apagar logo depois de usar).
   Cria as tabelas, importa billie-privado/crm-dados.json mantendo os ids e cria o usuário dono
   com o e-mail de aviso da loja (sem senha: ele cria em "Criar ou trocar a senha"). */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!hash_equals('__CHAVE__', (string) ($_GET['k'] ?? ''))) { http_response_code(404); exit; }
require dirname(__DIR__) . '/crm/lib/esquema.php';
try {
    $db = crm_pdo();
    crm_criar_tabelas($db);
    $arq = crm_privado_dir() . '/crm-dados.json';
    $dados = is_file($arq) ? json_decode((string) file_get_contents($arq), true) : null;
    $import = is_array($dados) ? crm_importar($dados) : 'sem arquivo';
    $site = (array) (include crm_privado_dir() . '/config.php');
    $dono = crm_criar_dono('Washington', (string) ($site['email_aviso'] ?? ''));
    $usuarios = (int) $db->query('SELECT COUNT(*) FROM crm_usuarios')->fetchColumn();
    $semSenha = (int) $db->query('SELECT COUNT(*) FROM crm_usuarios WHERE senha_hash IS NULL')->fetchColumn();
    $tabelas = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode(['ok' => true, 'importados_agora' => $import, 'no_banco' => crm_contar(), 'tabelas' => $tabelas,
        'dono_criado' => $dono, 'usuarios' => $usuarios, 'usuarios_sem_senha' => $semSenha,
        'servidor' => $db->query('SELECT VERSION()')->fetchColumn()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'erro' => $e->getMessage()]);
}
