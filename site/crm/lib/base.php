<?php
/*
 * CRM Billie Billie — base comum (banco, sessão, login, segurança).
 * Nenhuma senha ou chave fica aqui: elas ficam no arquivo privado, fora da pasta pública:
 *   domains/billiebillie.com.br/billie-privado/crm-config.php
 */
declare(strict_types=1);
date_default_timezone_set('America/Sao_Paulo');

const CRM_COLECOES = ['insumos', 'canecas', 'modelos', 'pedidos'];
const CRM_COOKIE = 'crm_sessao';
const CRM_SESSAO_DIAS = 14;        // login vale até 14 dias...
const CRM_SESSAO_OCIOSA = 3 * 86400; // ...mas cai depois de 3 dias sem uso
const CRM_DOC_MAX = 512 * 1024;    // tamanho máximo de um documento (bytes)

/* Campos de cada tabela (vêm do briefing). t = texto curto, x = texto longo, n = número.
   O documento inteiro também é guardado em "doc" (JSON), para o CRM ler exatamente o que gravou. */
const CRM_CAMPOS = [
    'insumos' => ['nome' => 't', 'cat' => 't', 'un' => 't', 'preco' => 'n', 'qtd' => 'n', 'custoUnit' => 'n', 'min' => 'n',
        'perdido' => 'n', 'forn' => 't', 'data' => 't', 'obs' => 'x'],
    'modelos' => ['nome' => 't', 'venda' => 'n', 'custo' => 'n', 'perfil' => 't', 'impressora' => 't', 'config' => 't',
        'temp' => 'n', 'tempo' => 'n', 'pressao' => 't', 'obs' => 'x'],
    'canecas' => ['nome' => 't', 'data' => 't', 'tipo' => 't', 'cliente' => 't', 'qtd' => 'n', 'venda' => 'n', 'resultado' => 't',
        'perdaImp' => 'n', 'perdaQuebra' => 'n', 'perdaOutro' => 'n', 'perdas' => 'n', 'perfil' => 't', 'impressora' => 't',
        'config' => 't', 'temp' => 'n', 'tempo' => 'n', 'pressao' => 't', 'outros' => 'n', 'outrosDesc' => 't', 'obs' => 'x',
        'modeloId' => 't', 'modeloNome' => 't', 'pedidoId' => 't', 'total' => 'n', 'custoPorCaneca' => 'n', 'receita' => 'n'],
    'pedidos' => ['cliente' => 't', 'whats' => 't', 'arte' => 't', 'modeloId' => 't', 'modeloNome' => 't', 'qtd' => 'n',
        'preco' => 'n', 'total' => 'n', 'tipo' => 't', 'prazo' => 't', 'origem' => 't', 'status' => 't', 'pago' => 'n',
        'obs' => 'x', 'data' => 't', 'loteId' => 't', 'entregue' => 't', 'email' => 't', 'endereco' => 'x', 'cep' => 't',
        'pagamento' => 't', 'numeroPedido' => 't', 'revendedorId' => 't', 'comissao' => 'n'],
];

const CRM_COMISSAO_PADRAO = 10.0; // revenda: R$ por unidade vendida, se o cadastro não disser outro valor

function crm_privado_dir(): string {
    // sobe a partir desta pasta até achar billie-privado (fica ao lado do public_html)
    $d = __DIR__;
    for ($i = 0; $i < 6; $i++) {
        $d = dirname($d);
        if (is_dir($d . '/billie-privado')) return $d . '/billie-privado';
    }
    throw new RuntimeException('Pasta privada não encontrada.');
}

function crm_cfg(): array {
    static $c = null;
    if ($c === null) {
        $f = crm_privado_dir() . '/crm-config.php';
        $c = is_file($f) ? (array) (include $f) : [];
    }
    return $c;
}

