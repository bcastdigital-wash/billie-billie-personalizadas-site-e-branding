#!/usr/bin/env python3
"""Monta site/crm/lib/app.html a partir do index.html original do CRM.
Só troca a camada de dados e acrescenta os campos novos dos pedidos do site. O visual fica igual."""
import pathlib, sys

AQUI = pathlib.Path(__file__).resolve().parent
ORIG = AQUI.parent / 'dados' / 'index.original.html'
SAIDA = AQUI.parent.parent / 'site' / 'crm' / 'lib' / 'app.html'

s = ORIG.read_text(encoding='utf-8')
adapt = (AQUI / 'crm-db.js').read_text(encoding='utf-8')


def troca(velho, novo, n=1):
    global s
    c = s.count(velho)
    if c != n:
        sys.exit(f'esperava {n}x, achei {c}x: {velho[:80]!r}')
    s = s.replace(velho, novo)


# 1) token da sessão (o servidor coloca aqui) e título
troca('<meta charset="utf-8">', '<meta charset="utf-8">\n<!--CRM-META-->')

# 2) adaptador do banco, antes do script principal
troca('\n<script>\n', '\n<script>\n' + adapt + '\n</script>\n<script>\n')

# 3) connect(): usa o banco do servidor no lugar do window.claude
troca("""  dbP=new Promise(res=>{let n=0;const tick=()=>{const c=window.claude;if(c&&typeof c.use==='function')res(c.use('db').then(x=>x||null,()=>null));else if(++n<120)setTimeout(tick,500);else res(undefined)};tick()})""",
      """  dbP=Promise.resolve(window.crmDb||null)""")
troca("""note(x===undefined?'A conexão com o Claude não respondeu. Abra o link em claude.ai no navegador, com sua conta, e recarregue.':'O banco de dados não abriu nesta janela. Abra o link em claude.ai no navegador, com sua conta, e recarregue.');""",
      """note('O banco de dados não abriu. Recarregue a página.');""")
troca("""note(e?.code==='revoked'?'A conexão com os dados foi encerrada. Abra a página de novo mais tarde.':'Não consegui ler os dados agora. Os registros continuam guardados.')""",
      """note(e?.code==='unauthenticated'?'Sua sessão terminou. Entre de novo.':'Não consegui ler os dados agora. Confira a internet. Os registros continuam guardados.')""")

# 4) botão Sair no cabeçalho
troca('<span id="st" class="st wait" role="status">Conectando…</span>',
      '<span id="st" class="st wait" role="status">Conectando…</span>\n'
      '  <form method="post" action="sair.php" style="margin:0"><input type="hidden" name="c" id="sairC"><button type="submit" class="ghost" title="Sair do CRM">Sair</button></form>')
troca('const $=i=>document.getElementById(i);',
      "const $=i=>document.getElementById(i);\n{const c=document.querySelector('meta[name=\"crm-csrf\"]');const f=document.getElementById('sairC');if(c&&f)f.value=c.content}")

# 5) pedidos: campos novos (email, endereço, CEP, pagamento, nº do pedido) no formulário, no cartão e na gravação
troca("const PF=['cliente','whats','arte','modeloId','qtd','preco','tipo','prazo','origem','status','pago','obs'];",
      "const PF=['cliente','whats','arte','modeloId','qtd','preco','tipo','prazo','origem','status','pago','obs','email','endereco','cep','pagamento','numeroPedido'];")
troca("origem:'Pessoalmente',status:'Novo',pago:'',obs:'',loteId:''}}",
      "origem:'Pessoalmente',status:'Novo',pago:'',obs:'',loteId:'',email:'',endereco:'',cep:'',pagamento:'',numeroPedido:''}}")
troca('''    <label class="s4">Detalhes do pedido<textarea id="p_obs"''',
      '''    <label>Pagamento<input id="p_pagamento" list="dlPag" autocomplete="off" placeholder="Pix, cartão…"></label>
    <label class="s2">E-mail<input id="p_email" type="email" autocomplete="off" placeholder="cliente@email.com"></label>
    <label class="s2">Endereço<input id="p_endereco" autocomplete="off" placeholder="Rua, número, bairro, cidade"></label>
    <label>CEP<input id="p_cep" inputmode="numeric" autocomplete="off" placeholder="86000-000"></label>
    <label>Nº do pedido<input id="p_numeroPedido" autocomplete="off" placeholder="Ex.: BB261219-AB2CD"></label>
    <label class="s4">Detalhes do pedido<textarea id="p_obs"''')
troca('<datalist id="dlPerfil"></datalist>',
      '<datalist id="dlPag"><option>Pix</option><option>Cartão</option><option>Dinheiro</option><option>WhatsApp</option></datalist><datalist id="dlPerfil"></datalist>')
# ao editar um pedido, mantém os campos que o formulário não mostra (ex.: itensSite)
troca("""function pDoc(d){
  const doc={};for(const k of PF)""", """function pDoc(d){
  const prev=d.id?peds.find(p=>p.id===d.id):null;
  const doc=prev?(({id:_i,...r})=>r)(prev):{};for(const k of PF)""")
# cartão: nº do pedido, origem e pagamento; e-mail e endereço
troca("""<p class="small">${esc(info)}</p>${p.obs?""",
      """<p class="small">${esc(info)}</p>${(()=>{const a=[p.numeroPedido?'Nº '+p.numeroPedido:'',p.origem&&p.origem!=='Pessoalmente'?p.origem:'',p.pagamento||''].filter(Boolean).join(' · '),b=[p.email,p.endereco].filter(Boolean).join(' · ');return (a?`<p class="small">${esc(a)}</p>`:'')+(b?`<p class="small oc-obs">${esc(b)}</p>`:'')})()}${p.obs?""")

# 5b) abas do topo: no celular rolam para o lado em vez de encolher e se sobrepor
troca('nav a[aria-current]{background:#3F0941;color:var(--am)}',
      'nav a[aria-current]{background:#3F0941;color:var(--am)}\nnav a{flex:none}')

# 5c) ícone e nome na tela de início do celular
troca('<title>CRM de canecas Billie Billie</title>', '<link rel="apple-touch-icon" href="/icone-180.png"><link rel="icon" type="image/png" sizes="192x192" href="/icone-192.png"><link rel="manifest" href="/manifest.webmanifest"><meta name="apple-mobile-web-app-title" content="Billie CRM"><meta name="application-name" content="Billie CRM"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="default"><meta name="theme-color" content="#FEE33F">\n<title>CRM de canecas Billie Billie</title>')

# 6) entrega e pagamento em cada lote: dão baixa na produção e no caixa
troca('.tag.warn{background:var(--co);color:#fff}',
      '.tag.warn{background:var(--co);color:#fff}\n.tag.ok{background:light-dark(#d9f2e3,#14532d);color:light-dark(#14532d,#d9f2e3)}')
troca('<label class="s2">Resultado<select id="c_resultado"><option>Aguardando</option><option>Aprovada</option><option>Ajustar</option><option>Reprovada</option></select></label>',
      '<label class="s2">Resultado<select id="c_resultado"><option>Aguardando</option><option>Aprovada</option><option>Ajustar</option><option>Reprovada</option></select></label>\n'
      '    <label id="lEnt">Entrega<select id="c_entrega"><option>A entregar</option><option>Entregue</option></select></label>\n'
      '    <label id="lEntD">Entregue em<input id="c_entregueEm" type="date"></label>\n'
      '    <label id="lRec" class="s2">Pagamento<select id="c_recebimento"><option>A receber</option><option>Pago</option></select></label>')
troca("const CF=['nome','data','tipo','cliente','qtd','venda','resultado',",
      "const CF=['nome','data','tipo','cliente','qtd','venda','resultado','entrega','entregueEm','recebimento',")
troca("const receitaOf=c=>c.tipo==='Pedido'?num(c.venda)*boasOf(c):0;",
      """const receitaOf=c=>c.tipo==='Pedido'?num(c.venda)*boasOf(c):0;
const pedDe=c=>(c.pedidoId&&peds.find(p=>p.id===c.pedidoId))||(c.id&&peds.find(p=>p.loteId===c.id))||null;
const pedPago=p=>{const t=p.tipo==='Presente'?0:num(p.qtd)*num(p.preco);return t>0&&num(p.pago)>=t-0.005};
const entregueDe=c=>c.entrega==='Entregue'||pedDe(c)?.status==='Entregue';
const pagoDe=c=>c.recebimento==='Pago'||!!(pedDe(c)&&pedPago(pedDe(c)));
const sitC=c=>c.tipo==='Teste'?'':[entregueDe(c)?'<span class="tag ok">Entregue</span>':'<span class="tag warn">A entregar</span>',receitaOf(c)>0?(pagoDe(c)?'<span class="tag ok">Pago</span>':'<span class="tag warn">A receber</span>'):''].filter(Boolean).join(' ');""")
troca("resultado:'Aguardando',perdaImp:'',perdaQuebra:'',perdaOutro:'',perfil:'',impressora:'',config:'',temp:'',tempo:'',pressao:'',outros:'',outrosDesc:'',obs:'',items:[],modeloId:''};",
      "resultado:'Aguardando',entrega:'A entregar',entregueEm:'',recebimento:'A receber',perdaImp:'',perdaQuebra:'',perdaOutro:'',perfil:'',impressora:'',config:'',temp:'',tempo:'',pressao:'',outros:'',outrosDesc:'',obs:'',items:[],modeloId:''};")
troca("  if(!hasSplit(c)&&num(c.perdas))d.perdaOutro=str(num(c.perdas));\n",
      "  if(!hasSplit(c)&&num(c.perdas))d.perdaOutro=str(num(c.perdas));\n"
      "  d.entrega=entregueDe(c)?'Entregue':'A entregar';d.recebimento=pagoDe(c)?'Pago':'A receber';if(d.entrega==='Entregue'&&!d.entregueEm)d.entregueEm=pedDe(c)?.entregue||'';\n")
troca("function updC(){\n  const c=S.c;if(!c)return;\n",
      "function updC(){\n  const c=S.c;if(!c)return;\n"
      "  $('lEnt').style.display=c.tipo==='Teste'?'none':'';$('lEntD').style.display=c.tipo!=='Teste'&&c.entrega==='Entregue'?'':'none';$('lRec').style.display=c.tipo==='Pedido'?'':'none';\n"
      "  if(c.entrega==='Entregue'&&!c.entregueEm){c.entregueEm=today();$('c_entregueEm').value=c.entregueEm}\n")
troca("  if(!doc.data)doc.data=today();\n  if(perdasOf(doc)>doc.qtd)",
      "  if(!doc.data)doc.data=today();\n"
      "  if(doc.tipo==='Teste'){doc.entrega='';doc.entregueEm='';doc.recebimento=''}else{if(doc.entrega!=='Entregue')doc.entregueEm='';else if(!doc.entregueEm)doc.entregueEm=today();if(doc.tipo!=='Pedido')doc.recebimento=''}\n"
      "  if(perdasOf(doc)>doc.qtd)")
