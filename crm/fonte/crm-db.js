/* Adaptador do banco do CRM: mesma interface que o CRM usava no Claude
   (collection().onSnapshot / doc().set / doc().delete), agora falando com api.php no servidor da Billie Billie.
   Atualiza a tela a cada 12 s, ao voltar para a aba e logo depois de cada gravação. */
window.crmDb = (() => {
  const CSRF = document.querySelector('meta[name="crm-csrf"]')?.content || '';
  const NOMES = ['insumos', 'canecas', 'modelos', 'pedidos'];
  const dados = Object.fromEntries(NOMES.map((n) => [n, new Map()]));
  const subs = Object.fromEntries(NOMES.map((n) => [n, []]));
  let versao = 0, carregado = false, rodando = null, timer = null, ligado = false;
  const INTERVALO = 12000;

  const novoId = () => { const a = 'abcdefghijklmnopqrstuvwxyz0123456789', r = crypto.getRandomValues(new Uint8Array(20)); return Array.from(r, (x) => a[x % 36]).join(''); };
  const copia = (o) => JSON.parse(JSON.stringify(o));

  async function chamar(metodo, acao, corpo) {
    let r;
    try {
      r = await fetch('api.php?acao=' + acao, { method: metodo, credentials: 'same-origin', cache: 'no-store',
        headers: { 'Content-Type': 'application/json', 'X-CSRF': CSRF }, body: corpo ? JSON.stringify(corpo) : undefined });
    } catch { throw { code: 'unavailable', message: 'Sem conexão' }; }
    if (r.status === 401) { location.href = 'login.php'; throw { code: 'unauthenticated' }; }
    const j = await r.json().catch(() => null);
    if (!r.ok || !j) throw { code: (j && j.code) || 'unavailable', message: j && j.erro };
    return j;
  }

  function avisar(nomes) {
    for (const n of nomes) {
      const docs = Array.from(dados[n], ([id, d]) => ({ id, data: () => d }));
      const snap = { docs, metadata: { fromCache: false } };
      for (const s of subs[n]) { try { s.cb(snap); } catch (e) { console.error(e); } }
    }
  }

  function sincronizar() {
    if (rodando) return rodando;
    rodando = (async () => {
      const j = await chamar('GET', 'sync&since=' + (carregado ? versao : 0));
      const mudou = new Set(carregado ? [] : NOMES);
      if (!carregado) for (const n of NOMES) dados[n].clear();
      for (const r of j.docs) {
        const m = dados[r.col]; if (!m) continue;
        if (r.apagado) m.delete(r.id); else m.set(r.id, r.doc);
        mudou.add(r.col);
      }
      versao = j.versao; carregado = true;
      avisar([...mudou]);
    })().catch((e) => {
      for (const n of NOMES) for (const s of subs[n]) { try { s.err && s.err(e); } catch {} }
    }).finally(() => { rodando = null; });
    return rodando;
  }

  function ligar() {
    if (ligado) return; ligado = true;
    const agendar = () => { clearTimeout(timer); timer = setTimeout(async () => { if (!document.hidden) await sincronizar(); agendar(); }, INTERVALO); };
    document.addEventListener('visibilitychange', () => { if (!document.hidden) sincronizar(); });
    window.addEventListener('focus', () => sincronizar());
    sincronizar(); agendar();
  }

  function colecao(nome) {
    if (!dados[nome]) throw new Error('Coleção desconhecida: ' + nome);
    return {
      onSnapshot(cb, err) {
        const s = { cb, err }; subs[nome].push(s);
        if (carregado) setTimeout(() => avisar([nome]), 0);
        ligar();
        return () => { subs[nome] = subs[nome].filter((x) => x !== s); };
      },
      doc(id) {
        const ref = {
          id: id || novoId(),
          async set(obj) {
            const doc = copia(obj); delete doc.id;
            const antes = dados[nome].get(ref.id);
            dados[nome].set(ref.id, doc); avisar([nome]);          // aparece na hora
            try { await chamar('POST', 'set', { col: nome, id: ref.id, doc }); }
            catch (e) { if (antes) dados[nome].set(ref.id, antes); else dados[nome].delete(ref.id); avisar([nome]); throw e; }
            sincronizar();
          },
          async delete() {
            const antes = dados[nome].get(ref.id);
            dados[nome].delete(ref.id); avisar([nome]);
            try { await chamar('POST', 'delete', { col: nome, id: ref.id }); }
            catch (e) { if (antes) { dados[nome].set(ref.id, antes); avisar([nome]); } throw e; }
            sincronizar();
          },
        };
        return ref;
      },
    };
  }
  return { collection: colecao };
})();
