<?php
/*
 * E-mails da loja (Billie Billie): aviso de pedido pago para a loja, confirmação e envio para o cliente.
 * Configuração opcional no config privado (billie-privado/config.php):
 *   'email_remetente' => 'contato@billiebillie.com.br'  (precisa existir como caixa de e-mail do domínio)
 *   'email_responder' => endereço que recebe as respostas dos clientes (padrão: o remetente)
 *   'email_aviso'     => endereço da loja que recebe o aviso de pedido pago
 */
declare(strict_types=1);

const WHATS_LOJA = '5543991914271';

function email_remetente(): string {
    $e = (string) (cfg_privada()['email_remetente'] ?? '');
    return filter_var($e, FILTER_VALIDATE_EMAIL) ? $e : 'contato@billiebillie.com.br';
}

/* Envia um e-mail com versão HTML e texto puro. Devolve true se o servidor aceitou. */
function enviar_email(string $para, string $assunto, string $html, string $texto, string $responder = ''): bool {
    if (!filter_var($para, FILTER_VALIDATE_EMAIL)) return false;
    $de = email_remetente();
    $resp = (string) (cfg_privada()['email_responder'] ?? '');
    if ($responder !== '') $resp = $responder;
    if (!filter_var($resp, FILTER_VALIDATE_EMAIL)) $resp = $de;
    $b = 'bb' . bin2hex(random_bytes(12));
    $h = [
        'MIME-Version: 1.0',
        'From: ' . mb_encode_mimeheader('Billie Billie', 'UTF-8', 'B') . " <$de>",
        "Reply-To: $resp",
        "Content-Type: multipart/alternative; boundary=\"$b\"",
        'X-Mailer: BillieBillie',
    ];
    $corpo = "--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($texto))
        . "--$b\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($html)) . "--$b--\r\n";
    error_clear_last();
    $ok = @mail($para, mb_encode_mimeheader($assunto, 'UTF-8', 'B'), $corpo, implode("\r\n", $h), '-f' . $de);
    $err = $ok ? '' : (string) (error_get_last()['message'] ?? '');
    // registro privado (fora do public_html): data, destino mascarado, assunto, resultado
    $mask = preg_replace('~^(.).*(@.*)$~', '$1***$2', $para);
    @file_put_contents(privado_dir() . '/emails.log',
        date('c') . "\t" . ($ok ? 'OK' : 'FALHOU') . "\t$mask\t$assunto\t" . strlen($corpo) . "b\t$err\n", FILE_APPEND | LOCK_EX);
    return $ok;
}