troca("""    const pd=doc.pedidoId&&peds.find(x=>x.id===doc.pedidoId);
    if(pd&&!pd.loteId){const {id:_p,...r}=pd;const st=['Novo','Produzindo'].includes(r.status)?'Pronto':r.status;try{await db.collection('pedidos').doc(pd.id).set({...r,loteId:ref.id||d.id||'',status:st,atualizado:Date.now()});msg+=` O pedido de ${pd.cliente||'cliente'} foi para ${st}.`}catch{msg+=' Não consegui atualizar o pedido.'}}""",
      """    const pd=(doc.pedidoId&&peds.find(x=>x.id===doc.pedidoId))||(d.id&&peds.find(x=>x.loteId===d.id));
    if(pd){const {id:_p,...r}=pd,nv={...r};let ch=false;
      if(!r.loteId){nv.loteId=ref.id||d.id||'';if(['Novo','Produzindo'].includes(r.status))nv.status='Pronto';ch=true}
      if(doc.tipo!=='Teste'){if(doc.entrega==='Entregue'&&nv.status!=='Entregue'){nv.status='Entregue';nv.entregue=doc.entregueEm||today();ch=true}else if(doc.entrega!=='Entregue'&&nv.status==='Entregue'){nv.status='Pronto';nv.entregue='';ch=true}}
      const tp=pTotal(r);if(doc.tipo==='Pedido'&&tp>0){const pg=pedPago(r);if(doc.recebimento==='Pago'&&!pg){nv.pago=tp;ch=true}else if(doc.recebimento!=='Pago'&&pg){nv.pago=0;ch=true}}
      if(ch){nv.atualizado=Date.now();try{await db.collection('pedidos').doc(pd.id).set(nv);msg+=nv.status!==r.status?` O pedido de ${pd.cliente||'cliente'} foi para ${nv.status}.`:` O pedido de ${pd.cliente||'cliente'} foi atualizado.`}catch{msg+=' Não consegui atualizar o pedido.'}}}""")
troca("d.venda=d.tipo==='Presente'?'':str(num(p.preco));d.pedidoId=p.id;",
      "d.venda=d.tipo==='Presente'?'':str(num(p.preco));d.pedidoId=p.id;d.entrega=p.status==='Entregue'?'Entregue':'A entregar';d.entregueEm=p.entregue||'';d.recebimento=pedPago(p)?'Pago':'A receber';")
troca("const b={vendas:0,custoVend:0,vendidas:0,",
      "const b={vendas:0,recebido:0,aReceber:0,aEntregar:0,custoVend:0,vendidas:0,")
troca("    if(r>0){b.vendas+=r;b.custoVend+=t;b.vendidas+=boasOf(c)}",
      "    if(c.tipo!=='Teste'&&!entregueDe(c))b.aEntregar+=boasOf(c);\n"
      "    if(r>0){b.vendas+=r;if(pagoDe(c))b.recebido+=r;else b.aReceber+=r;b.custoVend+=t;b.vendidas+=boasOf(c)}")
troca("b.gasto=b.compras+b.outros;b.saldo=b.vendas-b.gasto;",
      "b.gasto=b.compras+b.outros;b.saldo=b.recebido-b.gasto;")
troca("const figs=[[brl(b.vendas),'em vendas'],",
      "const figs=[[brl(b.vendas),'em vendas'],")
troca("[brl(b.vendas),`em vendas · ${nf(b.vendidas)} ${b.vendidas===1?'caneca':'canecas'}`]",
      "[brl(b.vendas),`em vendas · ${nf(b.vendidas)} ${b.vendidas===1?'caneca':'canecas'}`]")
troca("'saldo do caixa: vendas menos gastos'", "'saldo do caixa: recebido menos gastos'")
troca("let t=`O lucro nas vendas é o que você recebeu menos o custo real das canecas vendidas.",
      "let t=`O lucro nas vendas é o valor das vendas menos o custo real das canecas vendidas. O caixa conta só o que já foi pago.")
troca("  $('bTxt').textContent=loaded()?t:'';",
      "  if(b.aReceber>0.004)t+=` Falta receber ${brl(b.aReceber)}, somando canecas vendidas e pedidos em aberto.`;\n"
      "  if(b.aEntregar)t+=` ${nf(b.aEntregar)} ${b.aEntregar===1?'caneca ainda não foi entregue':'canecas ainda não foram entregues'}.`;\n"
      "  $('bTxt').textContent=loaded()?t:'';")
troca('<th class="n">Lucro</th><th>Resultado</th></tr></thead><tbody id="cList">',
      '<th class="n">Lucro</th><th>Resultado</th><th>Entrega e pagamento</th></tr></thead><tbody id="cList">')
troca('<option value="">Todos</option><option>Teste</option><option>Pedido</option><option>Presente</option></select>',
      '<option value="">Todos</option><option>Teste</option><option>Pedido</option><option>Presente</option><option>A entregar</option><option>A receber</option></select>')
troca("const list=sorted().filter(c=>(!t||c.tipo===t)&&",
      "const list=sorted().filter(c=>(!t||(t==='A entregar'?c.tipo!=='Teste'&&!entregueDe(c):t==='A receber'?receitaOf(c)>0&&!pagoDe(c):c.tipo===t))&&")
troca("""<td class="res-${esc(c.resultado)}">${esc(c.resultado||'')}</td></tr>`}).join(''):`<tr><td colspan="8" class="small">${can.length?'Nada encontrado""",
      """<td class="res-${esc(c.resultado)}">${esc(c.resultado||'')}</td><td>${sitC(c)}</td></tr>`}).join(''):`<tr><td colspan="9" class="small">${can.length?'Nada encontrado""")
troca("${t?` · tipo ${esc(t)}`:''}", "${t?` · ${['A entregar','A receber'].includes(t)?esc(t.toLowerCase()):'tipo '+esc(t)}`:''}")

# 7) resumo no topo do Painel: falta receber, recebido, em produção, falta produzir
troca('.tag.ok{background:', '.figs a{display:block;padding:14px 18px;background:var(--card);border-radius:20px;border:2px solid var(--ink);color:inherit;text-decoration:none}.figs a:hover{background:var(--mist)}\n.figs a b{display:block;font:800 clamp(22px,3vw,32px)/1.1 Rubik,sans-serif}.figs a span{font-size:14px;font-weight:600;color:var(--mute)}\n.tag.ok{background:')
troca('  <section id="v-painel">\n', '  <section id="v-painel">\n    <h2>Resumo</h2>\n    <div class="figs" id="rK" style="margin-top:12px"></div>\n')
troca("    if(r>0){b.vendas+=r;if(pagoDe(c))b.recebido+=r;else b.aReceber+=r;",
      "    if(r>0){b.vendas+=r;if(pagoDe(c))b.recebido+=r;else{const pd=pedDe(c),pg=pd?Math.min(Math.max(0,num(pd.pago)),r):0;b.recebido+=pg;b.aReceber+=r-pg}")
troca("  for(const i of ins){b.compras+=num(i.preco);",
      "  for(const p of peds){if(p.tipo==='Presente'||can.some(c=>c.id===p.loteId||c.pedidoId===p.id))continue;const t=pTotal(p);if(!t)continue;const pg=Math.min(Math.max(0,num(p.pago)),t);b.recebido+=pg;b.aReceber+=t-pg}\n"
      "  for(const i of ins){b.compras+=num(i.preco);")
troca("  $('figs').innerHTML=figs.map(",
      "  const emP=peds.filter(p=>stOf(p)==='Produzindo'),faP=peds.filter(p=>stOf(p)==='Novo'),qq=a=>a.reduce((s,p)=>s+(num(p.qtd)||0),0),cn=n=>`${nf(n)} ${n===1?'caneca':'canecas'}`,pn=n=>`${nf(n)} ${n===1?'pedido':'pedidos'}`;\n"
      "  const rk=[[brl(b.aReceber),'falta receber','#canecas','A receber',b.aReceber>0.004],[brl(b.recebido),'recebido','#balanco',''],[cn(qq(emP)),`em produção · ${pn(emP.length)}`,'#pedidos',''],[cn(qq(faP)),`falta produzir · ${pn(faP.length)}`,'#pedidos','']];\n"
      "  $('rK').innerHTML=rk.map(([v,s,h,f,n])=>`<a href=\"${h}\"${f?` data-filtro=\"${esc(f)}\"`:''}><b class=\"${n?'neg':''}\">${esc(v)}</b><span>${esc(s)}</span></a>`).join('');\n"
      "  $('figs').innerHTML=figs.map(")
troca("$('fInfo').addEventListener('click',",
      "$('rK').addEventListener('click',e=>{const a=e.target.closest('a[data-filtro]');if(a){$('fBusca').value='';$('fTipo').value=a.dataset.filtro;setTimeout(renderCanecas,0)}});\n"
      "$('fInfo').addEventListener('click',")


# 8) Painel: "Últimos pedidos" com produção e pagamento trocáveis na própria lista,
#    e o caixa diário: a saída (custo das canecas) entra no dia em que são feitas,
#    a entrada só no dia em que o pedido é pago. Lucro só conta pedido pago.
def troca_bloco(ini, fim, novo):
    global s
    if s.count(ini) != 1 or s.count(fim) != 1:
        sys.exit(f'bloco não único: {ini[:60]!r} / {fim[:60]!r}')
    i, j = s.index(ini), s.index(fim)
    if j <= i:
        sys.exit('bloco invertido: ' + ini[:60])
    s = s[:i] + novo + s[j:]

