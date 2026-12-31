<?php
/* Moldura das telas de entrar e de senha, no visual do CRM. */
declare(strict_types=1);

function crm_tela(string $titulo, string $miolo): void {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="robots" content="noindex,nofollow"><link rel="apple-touch-icon" href="/icone-180.png"><link rel="icon" type="image/png" sizes="192x192" href="/icone-192.png"><link rel="manifest" href="/manifest.webmanifest"><meta name="apple-mobile-web-app-title" content="Billie CRM"><meta name="application-name" content="Billie CRM"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="default"><meta name="theme-color" content="#FEE33F"><title>' . h($titulo) . ' · CRM Billie Billie</title>'
        . '<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&family=Rubik:wght@800&display=swap" rel="stylesheet">'
        . '<style>
:root{color-scheme:light dark;--am:#FEE33F;--pl:#3F0941;--co:#FC4436;--bg:light-dark(#F3E8F3,#170818);--card:light-dark(#fff,#211022);--ink:light-dark(#3F0941,#F3E8F3);--mute:light-dark(#6B4A6D,#c3a9c5);--line:light-dark(#e6d8e6,#3a1f3b)}
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;background:var(--bg);color:var(--ink);font:16px/1.55 Montserrat,system-ui,sans-serif;padding:24px}
.box{width:100%;max-width:420px;background:var(--card);border:3px solid var(--pl);border-radius:28px;overflow:hidden;box-shadow:0 18px 50px #3f094122}
.hd{background:var(--am);padding:22px 28px;display:flex;align-items:center;gap:12px;border-bottom:3px solid var(--pl)}.hd img{height:48px}.hd span{font:700 13px Montserrat,sans-serif;background:var(--pl);color:var(--am);padding:4px 10px;border-radius:999px}
.bd{padding:26px 28px 28px}h1{font:800 28px/1.1 Rubik,Montserrat,sans-serif;margin:0 0 6px}p{margin:0 0 14px}.mute{color:var(--mute);font-size:14px}
label{display:block;font-size:14px;color:var(--mute);font-weight:600;margin:14px 0 0}input{display:block;width:100%;margin-top:4px;font:inherit;font-size:16px;color:var(--ink);min-height:48px;padding:8px 14px;border:2px solid var(--line);border-radius:14px;background:transparent}
input:focus{outline:none;border-color:var(--ink)}button{margin-top:20px;width:100%;min-height:50px;border-radius:999px;border:2px solid var(--pl);background:var(--pl);color:#F3E8F3;font:700 16px Montserrat,sans-serif;cursor:pointer}
:focus-visible{outline:3px solid var(--co);outline-offset:2px}.msg{padding:12px 16px;border-radius:14px;background:#FFF5B8;color:#3F0941;font-weight:600;margin:0 0 6px}.msg.err{background:#FFDCD6}
a{color:var(--ink);font-weight:700}.lk{text-align:center;margin:18px 0 0;font-size:14px}
</style></head><body><main class="box"><div class="hd"><img src="logo.svg" alt="Billie Billie" width="76" height="48"><span>CRM canecas</span></div><div class="bd">'
        . $miolo . '</div></main></body></html>';
    exit;
}
