<?php
/* API do CRM. Tudo aqui exige login. */
declare(strict_types=1);
require __DIR__ . '/lib/base.php';

function sair_json(int $code, array $d): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    exit;
}

/* ---------- revendedores (só a equipe da loja mexe aqui) ---------- */
function revendedores_lista(): array {
    $uso = crm_colunas_uso() ? 'ultimo_uso, app_instalado' : 'NULL AS ultimo_uso, NULL AS app_instalado';
    $rs = crm_pdo()->query("SELECT id, nome, email, whats, pix, pix_tipo, pix_titular, cidade, comissao, ativo, (senha_hash IS NOT NULL) AS tem_senha, ultimo_login, $uso
        FROM crm_usuarios WHERE papel = 'revendedor' ORDER BY nome")->fetchAll();
    return array_map(fn($r) => ['id' => (int) $r['id'], 'nome' => $r['nome'], 'email' => $r['email'], 'whats' => (string) $r['whats'],
        'pix' => (string) $r['pix'], 'pixTipo' => (string) $r['pix_tipo'], 'pixTitular' => (string) $r['pix_titular'], 'cidade' => (string) $r['cidade'],
        'cadastroOk' => revendedor_cadastro_ok($r), 'comissao' => $r['comissao'] === null ? CRM_COMISSAO_PADRAO : (float) $r['comissao'],
        'ativo' => (int) $r['ativo'] === 1, 'temSenha' => (int) $r['tem_senha'] === 1,
        'ultimoLogin' => $r['ultimo_login'] ? date('Y-m-d', (int) $r['ultimo_login']) : '',
        'ultimoUso' => ($t = max((int) $r['ultimo_login'], (int) $r['ultimo_uso'])) ? date('Y-m-d', $t) : '',
        'appInstalado' => $r['app_instalado'] ? date('Y-m-d', (int) $r['app_instalado']) : ''], $rs);
}

function revendedor_salvar(array $in): array {
    $id = (int) ($in['id'] ?? 0);
    $nome = trim(preg_replace('~\s+~u', ' ', (string) ($in['nome'] ?? '')));
    $email = mb_strtolower(trim((string) ($in['email'] ?? '')));
    $whats = mb_substr(trim((string) ($in['whats'] ?? '')), 0, 30);
    $pix = mb_substr(trim((string) ($in['pix'] ?? '')), 0, 160);
    $com = is_numeric($in['comissao'] ?? null) ? round((float) $in['comissao'], 2) : CRM_COMISSAO_PADRAO;
    $ativo = !empty($in['ativo']) ? 1 : 0;
    if (mb_strlen($nome) < 2 || mb_strlen($nome) > 80) throw new DomainException('Coloque o nome do revendedor.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) throw new DomainException('Esse e-mail não parece certo.');
    if ($com < 0 || $com > 1000) throw new DomainException('A comissão precisa ficar entre R$ 0 e R$ 1.000 por unidade.');
    $db = crm_pdo();
    try {
        if ($id > 0) {
            $st = $db->prepare("SELECT id FROM crm_usuarios WHERE id = ? AND papel = 'revendedor'");
            $st->execute([$id]);
            if (!$st->fetch()) throw new DomainException('Revendedor não encontrado.');
            $db->prepare("UPDATE crm_usuarios SET nome = ?, email = ?, whats = ?, pix = ?, comissao = ?, ativo = ? WHERE id = ? AND papel = 'revendedor'")
                ->execute([$nome, $email, $whats, $pix, $com, $ativo, $id]);
            if (!$ativo) $db->prepare('DELETE FROM crm_sessoes WHERE usuario_id = ?')->execute([$id]); // desativado sai na hora
        } else {
            $db->prepare("INSERT INTO crm_usuarios (nome, email, papel, ativo, whats, pix, comissao, criado) VALUES (?, ?, 'revendedor', ?, ?, ?, ?, ?)")
                ->execute([$nome, $email, $ativo, $whats, $pix, $com, time()]);
            $id = (int) $db->lastInsertId();
        }
    } catch (PDOException $e) {
        if (($e->errorInfo[0] ?? '') === '23000') throw new DomainException('Esse e-mail já tem acesso ao CRM.');
        throw $e;
    }
    foreach (revendedores_lista() as $r) if ($r['id'] === $id) return $r;
    throw new DomainException('Revendedor não encontrado.');
}

/* manda o e-mail com o link para o revendedor criar a senha (vale 3 dias, uso único) */
/* convite com link de senha (uso único, 3 dias). Por e-mail o servidor envia; por WhatsApp devolve
   a mensagem pronta para o dono mandar do próprio WhatsApp (o site não manda WhatsApp sozinho).
   Gerar um convite novo invalida o link anterior. */
function revendedor_convite(int $id, string $canal = 'email'): array {
    $st = crm_pdo()->prepare("SELECT id, nome, email, whats, comissao, (senha_hash IS NOT NULL) AS tem_senha FROM crm_usuarios WHERE id = ? AND papel = 'revendedor' AND ativo = 1");
    $st->execute([$id]);
    $r = $st->fetch();
    if (!$r) throw new DomainException('Revendedor não encontrado ou desativado.');
    $tel = preg_replace('~\D~', '', (string) $r['whats']);
    if (strlen($tel) > 11 && str_starts_with($tel, '55')) $tel = substr($tel, 2);
    if ($canal === 'whats' && (strlen($tel) < 10 || strlen($tel) > 11)) throw new DomainException('Coloque o WhatsApp do revendedor com DDD (em Editar) para mandar por WhatsApp.');
    if (!crm_limite('convite:' . $id, 5, 3600)) throw new DomainException('Muitos convites seguidos. Espere 1 hora.');
    $tk = bin2hex(random_bytes(32));
    crm_pdo()->prepare('UPDATE crm_usuarios SET token_hash = ?, token_expira = ? WHERE id = ?')->execute([hash('sha256', $tk), time() + 3 * 86400, $id]);
    $url = rtrim((string) (crm_cfg()['url'] ?? 'https://crm.billiebillie.com.br'), '/');
    $link = $url . '/senha.php?t=' . $tk;
    $primeiro = explode(' ', (string) $r['nome'])[0];
    $temSenha = (int) $r['tem_senha'] === 1;
    if ($canal === 'whats') {
        $com = 'R$ ' . number_format($r['comissao'] === null ? CRM_COMISSAO_PADRAO : (float) $r['comissao'], 2, ',', '.');
        $texto = $temSenha
            ? "Oi, $primeiro! Aqui é da Billie Billie. Este é o link para você criar uma senha nova no app de revenda (vale por 3 dias e só funciona uma vez):\n$link\n\nDepois é só entrar por $url com o seu e-mail {$r['email']}."
            : "Oi, $primeiro! Aqui é da Billie Billie. Você agora é nosso revendedor: pelo app você faz os pedidos dos seus clientes e ganha $com por unidade vendida.\n\n"
            . "1. Crie sua senha neste link (vale por 3 dias e só funciona uma vez):\n$link\n\n"
            . "2. Depois entre sempre por $url com o seu e-mail {$r['email']}.\n\n"
            . "3. No app, complete o seu cadastro e coloque a sua chave Pix para receber as comissões.";
        return ['canal' => 'whats', 'whats' => '55' . $tel, 'texto' => $texto];
    }
    require_once dirname(__DIR__) . '/api/lib.php';
    $html = email_layout('Seu acesso de revendedor Billie Billie', $temSenha ? 'Sua senha nova' : 'Bem-vindo à revenda!',
        ($temSenha
            ? '<p style="margin:0 0 14px">Oi, ' . h($primeiro) . '! Use o botão abaixo para criar uma senha nova no app de revenda.</p>'
            : '<p style="margin:0 0 14px">Oi, ' . h($primeiro) . '! Você agora é revendedor da Billie Billie.</p>'
            . '<p style="margin:0 0 14px">No app você faz os pedidos dos seus clientes e acompanha cada etapa. A cada unidade vendida você ganha a sua comissão, que fica liberada quando o cliente paga. Ao entrar, complete o seu cadastro e a sua chave Pix.</p>')
        . '<p style="margin:0 0 18px">' . botao($link, 'Criar minha senha', '#3F0941') . '</p>'
        . '<p style="margin:0 0 8px;font-size:13px;color:#6B4A6D">O link vale por 3 dias e só funciona uma vez. Depois, entre sempre por ' . h($url) . '</p>');
    if (!enviar_email((string) $r['email'], 'Seu acesso de revendedor - Billie Billie', $html,
        "Oi, $primeiro! " . ($temSenha ? 'Crie uma senha nova' : "Você agora é revendedor da Billie Billie.\nCrie sua senha") . " por este link (vale 3 dias, uso único):\n$link\n\nDepois, entre sempre por $url"))
        throw new DomainException('Não consegui enviar o e-mail agora. Tente de novo.');
    return ['canal' => 'email'];
}

crm_headers();
if (!crm_https() && empty(crm_cfg()['dev'])) sair_json(403, ['erro' => 'Use HTTPS.', 'code' => 'https']);
try {
    $u = crm_usuario();
} catch (Throwable $e) {
    sair_json(503, ['erro' => 'Banco indisponível.', 'code' => 'unavailable']);
}
if (!$u) sair_json(401, ['erro' => 'Entre de novo.', 'code' => 'unauthenticated']);
// proteção contra outro site usando a sessão: só aceita com o token da página
if (!hash_equals($u['csrf'], (string) ($_SERVER['HTTP_X_CSRF'] ?? ''))) sair_json(403, ['erro' => 'Recarregue a página.', 'code' => 'csrf']);
// revendedor não usa esta API (ele tem a revenda-api.php, que só mostra os pedidos dele)
if (crm_eh_revendedor($u)) sair_json(403, ['erro' => 'Sem acesso.', 'code' => 'forbidden']);

$acao = (string) ($_GET['acao'] ?? '');
try {
    if ($acao === 'sync' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        // devolve o que mudou desde a versão "since" (0 = tudo)
        $since = max(0, (int) ($_GET['since'] ?? 0));
        $db = crm_pdo();
        $versao = (int) $db->query('SELECT v FROM crm_versao WHERE k = 1')->fetchColumn();
        $docs = [];
        foreach (CRM_COLECOES as $col) {
            $st = $since === 0
                ? $db->prepare("SELECT id, doc, apagado FROM `$col` WHERE apagado = 0 AND versao <= ?")
                : $db->prepare("SELECT id, doc, apagado FROM `$col` WHERE versao > ? AND versao <= ?");
            $st->execute($since === 0 ? [$versao] : [$since, $versao]);
            foreach ($st as $r) $docs[] = ['col' => $col, 'id' => $r['id'], 'apagado' => (int) $r['apagado'] === 1,
                'doc' => (int) $r['apagado'] === 1 ? null : json_decode($r['doc'], true)];
        }
        sair_json(200, ['versao' => $versao, 'docs' => $docs]);
    }
    if ($acao === 'revendedores' && $_SERVER['REQUEST_METHOD'] === 'GET') sair_json(200, ['revendedores' => revendedores_lista()]);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') sair_json(405, ['erro' => 'Método inválido.']);
    $in = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($in)) sair_json(400, ['erro' => 'Pedido inválido.']);
    if ($acao === 'revendedor') sair_json(200, ['ok' => true, 'revendedor' => revendedor_salvar($in)]);
    if ($acao === 'convite') sair_json(200, ['ok' => true] + revendedor_convite((int) ($in['id'] ?? 0), ($in['canal'] ?? '') === 'whats' ? 'whats' : 'email'));
    $col = (string) ($in['col'] ?? '');
    $id = (string) ($in['id'] ?? '');
    if ($acao === 'set') {
        if (!is_array($in['doc'] ?? null) || array_is_list($in['doc']) && $in['doc'] !== []) sair_json(400, ['erro' => 'Documento inválido.']);
        $v = crm_gravar($col, $id, $in['doc']);
        sair_json(200, ['ok' => true, 'id' => $id, 'versao' => $v]);
    }
    if ($acao === 'delete') {
        $v = crm_apagar($col, $id);
        sair_json(200, ['ok' => true, 'versao' => $v]);
    }
    sair_json(400, ['erro' => 'Ação inválida.']);
} catch (DomainException $e) {
    sair_json(422, ['erro' => $e->getMessage()]);
} catch (LengthException $e) {
    sair_json(413, ['erro' => 'Banco cheio para este registro.', 'code' => 'quota_exceeded']);
} catch (InvalidArgumentException $e) {
    sair_json(400, ['erro' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('CRM api: ' . $e->getMessage());
    sair_json(500, ['erro' => 'Não consegui salvar agora.']);
}