# 8a) visual: barras de entrada/saída, legenda e seletores pequenos na tabela
troca('.vplot .p-empty{',
      '.vplot .be{fill:var(--ink)}.vplot .bs{fill:var(--co)}\n'
      '.legend .lg-e,.legend .lg-s{width:12px;height:12px;border-radius:3px;background:var(--ink);vertical-align:-1px}.legend .lg-s{background:var(--co)}\n'
      # últimos pedidos: linha de etapas com bolinhas
      '.ul{display:grid;gap:12px;margin-top:14px}\n'
      '.uc{display:grid;grid-template-columns:minmax(190px,1fr) minmax(0,2.4fr);gap:14px 28px;align-items:center;padding:16px 22px 14px;background:var(--card);border:2px solid var(--line);border-radius:24px;transition:border-color .3s}\n'
      '.uc.feito{border-color:#22c55e}.uc.feito .ui h3::after{content:" ✓";color:#16a34a}\n'
      '.ui{cursor:pointer;min-width:0}.ui h3{margin:0;font:800 17px/1.25 Rubik,sans-serif;overflow-wrap:anywhere}.ui p{margin:3px 0 0;font-size:13px;color:var(--mute);font-weight:600}.ui p b{color:var(--ink)}\n'
      '@media(max-width:760px){.uc{grid-template-columns:1fr;padding:14px 14px 12px}}\n'
      '.trk{--p:0;--q:0;position:relative;display:grid;grid-template-columns:repeat(6,1fr);align-items:start}\n'
      '.trk::before,.trk .fl{content:"";position:absolute;top:19px;left:calc(100%/12);height:5px;border-radius:9px}\n'
      '.trk::before{right:calc(100%/12);background:var(--line)}\n'
      '.trk .fl{width:calc((100% - 100%/6)*var(--p)/5);background:linear-gradient(90deg,#16a34a,#22c55e);transition:width .6s cubic-bezier(.3,.8,.3,1)}\n'
      '.trk .rn{position:absolute;top:16.5px;left:calc(100%/12 + (100% - 100%/6)*var(--q)/5);width:10px;height:10px;margin-left:-5px;border-radius:50%;background:#22c55e;box-shadow:0 0 10px #22c55e;pointer-events:none}\n'
      '@media(prefers-reduced-motion:no-preference){.trk .rn{animation:corre 1.6s ease-in-out infinite}}\n'
      '@keyframes corre{0%{left:calc(100%/12 + (100% - 100%/6)*var(--q)/5);opacity:0}20%{opacity:1}80%{opacity:1}100%{left:calc(100%/12 + (100% - 100%/6)*(var(--q) + 1)/5);opacity:0}}\n'
      '.stp{position:relative;z-index:1;display:flex;flex-direction:column;align-items:center;gap:6px;min-height:0;padding:0 2px;border:0;border-radius:0;background:none;font:700 12px/1.15 Montserrat,system-ui,sans-serif;color:var(--mute);text-align:center}\n'
      '.stp:not(:disabled):hover{transform:none}.stp:disabled{cursor:default;opacity:1}\n'
      '.stp i{display:grid;place-items:center;width:42px;height:42px;border-radius:50%;background:var(--bg);border:3px solid var(--line);font-style:normal;font-size:18px;color:#fff;transition:background .3s,border-color .3s,box-shadow .3s,transform .2s}\n'
      '.stp:not(:disabled):hover i{border-color:#22c55e;transform:scale(1.08)}\n'
      '.stp.on{color:var(--ink)}.stp.on i{background:#22c55e;border-color:#16a34a}.stp.on i::before{content:"✓"}\n'
      '.stp.nx i{border-color:#22c55e;border-style:dashed}\n'
      '.stp.cur i{box-shadow:0 0 0 6px light-dark(rgba(34,197,94,.22),rgba(34,197,94,.3))}\n'
      '.stp.pop i{animation:pop .45s cubic-bezier(.3,1.6,.5,1)}@keyframes pop{0%{transform:scale(.6)}100%{transform:scale(1)}}\n'
      '.stp.pg.on i{background:#16a34a}.stp.pg i::before{content:"$";color:var(--mute);font-weight:800}.stp.pg.on i::before{content:"✓";color:#fff}\n'
      '.stp .tx{display:block}.stp small{display:block;font-size:10.5px;font-weight:600;color:var(--mute)}\n'
      '@media(max-width:480px){.stp i{width:34px;height:34px;font-size:15px}.trk::before,.trk .fl{top:15px;height:4px}.trk .rn{top:12px}.stp{font-size:10.5px}}\n'
      '.vplot .p-empty{')
troca('.vplot svg.anim .ar,.vplot svg.anim .dot{animation:vfade .9s .35s both}',
      '.vplot svg.anim .ar,.vplot svg.anim .dot{animation:vfade .9s .35s both}.vplot svg.anim .be,.vplot svg.anim .bs{animation:vfade .6s both}')
troca('<span><i class="lg-l"></i>Lucro acumulado</span><span><i class="lg-v"></i>Faturamento acumulado</span><span><i class="lg-d"></i>Dia com venda</span>',
      '<span><i class="lg-e"></i>Entrou (pedido pago)</span><span><i class="lg-s"></i>Saiu (custo das canecas)</span><span><i class="lg-l"></i>Lucro acumulado</span>')
troca('<p class="lead">Quanto cada produto já deu de lucro no período.</p>',
      '<p class="lead">Quanto cada produto já deu de lucro no período, só com pedidos pagos.</p>')
troca('    <h2>Canecas vendidas</h2>\n    <div class="scroll"><table class="stack"><thead><tr><th>Data</th><th>Caneca</th><th class="n">Qtd</th><th class="n">Venda</th><th class="n">Custo</th><th class="n">Lucro</th></tr></thead><tbody id="pSold"></tbody><tfoot id="pSoldT"></tfoot></table></div>\n    <p class="small" id="pSoldMore" style="margin-top:8px"></p>\n', '')
troca('    <h2>Resumo</h2>\n    <div class="figs" id="rK" style="margin-top:12px"></div>\n',
      '    <div class="phead"><h2>Últimos pedidos</h2><span class="small">Toque na bolinha para avançar a etapa. Tocou errado? Toque de novo para voltar.</span></div>\n'
      '    <div class="ul" id="pUlt"></div>\n'
      '    <p style="margin-top:10px"><button type="button" class="ghost" id="pUltMais" hidden>Mostrar mais pedidos</button></p>\n'
      '    <h2 style="margin-top:36px">Resumo</h2>\n    <div class="figs" id="rK" style="margin-top:12px"></div>\n')

# 8b) ajudantes: data do pagamento, quanto já entrou, pedidos sem lote, etapa da produção
troca("const pagoDe=c=>c.recebimento==='Pago'||!!(pedDe(c)&&pedPago(pedDe(c)));",
      "const pagoDe=c=>c.recebimento==='Pago'||!!(pedDe(c)&&pedPago(pedDe(c)));\n"
      "const dIso=v=>String(v||'').slice(0,10);\n"
      "const dataP=p=>dIso(p.data)||(p.criado?new Date(p.criado).toISOString().slice(0,10):today());\n"
      "const pagoEmDe=c=>dIso(c.pagoEm)||dIso(pedDe(c)?.pagoEm)||dIso(c.data)||today();\n"
      "const rcbOf=c=>{const r=receitaOf(c);if(!(r>0))return 0;if(pagoDe(c))return r;const pd=pedDe(c);return pd?Math.min(Math.max(0,num(pd.pago)),r):0};\n"
      "const pSemLote=p=>!can.some(c=>c.id===p.loteId||c.pedidoId===p.id);\n"
      "const prodDe=c=>{if(entregueDe(c))return 'Entregue';const pd=pedDe(c);if(c.entrega==='Enviado'||(c.entrega!=='Produzindo'&&pd?.enviado))return 'Enviado';return c.entrega==='Produzindo'||pd?.status==='Produzindo'?'Produzindo':'Pronto'};")

# 8c) lote: etapa "Produzindo" e data do pagamento
troca('<label id="lEnt">Entrega<select id="c_entrega"><option>A entregar</option><option>Entregue</option></select></label>',
      '<label id="lEnt">Entrega<select id="c_entrega"><option>Produzindo</option><option value="A entregar">Pronto, a entregar</option><option>Enviado</option><option>Entregue</option></select></label>')
troca('<label id="lRec" class="s2">Pagamento<select id="c_recebimento"><option>A receber</option><option>Pago</option></select></label>',
      '<label id="lRec" class="s2">Pagamento<select id="c_recebimento"><option>A receber</option><option>Pago</option></select></label>\n'
      '    <label id="lPagD">Pago em<input id="c_pagoEm" type="date"></label>')
troca("const CF=['nome','data','tipo','cliente','qtd','venda','resultado','entrega','entregueEm','recebimento',",
      "const CF=['nome','data','tipo','cliente','qtd','venda','resultado','entrega','entregueEm','recebimento','pagoEm',")
troca("recebimento:'A receber',perdaImp:''", "recebimento:'A receber',pagoEm:'',perdaImp:''")
troca("  d.entrega=entregueDe(c)?'Entregue':'A entregar';d.recebimento=pagoDe(c)?'Pago':'A receber';",
      "  d.entrega=entregueDe(c)?'Entregue':prodDe(c)==='Enviado'?'Enviado':c.entrega==='Produzindo'?'Produzindo':'A entregar';d.recebimento=pagoDe(c)?'Pago':'A receber';if(d.recebimento==='Pago'&&!d.pagoEm)d.pagoEm=pagoEmDe(c);")
troca("$('lRec').style.display=c.tipo==='Pedido'?'':'none';\n",
      "$('lRec').style.display=c.tipo==='Pedido'?'':'none';$('lPagD').style.display=c.tipo==='Pedido'&&c.recebimento==='Pago'?'':'none';\n"
      "  if(c.recebimento==='Pago'&&!c.pagoEm){c.pagoEm=today();$('c_pagoEm').value=c.pagoEm}\n")
troca("if(doc.tipo!=='Pedido')doc.recebimento=''}\n",
      "if(doc.tipo!=='Pedido')doc.recebimento=''}\n"
      "  if(doc.recebimento!=='Pago')doc.pagoEm='';else if(!doc.pagoEm)doc.pagoEm=today();\n")
troca("else if(doc.entrega!=='Entregue'&&nv.status==='Entregue'){nv.status='Pronto';nv.entregue='';ch=true}}",
      "else if(doc.entrega!=='Entregue'&&nv.status==='Entregue'){nv.status='Pronto';nv.entregue='';ch=true}else if(doc.entrega==='Produzindo'&&nv.status!=='Produzindo'){nv.status='Produzindo';nv.entregue='';ch=true}else if(doc.entrega==='Enviado'&&['Novo','Produzindo'].includes(nv.status)){nv.status='Pronto';ch=true}"
      "if(doc.entrega==='Enviado'&&!nv.enviado){nv.enviado=today();ch=true}else if(['Produzindo','A entregar'].includes(doc.entrega)&&nv.enviado){nv.enviado='';ch=true}}")
troca("if(doc.recebimento==='Pago'&&!pg){nv.pago=tp;ch=true}else if(doc.recebimento!=='Pago'&&pg){nv.pago=0;ch=true}",
      "if(doc.recebimento==='Pago'&&!pg){nv.pago=tp;nv.pagoEm=doc.pagoEm;ch=true}else if(doc.recebimento!=='Pago'&&pg){nv.pago=0;nv.pagoEm='';ch=true}")
troca("d.recebimento=pedPago(p)?'Pago':'A receber';",
      "d.recebimento=pedPago(p)?'Pago':'A receber';d.pagoEm=pedPago(p)?(dIso(p.pagoEm)||today()):'';")
# pedido: guarda o dia do pagamento
troca("  doc.entregue=doc.status==='Entregue'?(old?.entregue||d.entregue||today()):'';\n",
      "  doc.entregue=doc.status==='Entregue'?(old?.entregue||d.entregue||today()):'';\n"
      "  doc.pagoEm=num(doc.pago)>0?(dIso(old?.pagoEm)||today()):'';\n")