function crm_pdo(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = crm_cfg();
    if (empty($c['db_name'])) throw new RuntimeException('Banco do CRM não configurado.');
    $pdo = new PDO('mysql:host=' . ($c['db_host'] ?? 'localhost') . ';dbname=' . $c['db_name'] . ';charset=utf8mb4',
        (string) $c['db_user'], (string) $c['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    $pdo->exec("SET time_zone = '-03:00'");
    return $pdo;
}

function crm_agora_ms(): int { return (int) floor(microtime(true) * 1000); }

/* ---------- Gravação de documentos (usada pela API do CRM e pelo checkout do site) ---------- */

/* número de versão crescente: cada gravação ganha um número maior, e o CRM busca só o que mudou */
function crm_proxima_versao(PDO $db): int {
    $db->exec('UPDATE crm_versao SET v = LAST_INSERT_ID(v + 1) WHERE k = 1');
    return (int) $db->query('SELECT LAST_INSERT_ID()')->fetchColumn();
}

function crm_id_valido(string $id): bool { return (bool) preg_match('~^[A-Za-z0-9_-]{1,64}$~', $id); }

function crm_colunas(string $col, array $doc): array {
    $out = [];
    foreach (CRM_CAMPOS[$col] as $campo => $tipo) {
        $v = $doc[$campo] ?? null;
        if ($tipo === 'n') $out[$campo] = is_numeric($v) ? (float) $v : null;
        elseif (is_scalar($v)) $out[$campo] = $tipo === 't' ? mb_substr((string) $v, 0, 255) : (string) $v;
        else $out[$campo] = null;
    }
    return $out;
}

/* grava o documento inteiro (cria ou substitui pelo id). Devolve a versão. */
function crm_gravar(string $col, string $id, array $doc): int {
    if (!in_array($col, CRM_COLECOES, true)) throw new InvalidArgumentException('Coleção inválida.');
    if (!crm_id_valido($id)) throw new InvalidArgumentException('Id inválido.');
    unset($doc['id']);
    $json = json_encode($doc, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    if ($json === false) throw new InvalidArgumentException('Documento inválido.');
    if (strlen($json) > CRM_DOC_MAX) throw new LengthException('Documento grande demais.');
    $cols = crm_colunas($col, $doc);
    $db = crm_pdo();
    $db->beginTransaction();
    try {
        $v = crm_proxima_versao($db);
        $nomes = array_keys($cols);
        $sql = "INSERT INTO `$col` (id, doc, criado, atualizado, versao, apagado, `" . implode('`, `', $nomes) . "`)
                VALUES (?, ?, ?, ?, ?, 0, " . implode(', ', array_fill(0, count($nomes), '?')) . ")
                ON DUPLICATE KEY UPDATE doc = VALUES(doc), criado = VALUES(criado), atualizado = VALUES(atualizado),
                versao = VALUES(versao), apagado = 0, " . implode(', ', array_map(fn($n) => "`$n` = VALUES(`$n`)", $nomes));
        $agora = crm_agora_ms();
        $db->prepare($sql)->execute(array_merge([$id, $json, (int) ($doc['criado'] ?? $agora), (int) ($doc['atualizado'] ?? $agora), $v], array_values($cols)));
        $db->commit();
        return $v;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

/* exclui (marca como apagado, para os outros aparelhos também saberem). Devolve a versão. */
function crm_apagar(string $col, string $id): int {
    if (!in_array($col, CRM_COLECOES, true)) throw new InvalidArgumentException('Coleção inválida.');
    if (!crm_id_valido($id)) throw new InvalidArgumentException('Id inválido.');
    $db = crm_pdo();
    $db->beginTransaction();
    try {
        $v = crm_proxima_versao($db);
        $db->prepare("UPDATE `$col` SET apagado = 1, versao = ?, atualizado = ? WHERE id = ?")->execute([$v, crm_agora_ms(), $id]);
        $db->commit();
        return $v;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

function crm_ler(string $col, string $id): ?array {
    if (!in_array($col, CRM_COLECOES, true) || !crm_id_valido($id)) return null;
    $st = crm_pdo()->prepare("SELECT doc FROM `$col` WHERE id = ? AND apagado = 0");
    $st->execute([$id]);
    $j = $st->fetchColumn();
    return $j === false ? null : (array) json_decode((string) $j, true);
}

/* ---------- Limite de tentativas (login, troca de senha, pedidos do site) ---------- */
function crm_ip(): string { return (string) ($_SERVER['REMOTE_ADDR'] ?? '0'); }

/* devolve true se ainda pode; registra a tentativa quando $registrar */
function crm_limite(string $chave, int $max, int $janela_s, bool $registrar = true): bool {
    $db = crm_pdo();
    $h = hash('sha256', $chave);
    $desde = time() - $janela_s;
    if (random_int(1, 50) === 1) $db->prepare('DELETE FROM crm_tentativas WHERE quando < ?')->execute([time() - 86400]);
    $st = $db->prepare('SELECT COUNT(*) FROM crm_tentativas WHERE chave = ? AND quando >= ?');
    $st->execute([$h, $desde]);
    $n = (int) $st->fetchColumn();
    if ($n >= $max) return false;
    if ($registrar) $db->prepare('INSERT INTO crm_tentativas (chave, quando) VALUES (?, ?)')->execute([$h, time()]);
    return true;
}
function crm_limite_limpar(string $chave): void {
    crm_pdo()->prepare('DELETE FROM crm_tentativas WHERE chave = ?')->execute([hash('sha256', $chave)]);
}

/* ---------- Sessão (cookie seguro + tabela no banco) ---------- */
function crm_https(): bool {
    return ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
        || ($_SERVER['SERVER_PORT'] ?? '') === '443';
}

function crm_headers(): void {
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store, private');
    header('X-Robots-Tag: noindex, nofollow');
    if (crm_https()) header('Strict-Transport-Security: max-age=31536000');
}

/* produção: só HTTPS. (O teste local usa "dev" => true no config privado.) */
function crm_exigir_https(): void {
    if (crm_https() || !empty(crm_cfg()['dev'])) return;
    $host = parse_url((string) (crm_cfg()['url'] ?? ''), PHP_URL_HOST) ?: ($_SERVER['HTTP_HOST'] ?? '');
    header('Location: https://' . $host . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    exit;
}

function crm_cookie(string $valor, int $expira): void {
    setcookie(CRM_COOKIE, $valor, [
        'expires' => $expira, 'path' => '/', 'secure' => empty(crm_cfg()['dev']),
        'httponly' => true, 'samesite' => 'Strict',
    ]);
}

function crm_criar_sessao(int $usuario_id): void {
    $tk = bin2hex(random_bytes(32));
    $csrf = bin2hex(random_bytes(16));
    $agora = time();
    crm_pdo()->prepare('INSERT INTO crm_sessoes (token_hash, usuario_id, csrf, criado, ultimo, expira, agente) VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([hash('sha256', $tk), $usuario_id, $csrf, $agora, $agora, $agora + CRM_SESSAO_DIAS * 86400,
            mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200)]);
    crm_pdo()->prepare('UPDATE crm_usuarios SET ultimo_login = ? WHERE id = ?')->execute([$agora, $usuario_id]);
    crm_cookie($tk, $agora + CRM_SESSAO_DIAS * 86400);
}

/* devolve ['id','nome','email','csrf'] do usuário logado, ou null */
function crm_usuario(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $tk = (string) ($_COOKIE[CRM_COOKIE] ?? '');
    if (!preg_match('~^[a-f0-9]{64}$~', $tk)) return $u = null;
    $st = crm_pdo()->prepare('SELECT s.token_hash, s.csrf, s.ultimo, s.expira, u.id, u.nome, u.email, u.papel
        FROM crm_sessoes s JOIN crm_usuarios u ON u.id = s.usuario_id WHERE s.token_hash = ? AND u.ativo = 1');
    $st->execute([hash('sha256', $tk)]);
    $r = $st->fetch();
    $agora = time();
    if (!$r || $r['expira'] < $agora || $r['ultimo'] < $agora - CRM_SESSAO_OCIOSA) {
        if ($r) crm_pdo()->prepare('DELETE FROM crm_sessoes WHERE token_hash = ?')->execute([$r['token_hash']]);
        return $u = null;
    }
    if ($r['ultimo'] < $agora - 300) crm_pdo()->prepare('UPDATE crm_sessoes SET ultimo = ? WHERE token_hash = ?')->execute([$agora, $r['token_hash']]);
    return $u = ['id' => (int) $r['id'], 'nome' => $r['nome'], 'email' => $r['email'], 'csrf' => $r['csrf'], 'papel' => (string) $r['papel']];
}

/* revendedor só entra na área de revenda; nunca vê o CRM (custos, lucro, clientes da loja) */
/* cadastro completo = dá para pagar a comissão: WhatsApp, cidade e Pix com tipo e titular */
function revendedor_cadastro_ok(array $r): bool {
    foreach (['whats', 'cidade', 'pix', 'pix_tipo', 'pix_titular'] as $c) if (trim((string) ($r[$c] ?? '')) === '') return false;
    return true;
}

/* último uso do app e se ele abre pelo ícone da tela inicial (colunas criadas na primeira vez) */
function crm_colunas_uso(): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        $db = crm_pdo();
        if (!$db->query("SHOW COLUMNS FROM crm_usuarios LIKE 'app_instalado'")->fetch())
            $db->exec('ALTER TABLE crm_usuarios ADD COLUMN ultimo_uso INT NULL, ADD COLUMN app_instalado INT NULL');
        return $ok = true;
    } catch (Throwable $e) { return $ok = false; }
}

function revendedor_marcar_uso(int $id, bool $tela_inicial): void {
    if (!crm_colunas_uso()) return;
    try {
        $agora = time();
        crm_pdo()->prepare('UPDATE crm_usuarios SET ultimo_uso = ?' . ($tela_inicial ? ', app_instalado = ?' : '') . ' WHERE id = ?')
            ->execute($tela_inicial ? [$agora, $agora, $id] : [$agora, $id]);
    } catch (Throwable $e) { /* não atrapalha o app */ }
}

function crm_eh_revendedor(?array $u): bool { return $u !== null && ($u['papel'] ?? '') === 'revendedor'; }

function crm_sair(): void {
    $tk = (string) ($_COOKIE[CRM_COOKIE] ?? '');
    if ($tk !== '') crm_pdo()->prepare('DELETE FROM crm_sessoes WHERE token_hash = ?')->execute([hash('sha256', $tk)]);
    crm_cookie('', time() - 3600);
}

/* página: sem login vai para a tela de entrar */
function crm_exigir_login(): array {
    $u = crm_usuario();
    if (!$u) { header('Location: login.php', true, 302); exit; }
    return $u;
}

/* CSRF dos formulários de login e senha (antes de existir sessão): cookie + campo escondido */
function crm_form_token(): string {
    $t = (string) ($_COOKIE['crm_form'] ?? '');
    if (!preg_match('~^[a-f0-9]{32}$~', $t)) {
        $t = bin2hex(random_bytes(16));
        setcookie('crm_form', $t, ['expires' => 0, 'path' => '/', 'secure' => empty(crm_cfg()['dev']), 'httponly' => true, 'samesite' => 'Strict']);
        $_COOKIE['crm_form'] = $t;
    }
    return $t;
}
function crm_form_ok(): bool {
    $c = (string) ($_COOKIE['crm_form'] ?? '');
    return $c !== '' && hash_equals($c, (string) ($_POST['f'] ?? ''));
}

function h($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