/* ---------- Pedaços comuns ---------- */
function e_h($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function primeiro_nome(array $p): string { return explode(' ', trim((string) ($p['cliente']['nome'] ?? '')))[0] ?: 'tudo bem'; }
function link_whats(string $msg): string { return 'https://wa.me/' . WHATS_LOJA . '?text=' . rawurlencode($msg); }

function email_layout(string $preview, string $titulo, string $miolo): string {
    $site = SITE_URL;
    return '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e_h($titulo) . '</title></head>'
    . '<body style="margin:0;padding:0;background:#F8F4F8;font-family:Arial,Helvetica,sans-serif;color:#3F0941">'
    . '<span style="display:none;max-height:0;overflow:hidden;opacity:0">' . e_h($preview) . '</span>'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F8F4F8"><tr><td align="center" style="padding:24px 12px">'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:20px;overflow:hidden">'
    . '<tr><td style="background:#FEE33F;padding:22px 28px"><a href="' . $site . '" style="text-decoration:none;color:#3F0941">'
    . '<img src="' . $site . '/assets/billiebillie-avatar-instagram.png" width="56" height="56" alt="Billie Billie" style="vertical-align:middle;border-radius:50%;margin-right:12px">'
    . '<span style="font-size:20px;font-weight:bold;vertical-align:middle">Billie Billie</span></a></td></tr>'
    . '<tr><td style="padding:28px">' . '<h1 style="margin:0 0 14px;font-size:24px;line-height:1.25;color:#3F0941">' . e_h($titulo) . '</h1>' . $miolo . '</td></tr>'
    . '<tr><td style="background:#3F0941;color:#FEE33F;padding:18px 28px;font-size:13px;line-height:1.5">'
    . 'Billie Billie Personalizados · Londrina (PR)<br><a href="' . $site . '" style="color:#FEE33F">billiebillie.com.br</a> · '
    . '<a href="https://www.instagram.com/billiebillie.br/" style="color:#FEE33F">@billiebillie.br</a> · WhatsApp (43) 99191-4271</td></tr>'
    . '</table></td></tr></table></body></html>';
}

/* como chamar o que foi comprado: caneca (fem.), squeeze ou pedido (masc.) */
function g_item(array $p): array {
    $t = array_values(array_unique(array_map(fn($i) => $i['tipo'] ?? 'Caneca', $p['itens'])));
    if ($t === ['Caneca']) return ['o' => 'a', 'seu' => 'sua', 'n' => 'caneca', 'a' => 'a', 'ele' => 'ela'];
    $n = count($t) === 1 ? mb_strtolower($t[0]) : 'pedido';
    return ['o' => 'o', 'seu' => 'seu', 'n' => $n, 'a' => 'o', 'ele' => 'ele'];
}
function itens_html(array $p): string {
    $l = '';
    foreach ($p['itens'] as $i) {
        $nome = (int) $i['qtd'] . 'x ' . e_h(($i['tipo'] ?? 'Caneca') . ' ' . $i['nome']);
        $per = isset($i['personalizacao']) ? '<br><span style="color:#6B4A6D;font-size:14px">' . e_h($i['perso']) . ': <b style="color:#3F0941">' . e_h($i['personalizacao']) . '</b></span>' : '';
        $l .= '<tr><td style="padding:10px 0;border-bottom:1px solid #F0E6F0;font-size:15px">' . $nome . $per . '</td>'
            . '<td align="right" style="padding:10px 0;border-bottom:1px solid #F0E6F0;font-size:15px;white-space:nowrap">' . brl($i['unit'] * $i['qtd']) . '</td></tr>';
    }
    $e = $p['entrega'];
    $l .= '<tr><td style="padding:10px 0;font-size:15px">' . e_h($e['nome']) . '</td><td align="right" style="padding:10px 0;font-size:15px">' . ((float) $e['valor'] > 0 ? brl((float) $e['valor']) : 'grátis') . '</td></tr>'
        . '<tr><td style="padding:10px 0;font-size:17px;font-weight:bold">Total (' . ($p['metodo'] === 'pix' ? 'Pix' : 'cartão') . ')</td><td align="right" style="padding:10px 0;font-size:17px;font-weight:bold">' . brl((float) $p['total']) . '</td></tr>';
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:8px 0 18px">' . $l . '</table>';
}
function itens_texto(array $p): string {
    $l = [];
    foreach ($p['itens'] as $i) $l[] = "- {$i['qtd']}x " . ($i['tipo'] ?? 'Caneca') . " {$i['nome']} " . brl($i['unit'] * $i['qtd']) . (isset($i['personalizacao']) ? "\n  {$i['perso']}: {$i['personalizacao']}" : '');
    $e = $p['entrega'];
    $l[] = "- {$e['nome']}: " . ((float) $e['valor'] > 0 ? brl((float) $e['valor']) : 'grátis');
    $l[] = 'Total (' . ($p['metodo'] === 'pix' ? 'Pix' : 'cartão') . '): ' . brl((float) $p['total']);
    return implode("\n", $l);
}
function endereco_texto(array $e): string {
    return trim("{$e['rua']}, {$e['numero']}" . ($e['compl'] ? " {$e['compl']}" : '') . " - {$e['bairro']} - {$e['cidade']}/{$e['uf']} - CEP " . substr($e['cep'], 0, 5) . '-' . substr($e['cep'], 5));
}
function botao(string $url, string $txt, string $cor = '#FC4436'): string {
    return '<a href="' . e_h($url) . '" style="display:inline-block;background:' . $cor . ';color:#ffffff;text-decoration:none;font-weight:bold;font-size:16px;padding:14px 24px;border-radius:999px">' . e_h($txt) . '</a>';
}
function caixa(string $html): string {
    return '<div style="background:#F8F4F8;border-radius:14px;padding:14px 16px;margin:0 0 18px;font-size:15px;line-height:1.5">' . $html . '</div>';
}

/* ---------- 1) Confirmação para o cliente (pagamento aprovado) ---------- */
function email_cliente_pago(array $p): bool {
    $e = $p['entrega'];
    $perso = array_values(array_filter($p['itens'], fn($i) => isset($i['personalizacao'])));
    $ret = $e['tipo'] === 'retirada';
    $entregaH = $ret
        ? '<b>Retirada em Londrina.</b> Vamos combinar pelo WhatsApp o local e o horário para você buscar.'
        : '<b>Entrega:</b> ' . e_h($e['nome']) . '<br>' . e_h(endereco_texto($e));
    $persoH = $perso ? caixa('<b>Personalização:</b> vamos imprimir o nome exatamente como você escreveu ('
        . implode(', ', array_map(fn($i) => '“' . e_h($i['personalizacao']) . '”', $perso))
        . '). Se precisar corrigir alguma letra, responda este e-mail ou chame no WhatsApp o quanto antes.') : '';
    $g = g_item($p);
    $prox = $ret ? "Assim que estiver pront{$g['a']}, avisamos você para retirar." : "Assim que {$g['ele']} for postad{$g['a']}, você recebe outro e-mail com o código de rastreio.";
    $estampa = "{$g['o']} {$g['seu']} {$g['n']} é estampad{$g['a']} por nós em até 1 dia útil.";
    $miolo = '<p style="margin:0 0 16px;font-size:16px;line-height:1.5">Oi, ' . e_h(primeiro_nome($p)) . '! Recebemos o seu pagamento e o seu pedido já está com a gente. 💛</p>'
        . caixa('Pedido <b>' . e_h($p['id']) . '</b>')
        . itens_html($p)
        . caixa($entregaH) . $persoH
        . '<p style="margin:0 0 18px;font-size:15px;line-height:1.5"><b>Próximos passos:</b> ' . e_h($estampa . ' ' . $prox) . '</p>'
        . '<p style="margin:0 0 6px">' . botao(link_whats("Oi, Billie Billie! Sobre o meu pedido {$p['id']}:"), 'Falar no WhatsApp', '#3F0941') . '</p>';
    $html = email_layout("Pedido {$p['id']} confirmado", 'Pedido confirmado!', $miolo);
    $texto = "Oi, " . primeiro_nome($p) . "! Recebemos o seu pagamento e o seu pedido já está com a gente.\n\nPedido {$p['id']}\n\n" . itens_texto($p) . "\n\n"
        . ($ret ? "Retirada em Londrina: vamos combinar pelo WhatsApp o local e o horário." : "Entrega: {$e['nome']}\n" . endereco_texto($e))
        . ($perso ? "\n\nPersonalização: vamos imprimir o nome exatamente como você escreveu (" . implode(', ', array_map(fn($i) => $i['personalizacao'], $perso)) . "). Se precisar corrigir, responda este e-mail ou chame no WhatsApp." : '')
        . "\n\nPróximos passos: $estampa $prox\n\nWhatsApp: (43) 99191-4271\nBillie Billie · billiebillie.com.br";
    return enviar_email((string) $p['cliente']['email'], "Pedido {$p['id']} confirmado - Billie Billie", $html, $texto);
}

/* ---------- 2) Envio / pronto para retirar ---------- */
function link_rastreio(string $codigo): string {
    return preg_match('~^[A-Z]{2}\d{9}[A-Z]{2}$~', $codigo) ? 'https://rastreamento.correios.com.br/app/index.php?objetos=' . $codigo : '';
}
function email_cliente_enviado(array $p): bool {
    $e = $p['entrega']; $cod = (string) ($p['envio']['codigo'] ?? ''); $ret = $e['tipo'] === 'retirada'; $local = $e['tipo'] === 'local';
    $g = g_item($p); $sua = "{$g['seu']} {$g['n']}"; $Asua = mb_strtoupper($g['o']) . " $sua"; $Sua = ucfirst($sua); $a = $g['a'];
    if ($ret) {
        $tit = "$Sua está pront$a!"; $assunto = "Pedido {$p['id']} pronto para retirar - Billie Billie";
        $msgH = "$Asua está pront$a e embalad$a. Chama a gente no WhatsApp para combinar o melhor horário para retirar em Londrina.";
        $msgT = $msgH;
    } elseif ($local) {
        $tit = "$Sua saiu para entrega!"; $assunto = "Pedido {$p['id']} saiu para entrega - Billie Billie";
        $msgH = "$Asua já está a caminho do endereço abaixo. Se precisar combinar algo sobre a entrega, chama no WhatsApp.";
        $msgT = $msgH;
    } else {
        $tit = "$Sua foi enviad$a!"; $assunto = "Pedido {$p['id']} enviado - código de rastreio - Billie Billie";
        $msgH = "$Asua já foi postad$a nos Correios (" . e_h($e['nome']) . '). Acompanhe pelo código abaixo. O rastreio pode levar algumas horas para aparecer no site dos Correios.';
        $msgT = "$Asua já foi postad$a nos Correios ({$e['nome']}). O rastreio pode levar algumas horas para aparecer no site dos Correios.";
    }
    $link = link_rastreio($cod);
    $codH = $cod !== '' ? caixa('Código de rastreio: <b style="font-size:18px;letter-spacing:1px">' . e_h($cod) . '</b>') . ($link ? '<p style="margin:0 0 18px">' . botao($link, 'Rastrear nos Correios') . '</p>' : '') : '';
    $miolo = '<p style="margin:0 0 16px;font-size:16px;line-height:1.5">Oi, ' . e_h(primeiro_nome($p)) . '! ' . $msgH . '</p>'
        . $codH . caixa('Pedido <b>' . e_h($p['id']) . '</b>' . ($ret ? '' : '<br>' . e_h(endereco_texto($e))))
        . itens_html($p)
        . '<p style="margin:0 0 18px;font-size:15px;line-height:1.5">' . ($ret ? "Quando pegar {$g['o']} $sua, conta" : "Quando {$g['o']} {$g['n']} chegar, conta") . ' pra gente o que achou e marca o <b>@billiebillie.br</b> no Instagram. 💛</p>'
        . '<p style="margin:0 0 6px">' . botao(link_whats("Oi, Billie Billie! Sobre o meu pedido {$p['id']}:"), 'Falar no WhatsApp', '#3F0941') . '</p>';
    $html = email_layout($tit, $tit, $miolo);
    $texto = "Oi, " . primeiro_nome($p) . "! $msgT\n\n" . ($cod !== '' ? "Código de rastreio: $cod\n" . ($link ? "Rastrear: $link\n" : '') . "\n" : '')
        . "Pedido {$p['id']}\n" . ($ret ? '' : endereco_texto($e) . "\n") . "\n" . itens_texto($p)
        . "\n\nWhatsApp: (43) 99191-4271\nBillie Billie · billiebillie.com.br";
    return enviar_email((string) $p['cliente']['email'], $assunto, $html, $texto);
}
/* Mensagem pronta para mandar pelo WhatsApp ao cliente */
function whats_envio_cliente(array $p): string {
    $e = $p['entrega']; $cod = (string) ($p['envio']['codigo'] ?? '');
    $g = g_item($p); $Asua = mb_strtoupper($g['o']) . " {$g['seu']} {$g['n']}"; $a = $g['a'];
    if ($e['tipo'] === 'retirada') $m = "Oi, " . primeiro_nome($p) . "! Aqui é da Billie Billie 💛 $Asua (pedido {$p['id']}) está pront$a! Qual o melhor horário para você retirar?";
    elseif ($e['tipo'] === 'local') $m = "Oi, " . primeiro_nome($p) . "! Aqui é da Billie Billie 💛 $Asua (pedido {$p['id']}) saiu para entrega hoje.";
    else $m = "Oi, " . primeiro_nome($p) . "! Aqui é da Billie Billie 💛 $Asua (pedido {$p['id']}) foi enviad$a pelos Correios." . ($cod ? " Código de rastreio: $cod" . (link_rastreio($cod) ? "\n" . link_rastreio($cod) : '') : '');
    return 'https://wa.me/55' . preg_replace('~\D~', '', (string) $p['cliente']['tel']) . '?text=' . rawurlencode($m);
}

/* ---------- 3) Aviso para a loja (pedido pago) ---------- */
function avisar_email(array $p): bool {
    $para = (string) (cfg_privada()['email_aviso'] ?? '');
    if ($para === '') return false;
    $e = $p['entrega']; $c = $p['cliente'];
    $end = $e['tipo'] === 'retirada' ? 'Retirada (combinar pelo WhatsApp)' : endereco_texto($e);
    $miolo = caixa('Pedido <b>' . e_h($p['id']) . '</b> · pago no ' . ($p['metodo'] === 'pix' ? 'Pix' : 'cartão'))
        . itens_html($p)
        . caixa('<b>' . e_h($c['nome']) . '</b><br>WhatsApp: ' . e_h($c['tel']) . '<br>E-mail: ' . e_h($c['email']) . '<br>' . e_h($end) . (!empty($p['obs']) ? '<br>Obs.: ' . e_h($p['obs']) : ''))
        . '<p style="margin:0 0 10px">' . botao(SITE_URL . '/api/pedidos.php', 'Abrir o painel de pedidos', '#3F0941') . '</p>'
        . '<p style="margin:0">' . botao('https://wa.me/55' . preg_replace('~\D~', '', (string) $c['tel']), 'Chamar o cliente no WhatsApp') . '</p>';
    $html = email_layout("Novo pedido pago {$p['id']}", 'Novo pedido pago! 🎉', $miolo);
    $texto = "Pedido {$p['id']} PAGO (" . ($p['metodo'] === 'pix' ? 'Pix' : 'cartão') . ")\n\n" . itens_texto($p)
        . "\n\nCliente: {$c['nome']}\nWhatsApp: {$c['tel']}\nE-mail: {$c['email']}\nEntrega: $end" . (!empty($p['obs']) ? "\nObs.: {$p['obs']}" : '')
        . "\n\nPainel: " . SITE_URL . "/api/pedidos.php\n";
    // "responder" vai para o cliente; se o e-mail do cliente for o próprio e-mail da loja (teste), não usa
    $resp = strcasecmp(trim((string) $c['email']), trim($para)) === 0 ? '' : (string) $c['email'];
    return enviar_email($para, "Novo pedido pago {$p['id']} - Billie Billie", $html, $texto, $resp);
}