# 8d) balanço: lucro só de pedido pago; meses contam o que entrou no mês do pagamento
troca("const b={vendas:0,recebido:0,", "const b={vendas:0,vendasPagas:0,custoPago:0,pagas:0,recebido:0,")
troca("    if(r>0){b.vendas+=r;if(pagoDe(c))b.recebido+=r;else{",
      "    if(r>0&&pagoDe(c)){b.vendasPagas+=r;b.custoPago+=t;b.pagas+=boasOf(c)}\n"
      "    if(r>0){b.vendas+=r;if(pagoDe(c))b.recebido+=r;else{")
troca("b.lucro=b.vendas-b.custoVend;", "b.lucro=b.vendasPagas-b.custoPago;")
troca("[brl(b.lucro),'lucro nas vendas',b.lucro<0]", "[brl(b.lucro),'lucro nas vendas pagas',b.lucro<0]")
troca("const b=bal(),marg=b.vendas?Math.round(b.lucro/b.vendas*100):0;",
      "const b=bal(),marg=b.vendasPagas?Math.round(b.lucro/b.vendasPagas*100):0;")
troca("`lucro nas vendas${b.vendas?` · margem ${marg}%`:''}`", "`lucro nas vendas pagas${b.vendasPagas?` · margem ${marg}%`:''}`")
troca("const lm=b.vendidas?b.lucro/b.vendidas:0;", "const lm=b.pagas?b.lucro/b.pagas:0;")
troca("let t=`O lucro nas vendas é o valor das vendas menos o custo real das canecas vendidas. O caixa conta só o que já foi pago.",
      "let t=`O lucro nas vendas conta só os pedidos já pagos: o valor recebido menos o custo real dessas canecas. O caixa também conta só o que já foi pago.")
troca("  for(const c of can){add(c.data,'v',receitaOf(c));add(c.data,'g',num(c.outros))}",
      "  for(const c of can){add(pagoEmDe(c),'v',rcbOf(c));add(c.data,'g',num(c.outros))}\n"
      "  for(const p of peds){if(p.tipo==='Presente'||!pSemLote(p))continue;const t=pTotal(p);if(t)add(dIso(p.pagoEm)||dataP(p),'v',Math.min(Math.max(0,num(p.pago)),t))}")
troca('<div class="legend"><span><i class="bv"></i>Vendas</span>', '<div class="legend"><span><i class="bv"></i>Recebido</span>')
troca('<th>Mês</th><th class="n">Vendas</th>', '<th>Mês</th><th class="n">Recebido</th>')
troca('title="Vendas ${esc(brl(r.v))}"', 'title="Recebido ${esc(brl(r.v))}"')
troca("`${mLabel(r.key)}: vendas ${brl(r.v)}, gastos ${brl(r.g)}`", "`${mLabel(r.key)}: recebido ${brl(r.v)}, gastos ${brl(r.g)}`")

# 8e) gráfico diário do Painel: barras de entrada e saída + lucro acumulado
troca_bloco('function salesAll(){', 'const niceStep=', r"""function movs(){
  const M=[];
  for(const c of can){const r=receitaOf(c),t=totalOf(c),rc=r>0?rcbOf(c):0;
    if(t>0)M.push({d:dIso(c.data)||today(),s:t,e:0,n:r>0?boasOf(c):0,tp:c.tipo});
    if(rc>0)M.push({d:pagoEmDe(c),s:0,e:rc,n:0})}
  for(const p of peds){if(p.tipo==='Presente'||!pSemLote(p))continue;const t=pTotal(p),pg=Math.min(Math.max(0,num(p.pago)),t);if(pg>0)M.push({d:dIso(p.pagoEm)||dataP(p),s:0,e:pg,n:0})}
  return M;
}
function periodo(){
  const t=today(),all=movs();let start;
  if(P.range)start=addDays(t,-(P.range-1));
  else{const first=all.reduce((a,x)=>x.d<a?x.d:a,t);start=addDays(first,-1);const min=addDays(t,-13);if(start>min)start=min}
  return {start,end:t,movs:all.filter(x=>x.d>=start&&x.d<=t),any:all.length>0};
}
function ultimos(start,end){
  const L=[];
  for(const c of can){const r=receitaOf(c);if(!(r>0))continue;const d=dIso(c.data)||today();if(d<start||d>end)continue;const t=totalOf(c),pg=pagoDe(c);
    L.push({k:'c',c,d,n:boasOf(c),v:r,t,pg,l:pg?r-t:null,falta:pg?0:r-rcbOf(c),nome:nomeC(c),sub:[prodOf(c)!=='Sem modelo'&&prodOf(c)!==nomeC(c)?prodOf(c):'',c.cliente].filter(Boolean).join(' · '),cr:c.criado||0})}
  for(const p of peds){if(!pSemLote(p))continue;const d=dataP(p);if(d<start||d>end)continue;const v=pTotal(p),pg=pedPago(p);
    L.push({k:'p',p,d,n:num(p.qtd)||0,v,t:null,pg,l:null,falta:pg?0:Math.max(0,v-num(p.pago)),nome:p.arte||p.modeloNome||'Pedido',sub:[p.cliente,p.numeroPedido?'Nº '+p.numeroPedido:''].filter(Boolean).join(' · '),cr:p.criado||0})}
  return L.sort((a,b)=>b.d.localeCompare(a.d)||b.cr-a.cr);
}
""")
troca_bloco('function drawChart(){', "$('pChart').addEventListener('pointermove',chartHover);", r"""function drawChart(){
  const el=$('pChart');if(!el)return;
  const {start,end,movs:mv,any}=periodo();
  $('pTip').hidden=true;
  if(!loaded()){el.innerHTML='<div class="p-empty">Carregando…</div>';P.g=null;return}
  if(!mv.length){el.innerHTML=`<div class="p-empty">${any?'Nada entrou nem saiu neste período.':'Quando você lançar um lote do tipo Pedido, o custo e o que entrou aparecem aqui.'}</div>`;P.g=null;el.setAttribute('aria-label','Sem movimento no período');return}
  const days=[];for(let d=start;d<=end;d=addDays(d,1))days.push(d);
  const byD={};for(const x of mv){const o=byD[x.d]||(byD[x.d]={e:0,s:0,n:0});o.e+=x.e;o.s+=x.s;o.n+=x.n}
  let ac=0,te=0,ts=0;const pts=days.map(d=>{const o=byD[d];if(o){ac+=o.e-o.s;te+=o.e;ts+=o.s}return {d,a:ac,o}});
  const W=Math.max(280,el.clientWidth||800),H=el.clientHeight||300,pl=58,pr=14,pt=14,pb=30,iw=W-pl-pr,ih=H-pt-pb,n=pts.length;
  let lo=Math.min(0,...pts.map(p=>Math.min(p.a,-(p.o?p.o.s:0)))),hi=Math.max(1,...pts.map(p=>Math.max(p.a,p.o?p.o.e:0)));
  const step=niceStep((hi-lo)/4);lo=Math.floor(lo/step)*step;hi=Math.ceil(hi/step)*step;if(hi===lo)hi=lo+step;
  const X=i=>pl+(n>1?iw*i/(n-1):iw/2),Y=v=>pt+ih*(1-(v-lo)/(hi-lo));
  let g='';
  for(let v=lo;v<=hi+1e-9;v+=step)g+=`<line class="${Math.abs(v)<1e-9?'z':'gl'}" x1="${pl}" x2="${W-pr}" y1="${Y(v).toFixed(1)}" y2="${Y(v).toFixed(1)}"/><text x="${pl-10}" y="${(Y(v)+4).toFixed(1)}" text-anchor="end">${esc(brlS(v))}</text>`;
  const k=Math.min(n,W<500?3:6);const ticks=new Set();for(let j=0;j<k;j++)ticks.add(k>1?Math.round(j*(n-1)/(k-1)):0);
  for(const i of ticks)g+=`<text x="${X(i).toFixed(1)}" y="${H-8}" text-anchor="${i===0&&n>1?'start':i===n-1&&n>1?'end':'middle'}">${esc(dLabel(pts[i].d))}</text>`;
  const y0=Y(0),bw=Math.max(3,Math.min(16,(n>1?iw/(n-1):iw)*0.42));let bars='';
  pts.forEach((p,i)=>{const o=p.o;if(!o)return;const x=(X(i)-bw/2).toFixed(1),w=bw.toFixed(1);
    if(o.e>0)bars+=`<rect class="be" x="${x}" y="${Y(o.e).toFixed(1)}" width="${w}" height="${Math.max(1,y0-Y(o.e)).toFixed(1)}" rx="2"/>`;
    if(o.s>0)bars+=`<rect class="bs" x="${x}" y="${y0.toFixed(1)}" width="${w}" height="${Math.max(1,Y(-o.s)-y0).toFixed(1)}" rx="2"/>`});
  const ll=pts.map((p,i)=>`${i?'L':'M'}${X(i).toFixed(1)},${Y(p.a).toFixed(1)}`).join('');
  const dots=pts.map((p,i)=>p.o?`<circle class="dot" cx="${X(i).toFixed(1)}" cy="${Y(p.a).toFixed(1)}" r="5"/>`:'').join('');
  el.innerHTML=`<svg xmlns="http://www.w3.org/2000/svg" width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" class="${P.anim?'anim':''}" aria-hidden="true"><defs><linearGradient id="gLuc" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color:var(--ink);stop-opacity:.22"/><stop offset="1" style="stop-color:var(--ink);stop-opacity:.02"/></linearGradient></defs>${g}<path class="ar" d="${ll}L${X(n-1).toFixed(1)},${y0.toFixed(1)}L${X(0).toFixed(1)},${y0.toFixed(1)}Z" fill="url(#gLuc)"/>${bars}<path class="ll" pathLength="1" d="${ll}"/>${dots}<g id="pHov" style="display:none"><line class="xh" y1="${pt}" y2="${pt+ih}"/><circle class="hd" r="7" style="fill:var(--ink)"/></g></svg>`;
  P.anim=false;P.w=W;P.g={pts,X,Y,pl,iw,n,W};
  el.setAttribute('aria-label',`De ${dLabel(start)} a ${dLabel(end)}: entrou ${brl(te)}, saiu ${brl(ts)}, lucro ${brl(ac)}`);
}
function chartHover(e){
  const g=P.g;if(!g)return;const el=$('pChart'),r=el.getBoundingClientRect();
  const i=Math.max(0,Math.min(g.n-1,Math.round((e.clientX-r.left-g.pl)/g.iw*(g.n-1))));const p=g.pts[i];
  const h=$('pHov');if(!h)return;h.style.display='';const x=g.X(i);
  const [ln,cl]=h.children;ln.setAttribute('x1',x);ln.setAttribute('x2',x);cl.setAttribute('cx',x);cl.setAttribute('cy',g.Y(p.a));
  const o=p.o,t=$('pTip');
  const dia=o?`${o.e?`<span class="y">Entrou: ${esc(brl(o.e))}</span><br>`:''}${o.s?`Saiu: ${esc(brl(o.s))}${o.n?` · ${esc(nf(o.n))} ${o.n===1?'caneca':'canecas'}`:''}<br>`:''}Lucro do dia: ${esc(brl(o.e-o.s))}<br>`:'';
  t.innerHTML=`<b>${esc(fmtD(p.d))}</b><br>${dia}Lucro acumulado: ${esc(brl(p.a))}`;t.hidden=false;
  const box=el.parentElement.getBoundingClientRect(),cx=r.left-box.left+x,half=t.offsetWidth/2+8;
  t.style.left=Math.max(half,Math.min(box.width-half,cx))+'px';
}
""")

# 8f) Painel: números do período, lucro por produto (só pagos) e a tabela "Últimos pedidos"
troca_bloco('  // vendas\n  const {start,end,rows}=periodo();', '  // custos por categoria', r"""  // caixa do período: sai no dia em que as canecas são feitas, entra no dia em que o pedido é pago
  const {start,end,movs:mv}=periodo();
  const ent=mv.reduce((a,x)=>a+x.e,0),sai=mv.reduce((a,x)=>a+x.s,0),qt=mv.reduce((a,x)=>a+x.n,0),luc=ent-sai;
  const U=ultimos(start,end),aRec=U.reduce((a,x)=>a+x.falta,0);
  const prs=can.filter(c=>c.tipo==='Presente'&&String(c.data||'').slice(0,10)>=start&&String(c.data||'').slice(0,10)<=end),prN=prs.reduce((a,c)=>a+boasOf(c),0),prT=prs.reduce((a,c)=>a+totalOf(c),0);
  $('pSub').textContent=L?`${P.range?`Últimos ${P.range} dias`:'Desde o começo'}: de ${fmtD(start)} a ${fmtD(end)}. O custo sai no dia em que as canecas são feitas e o valor só entra no dia em que o pedido é pago. ${nf(qt)} ${qt===1?'caneca vendida feita':'canecas vendidas feitas'} no período.${prN?` Presentes no período: ${nf(prN)} ${prN===1?'caneca':'canecas'}, custo de ${brl(prT)}.`:''}`:'Carregando…';
  const k=[[brl(ent),'entrou: pedidos pagos'],[brl(sai),'saiu: custo das canecas'],[brl(luc),'lucro no período',luc<0],[brl(aRec),'falta receber',aRec>0.004]];
  $('pK').innerHTML=k.map(([v,s,n])=>`<div><b class="${n?'neg':''}">${esc(v)}</b><span>${esc(s)}</span></div>`).join('');
  drawChart();
  // lucro por produto: só pedidos pagos
  const pm={};for(const x of U){if(x.k!=='c'||!x.pg)continue;const kk=prodOf(x.c);const o=pm[kk]||(pm[kk]={n:0,v:0,l:0});o.n+=x.n;o.v+=x.v;o.l+=x.l}
  const pr=Object.entries(pm).sort((a,b)=>b[1].l-a[1].l),pmx=Math.max(1e-9,...pr.map(([,o])=>Math.abs(o.l)));
  $('pProd').innerHTML=pr.length?pr.map(([kk,o])=>`<div class="brow${o.l<0?' low':''}"><span>${esc(kk)}<span class="small">${esc(nf(o.n))} ${o.n===1?'paga':'pagas'} · ${esc(brl(o.v))}</span></span><div class="btrack"><div class="bfill" style="width:${(Math.abs(o.l)/pmx*100).toFixed(1)}%"></div></div><b class="${o.l<0?'neg':''}">${esc(brl(o.l))}</b></div>`).join(''):`<p class="small">${L?'Aparece quando houver pedidos pagos no período.':'Carregando…'}</p>`;
""")
troca_bloco('  // canecas vendidas\n', '  // perfis\n', "  renderUlt();\n")

# 8g) "Últimos pedidos" no topo do Painel: uma linha de etapas com bolinhas por pedido.
#     Tocar na bolinha avança até ela; tocar na última verde volta uma etapa. "Pago" liga e desliga.
troca("$('pRange').addEventListener('click',", r"""const ETP=['Pedido','Produção','Pronto','Enviado','Entregue'],ETV=['Novo','Produzindo','Pronto','Enviado','Entregue'],ETS={Novo:0,Produzindo:1,Pronto:2,Enviado:3,Entregue:4};
let nUlt=8,popU='';const PVU={};
const etapaDe=x=>x.k==='c'?ETS[prodDe(x.c)]:(stOf(x.p)==='Pronto'&&x.p.enviado?3:ETS[stOf(x.p)]);
const rotuloU=(q,v)=>q==='pag'?(v==='Pago'?'pago ✓':'voltou para a receber'):({Novo:'voltou para pedido',Produzindo:'em produção',Pronto:'pronto',Enviado:'enviado',Entregue:'entregue ✓'})[v]||v;
function renderUlt(){
  const el=$('pUlt');if(!el)return;
  if(!loaded()){el.innerHTML='<p class="small">Carregando…</p>';$('pUltMais').hidden=true;return}
  const all=ultimos('0000-00-00','9999-12-31').map(x=>{const e=etapaDe(x),sp=!(x.v>0);return {...x,e,sp,feito:e===4&&(x.pg||sp)}});
  all.sort((a,b)=>(a.feito-b.feito)||b.d.localeCompare(a.d)||b.cr-a.cr);
  el.innerHTML=all.length?all.slice(0,nUlt).map(x=>{
    const isC=x.k==='c',id=isC?x.c.id:x.p.id,key=x.k+':'+id,pgOn=x.pg&&!x.sp;
    const p=x.e===4&&pgOn?5:x.e,q=x.feito?-1:x.e,p0=PVU[key]??p;PVU[key]=p;
    const steps=ETP.map((t,i)=>{const on=i<=x.e;
      return `<button type="button" class="stp${on?' on':''}${i===x.e&&!x.feito?' cur':''}${i===x.e+1?' nx':''}${popU===key+':'+i?' pop':''}" data-et="${i}"${isC&&i===0?' disabled':''} aria-pressed="${on}"><i></i><span class="tx">${esc(t)}</span></button>`}).join('');
    const pg=x.sp?'<button type="button" class="stp pg" disabled><i></i><span class="tx">Presente</span></button>'
      :`<button type="button" class="stp pg${pgOn?' on':''}${x.e===4&&!pgOn?' nx':''}${popU===key+':pg'?' pop':''}" data-et="pg" aria-pressed="${pgOn}"><i></i><span class="tx">Pago</span>${!pgOn&&x.falta>0.004&&x.falta<x.v-0.004?`<small>falta ${esc(brl(x.falta))}</small>`:''}</button>`;
    const lc=x.sp?'':x.l!=null?` · lucro <b>${esc(brl(x.l))}</b>`:isC?' · lucro quando pagar':'';
    const info=`${esc(fmtD(x.d).slice(0,5))} · ${esc(nf(x.n))} un${x.sp?' · presente':` · <b>${esc(brl(x.v))}</b>`}${lc}`;
    return `<div class="uc${x.feito?' feito':''}" data-k="${esc(key)}"><div class="ui" ${isC?'data-c':'data-p'}="${esc(id)}" tabindex="0"><h3>${esc(x.nome)}</h3>${x.sub?`<p>${esc(x.sub)}</p>`:''}<p>${info}</p></div>`
      +`<div class="trk" role="group" aria-label="Etapas de ${esc(x.nome)}" style="--p:${p0};--q:${q}" data-p="${p}"><span class="fl"></span>${q>=0?'<span class="rn"></span>':''}${steps}${pg}</div></div>`}).join('')
    :'<p class="small">Nenhum pedido ainda. Use “+ Pedido” para anotar o primeiro.</p>';
  popU='';$('pUltMais').hidden=all.length<=nUlt;
  requestAnimationFrame(()=>requestAnimationFrame(()=>{for(const t of el.querySelectorAll('.trk'))t.style.setProperty('--p',t.dataset.p)}));
}
async function quickP(p,q,v,undo,quiet){
  const {id,...r}=p,doc={...r,atualizado:Date.now()};
  if(q==='prod'){doc.status=v==='Enviado'?'Pronto':v;doc.entregue=v==='Entregue'?(r.entregue||today()):'';doc.enviado=v==='Enviado'?(r.enviado||today()):v==='Entregue'?(r.enviado||''):''}
  else{const t=pTotal(r);doc.pago=v==='Pago'?t:0;doc.pagoEm=v==='Pago'?(dIso(r.pagoEm)||today()):''}
  await db.collection('pedidos').doc(id).set(doc);
  if(!quiet)toast(`${p.cliente||p.arte||'Pedido'}: ${rotuloU(q,v)}.`,undo);
}
async function quickC(c,q,v,undo){
  const {id,...r}=c,doc={...r,atualizado:Date.now()},pd=pedDe(c);
  if(q==='prod'){doc.entrega=v==='Entregue'?'Entregue':v==='Produzindo'?'Produzindo':v==='Enviado'?'Enviado':'A entregar';doc.entregueEm=v==='Entregue'?(dIso(r.entregueEm)||dIso(pd?.entregue)||today()):''}
  else{doc.recebimento=v;doc.pagoEm=v==='Pago'?(dIso(r.pagoEm)||today()):''}
  await db.collection('canecas').doc(id).set(doc);
  let msg=`${c.cliente||nomeC(c)}: ${rotuloU(q,v)}.`;
  if(pd){const {id:pid,...pr}=pd,nv={...pr};let ch=false;
    if(q==='prod'){const st=v==='Enviado'?'Pronto':v;if(pr.status!==st){nv.status=st;ch=true}
      const en=v==='Entregue'?(pr.entregue||doc.entregueEm||today()):'';if((pr.entregue||'')!==en){nv.entregue=en;ch=true}
      const ev=v==='Enviado'?(pr.enviado||today()):v==='Entregue'?(pr.enviado||''):'';if((pr.enviado||'')!==ev){nv.enviado=ev;ch=true}}
    else{const t=pTotal(pr),pg=pedPago(pr);if(t>0&&v==='Pago'&&!pg){nv.pago=t;ch=true}else if(t>0&&v!=='Pago'&&pg){nv.pago=0;ch=true}
      const pe=v==='Pago'?(dIso(pr.pagoEm)||doc.pagoEm):'';if(pe!==dIso(pr.pagoEm)){nv.pagoEm=pe;ch=true}}
    if(ch){nv.atualizado=Date.now();try{await db.collection('pedidos').doc(pid).set(nv)}catch{msg+=' Não consegui atualizar o pedido.'}}}
  toast(msg,undo);
}
async function mudaU(k,id,q,v,undo){const c=k==='c'&&can.find(y=>y.id===id),p=k==='p'&&peds.find(y=>y.id===id);if(c)return quickC(c,q,v,undo);if(p)return quickP(p,q,v,undo)}
$('pUlt').addEventListener('click',async e=>{
  const b=e.target.closest('.stp[data-et]');
  if(!b){const r=e.target.closest('.ui[data-p]');if(r){const p=peds.find(x=>x.id===r.dataset.p);p&&openP(toDraftP(p))}return}
  if(b.disabled)return;
  const key=b.closest('.uc').dataset.k,[k,id]=key.split(':');
  const c=k==='c'?can.find(x=>x.id===id):null,p=k==='p'?peds.find(x=>x.id===id):null;if(!c&&!p)return;
  if(!await needDb())return;
  const fail=()=>{toast('Não consegui salvar. Tente de novo.');renderUlt()};
  try{
    if(b.dataset.et==='pg'){const pago=c?pagoDe(c):pedPago(p),v=pago?'A receber':'Pago',vv=pago?'Pago':'A receber';popU=key+':pg';
      await mudaU(k,id,'pag',v,()=>mudaU(k,id,'pag',vv).catch(fail));return}
    const i=+b.dataset.et,e0=etapaDe(c?{k,c}:{k,p}),alvo=i===e0?i-1:i;
    if(alvo<0||(c&&alvo<1))return;
    if(p&&alvo>=2){ // pedido ainda sem lote: para ficar pronto, registra a produção (assim o custo entra)
      if(stOf(p)==='Novo')await quickP(p,'prod','Produzindo',null,true);
      produzir({...p,status:'Produzindo'});return}
    popU=key+':'+alvo;
    await mudaU(k,id,'prod',ETV[alvo],()=>mudaU(k,id,'prod',ETV[e0]).catch(fail));
  }catch{fail()}
});
$('pUltMais').onclick=()=>{nUlt+=8;renderUlt()};
$('pRange').addEventListener('click',""")
troca("  if(e.target.closest('dialog'))return;\n  const g=e.target.closest('[data-go]');",
      "  if(e.target.closest('dialog')||e.target.closest('.trk'))return;\n  const g=e.target.closest('[data-go]');")

# 9) faixa do topo: lucro do mês (com setas para trocar o mês), quanto entrou e quanto gastou
troca('  <p class="lbl">Custo real médio por caneca boa</p>\n',
      '  <div class="mnav"><button type="button" id="mPrev" aria-label="Mês anterior">‹</button><p class="lbl" id="kMes">Lucro do mês</p><button type="button" id="mNext" aria-label="Próximo mês">›</button></div>\n')
troca('.band .lbl{font-weight:700}',
      '.band .lbl{font-weight:700}\n.mnav{display:flex;align-items:center;gap:10px}.mnav .lbl{margin:0;min-width:11em;text-align:center}'
      '.mnav button{min-height:36px;width:36px;padding:0;font-size:22px;line-height:1;display:grid;place-items:center}.band .big.neg{color:var(--co)}')
troca_bloco('function renderBand(){', 'const P={range:0', r"""const MESF=['janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];
let mesB=today().slice(0,7);
const addMes=(m,n)=>{let [y,mm]=m.split('-').map(Number);mm+=n;while(mm<1){mm+=12;y--}while(mm>12){mm-=12;y++}return y+'-'+String(mm).padStart(2,'0')};
function renderBand(){
  const L=loaded(),b=bal(),m=mesB,[y,mm]=m.split('-');
  const mv=movs().filter(x=>x.d.slice(0,7)===m);
  const ent=mv.reduce((a,x)=>a+x.e,0),sai=mv.reduce((a,x)=>a+x.s,0),out=mv.filter(x=>x.tp&&x.tp!=='Pedido').reduce((a,x)=>a+x.s,0),luc=ent-sai;
  const comp=ins.filter(i=>dIso(i.data).slice(0,7)===m).reduce((a,i)=>a+num(i.preco),0);
  $('kMes').textContent=`Lucro de ${MESF[+mm-1]}${y!==today().slice(0,4)?' de '+y:''}`;
  $('mNext').disabled=m>=today().slice(0,7);
  const k=$('kCusto');k.textContent=L?brl(luc):'R$ 0,00';k.classList.toggle('neg',!!L&&luc<0);
  $('kSub').textContent=L?(mv.length?`Entrou ${brl(ent)} com pedidos pagos e saiu ${brl(sai)} com o custo das canecas feitas no mês${out>0.004?` (${brl(out)} delas em testes e presentes)`:''}.`:'Nada entrou nem saiu neste mês.'):'Carregando dados…';
  const figs=[[brl(ent),'entrou no mês'],[brl(sai),'gastou com canecas no mês'],[brl(comp),'compras de insumos no mês'],[brl(b.aReceber),'falta receber, no total',b.aReceber>0.004]];
  $('figs').innerHTML=figs.map(([v,s,n])=>`<div><b class="${n?'neg':''}">${esc(v)}</b><span>${esc(s)}</span></div>`).join('');
  const tot=can.reduce((a,c)=>a+totalOf(c),0),boas=can.reduce((a,c)=>a+boasOf(c),0);
  const emP=peds.filter(p=>stOf(p)==='Produzindo'),faP=peds.filter(p=>stOf(p)==='Novo'),qq=a=>a.reduce((s,p)=>s+(num(p.qtd)||0),0),cn=n=>`${nf(n)} ${n===1?'caneca':'canecas'}`,pn=n=>`${nf(n)} ${n===1?'pedido':'pedidos'}`;
  const rk=[[brl(b.recebido),'recebido desde o começo','#balanco',''],[cn(qq(emP)),`em produção · ${pn(emP.length)}`,'#pedidos',''],[cn(qq(faP)),`falta produzir · ${pn(faP.length)}`,'#pedidos',''],[boas?brl(tot/boas):'—','custo real médio por caneca boa','#canecas','']];
  $('rK').innerHTML=rk.map(([v,s,h,f,n])=>`<a href="${h}"${f?` data-filtro="${esc(f)}"`:''}><b class="${n?'neg':''}">${esc(v)}</b><span>${esc(s)}</span></a>`).join('');
}
$('mPrev').onclick=()=>{mesB=addMes(mesB,-1);renderBand()};
$('mNext').onclick=()=>{if(mesB<today().slice(0,7)){mesB=addMes(mesB,1);renderBand()}};
""")

# 10) revenda: aba "Revendedores" (cadastro, convite, comissão a pagar) e comissão entrando no lucro
troca('<a href="#pedidos">Pedidos</a>', '<a href="#pedidos">Pedidos</a><a href="#revenda">Revendedores</a>')
troca("const TABS=['painel','pedidos','balanco','canecas','modelos','insumos'];",
      "const TABS=['painel','pedidos','revenda','balanco','canecas','modelos','insumos'];")
troca("  for(const a of $('nav').querySelectorAll('a'))a.toggleAttribute('aria-current',a.getAttribute('href')==='#'+tab);\n}",
      "  for(const a of $('nav').querySelectorAll('a'))a.toggleAttribute('aria-current',a.getAttribute('href')==='#'+tab);\n  if(tab==='revenda')rvCarregar();\n}")
troca('  <section id="v-balanco" hidden>\n',
      '  <section id="v-revenda" hidden>\n'
      '    <div class="phead"><h2>Revendedores</h2><button type="button" class="primary" id="bNovoR">+ Novo revendedor</button></div>\n'
      '    <p class="lead">Cada revendedor entra no app com o e-mail dele e faz os pedidos dos clientes. A comissão é por unidade e fica liberada quando o pedido é pago. Ele só vê os pedidos e a comissão dele, nunca custos nem lucro.</p>\n'
      '    <div class="figs" id="rvK"></div>\n'
      '    <div class="ul" id="rvList"></div>\n'
      '  </section>\n\n'
      '  <section id="v-balanco" hidden>\n')
troca('<dialog id="dI"><form id="fI" novalidate>',
      '<dialog id="dR"><form id="fR" novalidate>\n'
      '  <div class="dh"><h3 id="rTitle">Novo revendedor</h3><button type="button" class="ghost" data-close>Fechar</button></div>\n'
      '  <div class="db">\n'
      '    <label class="s2">Nome<input id="r_nome" autocomplete="off" maxlength="80"></label>\n'
      '    <label class="s2">E-mail de acesso<input id="r_email" type="email" autocomplete="off"></label>\n'
      '    <label>WhatsApp<input id="r_whats" inputmode="tel" autocomplete="off" placeholder="(43) 99999-9999"></label>\n'
      '    <label>Comissão por unidade (R$)<input id="r_comissao" inputmode="decimal" placeholder="10,00"></label>\n'
      '    <label class="s2">Chave Pix (para pagar a comissão)<input id="r_pix" autocomplete="off" maxlength="160" placeholder="O revendedor preenche no app, no Meu cadastro"></label>\n'
      '    <label class="s2 chk"><input type="checkbox" id="r_ativo"> Acesso liberado</label>\n'
      '    <p class="hint" id="rHint"></p>\n'
      '  </div>\n'
      '  <div class="df"><button type="button" class="ghost" data-close>Cancelar</button><span class="sp"></span><button type="submit" class="primary" id="bSaveR">Salvar</button></div>\n'
      '</form></dialog>\n'
      '<dialog id="dI"><form id="fI" novalidate>')
troca('.vplot .p-empty{',
      '.chk{display:flex!important;align-items:center;gap:10px;color:var(--ink)!important}.chk input{width:24px;min-height:24px;height:24px;margin:0}\n'
      '.rvs p{margin:0 0 4px;font-size:14px;font-weight:600;color:var(--mute)}.rvs b{color:var(--ink)}.rvs b.neg{color:var(--co)}\n'
      '.rva{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}.rva button{min-height:38px;padding:0 14px;font-size:14px}.uc.off{opacity:.65}\n'
      '.vplot .p-empty{')
# comissão: entra no lucro do pedido e sai do caixa no dia em que é paga ao revendedor
troca("const pSemLote=p=>", "const comDe=c=>num(pedDe(c)?.comissao);\nconst pSemLote=p=>")
troca("l:pg?r-t:null,", "l:pg?r-t-comDe(c):null,")
troca("if(r>0&&pagoDe(c)){b.vendasPagas+=r;b.custoPago+=t;", "if(r>0&&pagoDe(c)){b.vendasPagas+=r;b.custoPago+=t+comDe(c);")
troca("  return M;\n}\nfunction periodo(){",
      "  for(const p of peds){const cm=num(p.comissao);if(cm>0&&p.comissaoPaga)M.push({d:dIso(p.comissaoPaga),s:cm,e:0,n:0,tp:'Comissão'})}\n  return M;\n}\nfunction periodo(){")
troca("out=mv.filter(x=>x.tp&&x.tp!=='Pedido').reduce((a,x)=>a+x.s,0)",
      "out=mv.filter(x=>x.tp==='Teste'||x.tp==='Presente').reduce((a,x)=>a+x.s,0),cms=mv.filter(x=>x.tp==='Comissão').reduce((a,x)=>a+x.s,0)")
troca("${out>0.004?` (${brl(out)} delas em testes e presentes)`:''}.`",
      "${out>0.004?` (${brl(out)} em testes e presentes)`:''}.`")
# com comissão paga no mês, separa o que foi caneca e o que foi comissão (sai já inclui as duas)
troca("e saiu ${brl(sai)} com o custo das canecas feitas no mês${out>0.004?",
      "e saiu ${brl(sai)}${cms>0.004?`: ${brl(sai-cms)} de custo das canecas feitas no mês e ${brl(cms)} de comissões de revenda`:' com o custo das canecas feitas no mês'}${out>0.004?")
troca("[brl(sai),'gastou com canecas no mês']", "[brl(sai),'gastou no mês']")
troca("<span><i class=\"lg-s\"></i>Saiu (custo das canecas)</span>", "<span><i class=\"lg-s\"></i>Saiu (canecas e comissões)</span>")
troca("[brl(sai),'saiu: custo das canecas']", "[brl(sai),'saiu: canecas e comissões']")
# quem vendeu: no cartão do pedido e na lista do Painel
troca("p.origem&&p.origem!=='Pessoalmente'?p.origem:''",
      "p.revendedorNome?'Revenda: '+p.revendedorNome+(num(p.comissao)?' · comissão '+brl(num(p.comissao)):''):p.origem&&p.origem!=='Pessoalmente'?p.origem:''")
troca("sub:[prodOf(c)!=='Sem modelo'&&prodOf(c)!==nomeC(c)?prodOf(c):'',c.cliente].filter(Boolean).join(' · ')",
      "sub:[prodOf(c)!=='Sem modelo'&&prodOf(c)!==nomeC(c)?prodOf(c):'',c.cliente,pedDe(c)?.revendedorNome?'revenda '+pedDe(c).revendedorNome:''].filter(Boolean).join(' · ')")
troca("sub:[p.cliente,p.numeroPedido?'Nº '+p.numeroPedido:''].filter(Boolean).join(' · ')",
      "sub:[p.cliente,p.numeroPedido?'Nº '+p.numeroPedido:'',p.revendedorNome?'revenda '+p.revendedorNome:''].filter(Boolean).join(' · ')")
# editar a quantidade de um pedido de revenda recalcula a comissão (se ainda não foi paga)
troca("  doc.pagoEm=num(doc.pago)>0?(dIso(old?.pagoEm)||today()):'';\n",
      "  doc.pagoEm=num(doc.pago)>0?(dIso(old?.pagoEm)||today()):'';\n"
      "  if(doc.revendedorId&&!doc.comissaoPaga)doc.comissao=Math.round(num(doc.qtd)*num(doc.comissaoUnit||10)*100)/100;\n")
troca("  renderBand();renderPainel();renderPedidos();renderBalanco();renderCanecas();renderModelos();renderInsumos();renderLists();",
      "  renderBand();renderPainel();renderPedidos();renderBalanco();renderCanecas();renderModelos();renderInsumos();renderLists();renderRevenda();")
troca("/* ---------- eventos gerais ---------- */", r"""/* ---------- revendedores ---------- */
let RV=[],rvOk=false,rvCarregando=null;
const CSRFm=document.querySelector('meta[name="crm-csrf"]')?.content||'';
async function rvApi(acao,corpo){
  const r=await fetch('api.php?acao='+acao,{method:corpo?'POST':'GET',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF':CSRFm},body:corpo?JSON.stringify(corpo):undefined});
  if(r.status===401){location.href='login.php';throw new Error('Entre de novo.')}
  const j=await r.json().catch(()=>null);if(!r.ok||!j)throw new Error(j?.erro||'Não consegui agora. Confira a internet.');return j;
}
function rvCarregar(){
  if(rvCarregando)return rvCarregando;
  return rvCarregando=rvApi('revendedores').then(j=>{RV=j.revendedores;rvOk=true;renderRevenda()})
    .catch(e=>{rvOk=false;$('rvList').innerHTML=`<p class="note alert">${esc(e.message)}</p>`}).finally(()=>{rvCarregando=null});
}
const comStP=p=>p.comissaoPaga?'paga':pedPago(p)?'lib':'agu';
function renderRevenda(){
  if(!$('rvList'))return;
  const rp=peds.filter(p=>p.revendedorId&&num(p.comissao)>0),tot=k=>rp.filter(p=>comStP(p)===k).reduce((a,p)=>a+num(p.comissao),0),un=rp.reduce((a,p)=>a+num(p.qtd),0);
  $('rvK').innerHTML=[[brl(tot('lib')),'comissão para pagar',tot('lib')>0.004],[brl(tot('agu')),'esperando o cliente pagar'],[brl(tot('paga')),'comissão já paga'],[nf(un),un===1?'unidade vendida por revenda':'unidades vendidas por revenda']].map(([v,s,n])=>`<div><b class="${n?'neg':''}">${esc(v)}</b><span>${esc(s)}</span></div>`).join('');
  if(!rvOk)return;
  $('rvList').innerHTML=RV.length?RV.map(r=>{
    const ps=rp.filter(p=>p.revendedorId===String(r.id)),s=k=>ps.filter(p=>comStP(p)===k).reduce((a,p)=>a+num(p.comissao),0),u=ps.reduce((a,p)=>a+num(p.qtd),0),vd=ps.reduce((a,p)=>a+pTotal(p),0),lib=s('lib');
    return `<div class="uc${r.ativo?'':' off'}"><div class="ui" data-rved="${r.id}"><h3>${esc(r.nome)}${r.ativo?'':' <span class="tag warn">Desligado</span>'}${r.temSenha?'':' <span class="tag">Sem senha ainda</span>'}${r.temSenha&&!r.cadastroOk?' <span class="tag warn">Cadastro incompleto</span>':''}</h3><p>${esc([r.email,r.whats,r.cidade].filter(Boolean).join(' · '))}</p><p>${r.pix?`Pix${r.pixTipo?' ('+esc(r.pixTipo)+')':''}: <b>${esc(r.pix)}</b>${r.pixTitular?' · titular '+esc(r.pixTitular):''}`:'Ainda sem chave Pix'}</p><p>${esc(brl(r.comissao))} por unidade</p></div>`
      +`<div class="rvs"><p><b>${esc(nf(u))}</b> ${u===1?'unidade vendida':'unidades vendidas'} · <b>${esc(brl(vd))}</b> em ${esc(nf(ps.length))} ${ps.length===1?'pedido':'pedidos'}</p><p>Para pagar: <b class="${lib>0.004?'neg':''}">${esc(brl(lib))}</b> · esperando o cliente: ${esc(brl(s('agu')))} · já pago: ${esc(brl(s('paga')))}</p>`
      +`<div class="rva">${lib>0.004&&r.pix?`<button type="button" data-rvcp="${r.id}">Copiar Pix</button>`:''}${lib>0.004?`<button type="button" class="primary" data-rvpg="${r.id}">Paguei ${esc(brl(lib))}</button>`:''}<button type="button" data-rved="${r.id}">Editar</button>${r.ativo?`<button type="button" data-rvcv="${r.id}">${r.temSenha?'Mandar link de senha':'Enviar convite'}</button>`:''}</div></div></div>`}).join('')
    :'<p class="note">Nenhum revendedor ainda. Toque em “+ Novo revendedor” para cadastrar o primeiro.</p>';
}
async function pagarComissao(id){
  const ps=peds.filter(p=>p.revendedorId===String(id)&&num(p.comissao)>0&&comStP(p)==='lib');if(!ps.length||!await needDb())return;
  const hoje=today(),v=ps.reduce((a,p)=>a+num(p.comissao),0);let n=0;
  try{for(const p of ps){const {id:pid,...r}=p;await db.collection('pedidos').doc(pid).set({...r,comissaoPaga:hoje,atualizado:Date.now()});n++}
    toast(`Comissão de ${brl(v)} marcada como paga.`,async()=>{for(const p of ps){const cur=peds.find(x=>x.id===p.id);if(cur){const {id:pid,...r}=cur;await db.collection('pedidos').doc(pid).set({...r,comissaoPaga:'',atualizado:Date.now()})}}})}
  catch{toast(n?'Salvei só uma parte. Confira e tente de novo.':'Não consegui salvar. Tente de novo.')}
}
function openR(r){
  S.r=r?{...r}:{id:0,nome:'',email:'',whats:'',pix:'',comissao:10,ativo:true};const d=S.r;
  $('rTitle').textContent=d.id?'Editar revendedor':'Novo revendedor';
  for(const k of ['nome','email','whats','pix'])$('r_'+k).value=d[k]||'';
  $('r_comissao').value=NF.format(num(d.comissao));$('r_ativo').checked=!!d.ativo;
  $('rHint').textContent=d.id?'Se desligar o acesso, ele sai do app na hora. Os pedidos dele continuam no CRM.':'Depois de salvar, ele recebe um e-mail para criar a senha e já pode fazer pedidos.';
  $('dR').showModal();$('r_nome').focus();
}
$('bNovoR').onclick=()=>openR(null);
$('dR').addEventListener('click',e=>{if(e.target.closest('[data-close]'))$('dR').close()});
$('fR').addEventListener('submit',async e=>{
  e.preventDefault();const d=S.r;if(!d)return;$('bSaveR').disabled=true;
  try{const novo=!d.id,j=await rvApi('revendedor',{id:d.id,nome:$('r_nome').value,email:$('r_email').value,whats:$('r_whats').value,pix:$('r_pix').value,comissao:num($('r_comissao').value),ativo:$('r_ativo').checked});
    $('dR').close();let msg=novo?'Revendedor cadastrado.':'Revendedor atualizado.';
    if(novo&&j.revendedor.ativo){try{await rvApi('convite',{id:j.revendedor.id});msg+=' O convite foi para o e-mail dele.'}catch(er){msg+=' Não consegui mandar o convite: '+er.message}}
    toast(msg);await rvCarregar()}
  catch(er){toast(er.message)}
  finally{$('bSaveR').disabled=false}
});
$('rvList').addEventListener('click',async e=>{
  const cp=e.target.closest('[data-rvcp]');
  if(cp){const r=RV.find(x=>x.id===+cp.dataset.rvcp);if(r&&r.pix){try{await navigator.clipboard.writeText(r.pix);toast(`Pix de ${r.nome.split(' ')[0]} copiado. Confira o titular (${r.pixTitular||'—'}) no banco antes de pagar.`)}catch{toast('Não consegui copiar. A chave é '+r.pix)}}return}
  const pg=e.target.closest('[data-rvpg]'),cv=e.target.closest('[data-rvcv]'),ed=e.target.closest('[data-rved]');
  if(pg){pg.disabled=true;await pagarComissao(+pg.dataset.rvpg);return}
  if(cv){cv.disabled=true;try{await rvApi('convite',{id:+cv.dataset.rvcv});toast('E-mail enviado para o revendedor.');await rvCarregar()}catch(er){toast(er.message)}finally{cv.disabled=false}return}
  if(ed){const r=RV.find(x=>x.id===+ed.dataset.rved);r&&openR(r)}
});

/* ---------- eventos gerais ---------- */""")

# ---------- 11. convite do revendedor por e-mail ou WhatsApp ----------
troca('<dialog id="dI"><form id="fI" novalidate>',
      '<dialog id="dW" aria-labelledby="wT"><div class="wbox">\n'
      '  <div class="dh"><h3 id="wT">Mandar convite</h3><button type="button" class="ghost" data-close>Fechar</button></div>\n'
      '  <div class="db">\n'
      '    <div id="wEsc"><p class="hint" id="wInfo"></p>\n'
      '      <div class="wbt"><button type="button" class="primary" id="wWa">Por WhatsApp</button><button type="button" id="wEm">Por e-mail</button></div>\n'
      '      <p class="hint" id="wSemWa" hidden>Para mandar por WhatsApp, coloque o número dele em Editar.</p></div>\n'
      '    <div id="wPronto" hidden><p class="hint">A mensagem está pronta. Toque em <b>Abrir WhatsApp</b> e depois em enviar. Ela sai do seu WhatsApp. Se você gerar outro convite, o link desta mensagem deixa de funcionar.</p>\n'
      '      <textarea id="wTxt" readonly rows="10" aria-label="Mensagem do convite"></textarea>\n'
      '      <div class="wbt"><a class="wlk" id="wAbrir" target="_blank" rel="noopener">Abrir WhatsApp</a><button type="button" id="wCopiar">Copiar mensagem</button></div></div>\n'
      '  </div>\n'
      '</div></dialog>\n'
      '<dialog id="dI"><form id="fI" novalidate>')
troca('.vplot .p-empty{',
      '#dW{width:min(560px,96vw)}#dW .db{display:block}#dW .hint{margin:0 0 14px}\n'
      '.wbt{display:flex;gap:10px;flex-wrap:wrap;margin-top:6px}.wbt>*{flex:1 1 180px}\n'
      '.wlk{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:0 20px;border-radius:999px;border:2px solid #16a34a;background:#16a34a;color:#fff;font-weight:700;text-decoration:none}\n'
      '#wTxt{display:block;width:100%;padding:12px 14px;border:2px solid var(--line);border-radius:14px;background:var(--bg);color:var(--ink);font:14px/1.45 Montserrat,sans-serif;resize:vertical;margin-bottom:6px}\n'
      '@media(max-width:640px){#dW{height:auto;max-height:100vh;margin:auto 0 0;border-radius:24px 24px 0 0}}\n'
      '.vplot .p-empty{')
troca("""    if(novo&&j.revendedor.ativo){try{await rvApi('convite',{id:j.revendedor.id});msg+=' O convite foi para o e-mail dele.'}catch(er){msg+=' Não consegui mandar o convite: '+er.message}}
    toast(msg);await rvCarregar()}""",
"""    toast(msg);await rvCarregar();
    if(novo&&j.revendedor.ativo)abrirConvite(RV.find(x=>x.id===j.revendedor.id)||j.revendedor)}""")
troca("""  if(cv){cv.disabled=true;try{await rvApi('convite',{id:+cv.dataset.rvcv});toast('E-mail enviado para o revendedor.');await rvCarregar()}catch(er){toast(er.message)}finally{cv.disabled=false}return}""",
"""  if(cv){const r=RV.find(x=>x.id===+cv.dataset.rvcv);r&&abrirConvite(r);return}""")
troca("""$('rvList').addEventListener('click',async e=>{""",
"""let W=null;
function abrirConvite(r){
  W=r;const pr=String(r.nome||'').split(' ')[0],tw=String(r.whats||'').replace(/\\D/g,'').length>=10;
  $('wT').textContent=r.temSenha?`Link de senha para ${pr}`:`Mandar convite para ${pr}`;
  $('wInfo').textContent=r.temSenha?'Ele recebe um link para criar uma senha nova. O link vale 3 dias e só funciona uma vez.':'O convite leva o link para ele criar a senha e entrar no app. Lá ele completa o cadastro e o Pix. O link vale 3 dias e só funciona uma vez.';
  $('wWa').disabled=!tw;$('wSemWa').hidden=tw;$('wEsc').hidden=false;$('wPronto').hidden=true;$('dW').showModal();(tw?$('wWa'):$('wEm')).focus()}
$('wEm').onclick=async()=>{if(!W)return;$('wEm').disabled=true;
  const r=W;try{await rvApi('convite',{id:r.id,canal:'email'});$('dW').close();toast(`Convite enviado para ${r.email}.`)}catch(er){toast(er.message)}finally{$('wEm').disabled=false}};
$('wWa').onclick=async()=>{if(!W)return;$('wWa').disabled=true;
  try{const j=await rvApi('convite',{id:W.id,canal:'whats'});$('wTxt').value=j.texto;$('wAbrir').href='https://wa.me/'+j.whats+'?text='+encodeURIComponent(j.texto);$('wEsc').hidden=true;$('wPronto').hidden=false;$('wAbrir').focus()}
  catch(er){toast(er.message)}finally{$('wWa').disabled=false}};
$('wCopiar').onclick=async()=>{try{await navigator.clipboard.writeText($('wTxt').value);toast('Mensagem copiada. Cole no WhatsApp dele.')}catch{$('wTxt').select();toast('Selecionei a mensagem: copie e cole no WhatsApp.')}};
$('wAbrir').addEventListener('click',()=>setTimeout(()=>{$('dW').close();toast('Agora é só ele tocar no link e criar a senha.')},400));
$('dW').addEventListener('click',e=>{if(e.target.closest('[data-close]'))$('dW').close()});
$('dW').addEventListener('close',()=>{$('wTxt').value='';$('wAbrir').removeAttribute('href');W=null;rvCarregar().catch(()=>{})}); // não deixa o link na tela
$('rvList').addEventListener('click',async e=>{""")

# ---------- 12. revendedor no pedido do CRM (personalizados combinados pelo WhatsApp) ----------
troca('<option>Site</option><option>Outro</option></select></label>',
      '<option>Site</option><option>Revendedor</option><option>Outro</option></select></label>\n'
      '    <label class="s2">Revendedor (comissão)<select id="p_rev"><option value="">Nenhum</option></select></label>')
troca('    <p class="hint" id="pLote"></p>', '    <p class="hint" id="pRevH" hidden></p>\n    <p class="hint" id="pLote"></p>')
# pDoc: o formulário manda no revendedor (escolher "Nenhum" tira a comissão, se ainda não foi paga)
troca("  if(doc.revendedorId&&!doc.comissaoPaga)doc.comissao=",
      "  if('revendedorId' in d&&!doc.comissaoPaga){doc.revendedorId=String(d.revendedorId||'');doc.revendedorNome=doc.revendedorId?String(d.revendedorNome||''):'';doc.comissaoUnit=doc.revendedorId?num(d.comissaoUnit||10):0;if(!doc.revendedorId)doc.comissao=0}\n"
      "  if(doc.revendedorId&&!doc.comissaoPaga)doc.comissao=")
# resumo: lucro estimado já sem a comissão + aviso da comissão
troca("const l=$('pLucro');l.textContent=!m?'Escolha o modelo':pres?`Custo ${brl(cost)}`:brl(tot-cost);l.classList.toggle('neg',!!m&&!pres&&tot-cost<0);",
      "const cm=d.revendedorId&&!pres?(d.comissaoPaga?num(d.comissao):Math.round(q*num(d.comissaoUnit||10)*100)/100):0;\n"
      "  const l=$('pLucro');l.textContent=!m?'Escolha o modelo':pres?`Custo ${brl(cost)}`:brl(tot-cost-cm);l.classList.toggle('neg',!!m&&!pres&&tot-cost-cm<0);\n"
      "  $('pRevH').hidden=!d.revendedorId;if(d.revendedorId)$('pRevH').textContent=d.comissaoPaga?`Comissão de ${brl(num(d.comissao))} já paga para ${d.revendedorNome||'o revendedor'} em ${fmtD(d.comissaoPaga)}. Para trocar o revendedor, desfaça o pagamento na aba Revendedores.`:`${d.revendedorNome||'Revendedor'} ganha ${brl(cm)} de comissão (${brl(num(d.comissaoUnit||10))} × ${nf(q)}), liberada quando o pedido for pago. O pedido aparece no app dele.`;")
# lista de revendedores no select
troca("function openP(d){S.p=d;fillPMod();",
      "function fillPRev(){const d=S.p;if(!d)return;const sel=$('p_rev');\n"
      "  const L=RV.filter(r=>r.ativo||String(r.id)===String(d.revendedorId||''));\n"
      "  sel.innerHTML='<option value=\"\">Nenhum</option>'+L.map(r=>`<option value=\"${r.id}\">${esc(r.nome)} · ${esc(brl(r.comissao))} por unidade</option>`).join('')\n"
      "    +(d.revendedorId&&!L.some(r=>String(r.id)===String(d.revendedorId))?`<option value=\"${esc(d.revendedorId)}\">${esc(d.revendedorNome||'Revendedor')}</option>`:'');\n"
      "  sel.value=String(d.revendedorId||'');sel.disabled=!!d.comissaoPaga}\n"
      "function openP(d){S.p=d;fillPMod();fillPRev();if(!rvOk)rvCarregar().then(()=>{if(S.p===d)fillPRev()}).catch(()=>{});")
troca("  if(k==='modeloId'){const m=modById(t.value);",
      "  if(k==='rev'){delete d.rev;const r=RV.find(x=>String(x.id)===t.value);d.revendedorId=r?String(r.id):'';d.revendedorNome=r?r.nome:'';d.comissaoUnit=r?num(r.comissao):0;if(r&&(d.origem||'Pessoalmente')==='Pessoalmente'){d.origem='Revendedor';$('p_origem').value='Revendedor'}}\n"
      "  if(k==='modeloId'){const m=modById(t.value);")

troca("const d={id:p.id,loteId:p.loteId||'',entregue:p.entregue||'',data:p.data||''};",
      "const d={id:p.id,loteId:p.loteId||'',entregue:p.entregue||'',data:p.data||'',revendedorId:String(p.revendedorId||''),revendedorNome:p.revendedorNome||'',comissaoUnit:num(p.comissaoUnit||(p.revendedorId?10:0)),comissao:num(p.comissao),comissaoPaga:p.comissaoPaga||''};")

SAIDA.write_text(s, encoding='utf-8')
print('ok', SAIDA, len(s))
