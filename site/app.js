(() => {
  const CFG = window.BILLIE_CONFIG;
  const { mugSVG, ARTS, MUGS, esc } = window.BILLIE_MUG;
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const brl = (v) => v.toLocaleString("pt-BR", { style: "currency", currency: "BRL" });
  const byId = Object.fromEntries(CFG.produtos.map((p) => [p.id, p]));
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const CATS = CFG.categorias;
  const COLS = Object.fromEntries(CATS.map((c) => [c.id, c.nome]));
  const catOf = Object.fromEntries(CATS.map((c) => [c.id, c]));
  const colLabel = (p) => p.colecao || COLS[p.col] || "";
  const ICON = (id, cls) => (window.BILLIE_ICONS ? window.BILLIE_ICONS.svg(id, cls) : "");

  // Foto real (mockup) se existir; senão, caneca ilustrativa
  const visual = (p, cls = "") => p.foto
    ? `<img class="${cls}" src="${esc(p.foto)}" alt="${esc(p.alt || "")}" loading="lazy">`
    : `<div class="${cls}">${mugSVG(p.mug, ARTS[p.art] ? ARTS[p.art]() : "")}</div>`;
  // Frente + verso: a caneca "gira" ao passar o mouse (ou com um toque no celular)
  const versoArt = (p) => (ARTS[p.artVerso] || ARTS.verso)();
  const back = (p, cls = "pic") => p.fotoVerso
    ? `<img class="${cls}" src="${esc(p.fotoVerso)}" alt="" loading="lazy">`
    : `<div class="${cls} pic-mirror">${mugSVG(p.mug, `<g transform="scale(-1 1)">${versoArt(p)}</g>`)}</div>`;
  const faces = (p) => `
    <div class="face face-front">${visual(p, "pic")}</div>
    <div class="face face-back" aria-hidden="true">${back(p)}</div>
    <span class="turn-hint" aria-hidden="true"><b>↻</b> <span class="th-v">verso</span><span class="th-f">frente</span></span>`;
  // Preço no Pix: precoPix da caneca (ou o desconto % geral, se houver)
  const pixOf = (p) => p.precoPix ?? p.preco * (1 - (CFG.descontoPix || 0));
  const hasPix = (p) => pixOf(p) < p.preco - 0.001;

  /* ---------- Natal: pisca-pisca no topo e gorro no logo ---------- */
  if (CFG.natal && new Date().toLocaleDateString("sv-SE", { timeZone: "America/Sao_Paulo" }) <= CFG.natal) {
    document.documentElement.classList.add("natal");
    $(".header").insertAdjacentHTML("beforeend", `<div class="xmas" aria-hidden="true">${"<i></i>".repeat(48)}</div>`);
    $(".brand").insertAdjacentHTML("beforeend", `<svg class="gorro" viewBox="0 0 64 52" aria-hidden="true">
      <path d="M8 40C10 22 22 6 40 6c10 0 16 8 18 20-6-6-12-7-15-3-4 5-2 12-1 17Z" fill="#FC4436" stroke="#3F0941" stroke-width="3" stroke-linejoin="round"/>
      <rect x="3" y="36" width="44" height="13" rx="6.5" fill="#fff" stroke="#3F0941" stroke-width="3"/>
      <circle cx="56" cy="29" r="7" fill="#fff" stroke="#3F0941" stroke-width="3"/></svg>`);
  }

  /* ---------- Aviso do topo ---------- */
  // aviso pode ser texto ou { texto, de, ate } (datas AAAA-MM-DD, valem o dia inteiro)
  const hoje = new Date().toLocaleDateString("sv-SE", { timeZone: "America/Sao_Paulo" });
  const AVISOS = CFG.avisos.filter((a) => typeof a === "string" || ((!a.de || hoje >= a.de) && (!a.ate || hoje <= a.ate)))
    .map((a) => (typeof a === "string" ? a : a.texto));
  let ai = 0;
  const ann = $("#announce");
  ann.textContent = AVISOS[0];
  setInterval(() => {
    ann.classList.add("out");
    setTimeout(() => { ai = (ai + 1) % AVISOS.length; ann.textContent = AVISOS[ai]; ann.classList.remove("out"); }, 300);
  }, 4000);

  /* ---------- Carrossel principal ---------- */
  const hero = $(".hero"), track = $("#heroTrack"), tabs = $("#heroTabs");
  const B = CFG.banners;
  track.innerHTML = B.map((b, i) => {
    const [a, l, r] = b.canecas.map((id) => byId[id]);
    const min = Math.min(...b.canecas.map((id) => pixOf(byId[id])));
    const minPix = b.canecas.some((id) => hasPix(byId[id]));
    return `
    <article class="slide${b.giroCor === "arco" ? " arco" : ""}" id="slide-${i}" role="tabpanel" aria-roledescription="slide" aria-label="${i + 1} de ${B.length}" style="--bg:${b.fundo};--ink:${b.tinta};--accent:${b.destaque}${b.giroCor && b.giroCor !== "arco" ? `;--giro:${b.giroCor}` : ""}">
      <div class="slide-copy">
        <h2 class="slide-title">${esc(b.titulo)}${b.giro ? `<span class="giro-w" aria-hidden="true">${b.giro.map((id, k) => `<span${k ? "" : ' class="on"'}>${esc(b.giroRotulos?.[k] || byId[id].nome)}</span>`).join("")}</span>` : ""}</h2>
        <p class="slide-text">${esc(b.texto)}</p>
        ${b.link ? "" : `<p class="slide-price">a partir de <strong>${brl(min)}</strong>${minPix ? " no Pix" : ""}</p>`}
        <a class="btn btn-slide" ${b.link ? `href="${esc(b.link)}"` : `href="#loja" data-filter-link="${b.colecao}"`}>${esc(b.cta)}</a>
      </div>
      <div class="slide-stage">
        <span class="blob" aria-hidden="true"></span>
        <span class="spark s1" aria-hidden="true"></span>
        <span class="spark s2" aria-hidden="true"></span>
        <div class="sm sm-l" data-pv="${l.id}">${visual(l)}</div>
        <div class="sm sm-r" data-pv="${r.id}">${visual(r)}</div>
        <div class="sm sm-main" data-pv="${a.id}"><div class="float">${b.giro
          ? `<div class="giro-mugs">${b.giro.map((id, k) => `<img class="gm${k ? "" : " on"}" src="${esc(byId[id].foto)}" alt="${k ? "" : esc(byId[id].alt || "")}"${k ? ' loading="lazy"' : ""}>`).join("")}</div>`
          : visual(a)}</div></div>
        <div class="tag">
          <span><b class="tag-n">${esc(a.nome)}</b>${brl(a.preco)}</span>
          <button type="button" data-add="${a.id}" aria-label="Adicionar ${esc(a.nome)} à sacola">+</button>
        </div>
      </div>
    </article>`;
  }).join("");
  tabs.innerHTML = B.map((b, i) => `
    <button type="button" role="tab" class="tab" aria-controls="slide-${i}" aria-selected="${!i}">
      <span class="tab-label">${esc(b.aba || COLS[b.colecao])}</span><span class="bar"><i></i></span>
    </button>`).join("");

  const slides = $$(".slide", track), tabBtns = $$(".tab", tabs);
  const DUR = 6500;
  let cur = 0, timer = null, paused = false;
  function go(n) {
    cur = (n + B.length) % B.length;
    slides.forEach((s, i) => { s.classList.toggle("on", i === cur); s.setAttribute("aria-hidden", i !== cur); s.inert = i !== cur; });
    tabBtns.forEach((t, i) => { t.setAttribute("aria-selected", i === cur); t.classList.toggle("on", i === cur); });
    hero.style.setProperty("--hero-bg", B[cur].fundo);
    hero.style.setProperty("--hero-ink", B[cur].tinta);
    hero.style.setProperty("--hero-accent", B[cur].destaque);
    restart();
  }
  function restart() {
    clearTimeout(timer);
    tabBtns.forEach((t) => { const i = $("i", t); i.style.animation = "none"; void i.offsetWidth; i.style.animation = ""; });
    if (!paused && !reduce) timer = setTimeout(() => go(cur + 1), DUR);
  }
  function setPaused(p) {
    paused = p;
    hero.classList.toggle("paused", p);
    $("#heroPause").setAttribute("aria-label", p ? "Continuar carrossel" : "Pausar carrossel");
    p ? clearTimeout(timer) : restart();
  }
  hero.style.setProperty("--dur", DUR + "ms");
  if (reduce) setPaused(true);
  tabBtns.forEach((t, i) => t.addEventListener("click", () => go(i)));
  $("#heroPrev").addEventListener("click", () => go(cur - 1));
  $("#heroNext").addEventListener("click", () => go(cur + 1));
  $("#heroPause").addEventListener("click", () => setPaused(!paused));
  hero.addEventListener("keydown", (e) => {
    if (e.key === "ArrowRight") go(cur + 1);
    if (e.key === "ArrowLeft") go(cur - 1);
  });
  let hold = false;
  hero.addEventListener("pointerenter", (e) => { if (e.pointerType === "mouse" && !paused) { hold = true; clearTimeout(timer); hero.classList.add("paused"); } });
  hero.addEventListener("pointerleave", () => { if (hold) { hold = false; hero.classList.remove("paused"); restart(); } });
  let sx = null;
  track.addEventListener("pointerdown", (e) => { sx = e.clientX; });
  track.addEventListener("pointerup", (e) => {
    if (sx === null) return;
    const dx = e.clientX - sx; sx = null;
    if (Math.abs(dx) > 50) { go(cur + (dx < 0 ? 1 : -1)); swiped = true; setTimeout(() => (swiped = false), 400); }
  });
  let swiped = false; // depois de arrastar o banner, o "clique" não abre a caneca
  track.addEventListener("click", (e) => { if (swiped) { e.stopPropagation(); swiped = false; } }, true);
  go(0);

  // Slide com "giro": troca a palavra e a caneca do meio a cada 1,9 s (só com o slide na tela)
  B.forEach((b, i) => {
    if (!b.giro || reduce) return;
    const s = slides[i], ws = $$(".giro-w > span", s), ms = $$(".gm", s), add = $(".tag button", s), tn = $(".tag-n", s), main = $(".sm-main", s);
    let k = 0;
    setInterval(() => {
      if (cur !== i || hero.classList.contains("paused") || document.hidden) return;
      const prev = k; k = (k + 1) % b.giro.length;
      ws[prev].classList.replace("on", "out"); setTimeout(() => ws[prev].classList.remove("out"), 450);
      ws[k].classList.add("on");
      ms[prev].classList.remove("on"); ms[k].classList.add("on");
      const p = byId[b.giro[k]];
      tn.textContent = p.nome; add.dataset.add = p.id; main.dataset.pv = p.id; add.setAttribute("aria-label", `Adicionar ${p.nome} à sacola`);
    }, 1900);
  });

  /* ---------- Faixa em movimento ---------- */
  const words = [...CFG.avisos.filter((a) => typeof a === "string"), ...CATS.filter((c) => c.status !== "em-breve").map((c) => c.nome)];
  const run = words.map((w) => `<span>${esc(w)}</span><i></i>`).join("");
  $("#ticker").innerHTML = run + run;

  /* ---------- Categorias ---------- */
  const countIn = (id) => CFG.produtos.filter((p) => p.col === id).length;
  const catStatus = (c) => c.status === "personalizavel" ? "Personalize" : c.status === "em-breve" ? "Em breve" : `${countIn(c.id)} ${countIn(c.id) === 1 ? "modelo" : "modelos"}`;
  const TONES = [["#FEE33F", "#FC4436"], ["#F3E8F3", "#FEE33F"], ["#FFDCD6", "#FC4436"]];
  // carrossel: primeiro as categorias com canecas, depois "Crie sua caneca", depois as que estão chegando
  const ORD = { ativa: 0, personalizavel: 1, "em-breve": 2 };
  // categorias sem canecas ("em-breve") ficam escondidas até ganharem modelos
  const catsVis = CATS.filter((c) => c.status === "personalizavel" || (c.status === "ativa" && countIn(c.id)));
  const catsRow = catsVis.map((c, i) => [c, i]).sort((a, b) => (ORD[a[0].status] ?? 3) - (ORD[b[0].status] ?? 3) || a[1] - b[1]).map(([c]) => c);
  $("#occRow").innerHTML = catsRow.map((c, i) => `
    <li class="occ-li"><a ${c.status === "personalizavel" ? `href="#sob-encomenda"` : `href="#loja" data-filter-link="${c.id}"`} class="occ occ-${c.status}${c.nome.split(" ").some((w) => w.length > 10) ? " occ-long" : ""}" style="--tone:${TONES[i % 3][0]};--acc:${TONES[i % 3][1]}">
      <span class="occ-pic">${ICON(c.id, "occ-ico") || `<span class="occ-emoji" aria-hidden="true">${c.emoji}</span>`}</span>
      <span class="occ-name">${esc(c.nome)}</span>
      <span class="occ-status">${catStatus(c)}</span>
    </a></li>`).join("");
  // poucas categorias: fileira fixa e centralizada (sem carrossel, que repetiria as mesmas)
  if (catsRow.length < 9) { $("#categorias").classList.add("occ-static"); $("#occView").dataset.static = "1"; }

  /* ---------- Produtos ---------- */
  const card = (p) => `
    <li class="card" data-col="${[p.col, ...(p.tambemEm || [])].join(" ")}" data-name="${esc([p.nome, p.titulo, p.sku, ...(p.palavras || [])].filter(Boolean).join(" ").toLowerCase())}">
      <div class="card-pic">
        ${p.selo ? `<span class="selo${p.selo === "Mais vendida" ? " selo-hot" : ""}">${esc(p.selo)}</span>` : ""}
        <div class="turn" data-pv="${p.id}">${faces(p)}</div>
        <button type="button" class="quick" data-add="${p.id}">Adicionar à sacola</button>
      </div>
      <h3><button type="button" class="pv-link" data-pv="${p.id}">${esc(p.nome)}</button></h3>
      <p class="card-meta">${p.personalizar ? `Com seu nome no ${esc((p.personalizar.campo || "").replace(/^Nome no /i, "")) || "crachá"}` : esc(MUGS[p.mug].label)}</p>
      <p class="card-price"><strong>${brl(p.preco)}</strong> ${hasPix(p) ? `<span>${brl(pixOf(p))} no Pix</span>` : ""}</p>
    </li>`;
  // Carrossel "As mais vendidas": cards coloridos e inclinados (o movimento fica em slider.js)
  const TAGS = { engracadas: ["#7C3AED", "#fff"], amor: ["#E83E8C", "#fff"], familia: ["#FC4436", "#fff"], amizade: ["#FF8A00", "#fff"], pet: ["#B45309", "#fff"], fe: ["#2F6BFF", "#fff"], profissoes: ["#0E7490", "#fff"], esportes: ["#1FA463", "#fff"], anime: ["#DB2777", "#fff"], geek: ["#4338CA", "#fff"], infantil: ["#F59E0B", "#3F0941"], aniversarios: ["#C2185B", "#fff"], inspiracao: ["#FEE33F", "#3F0941"], cafe: ["#7A4A2A", "#fff"], datas: ["#15803D", "#fff"], squeezes: ["#1D4ED8", "#fff"], personalizada: ["#3F0941", "#FEE33F"] };
  const lum = (hex) => { const n = parseInt(hex.slice(1), 16); const c = [n >> 16, (n >> 8) & 255, n & 255].map((v) => { v /= 255; return v <= .03928 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4; }); return .2126 * c[0] + .7152 * c[1] + .0722 * c[2]; };
  const bcard = (p) => {
    const bg = p.cor || "#F3E8F3", dark = lum(bg) < .3, [tb, tc] = TAGS[p.col] || ["#3F0941", "#fff"];
    return `
    <li class="bc" style="--bc:${bg};--bc-ink:${dark ? "#fff" : "#3F0941"};--spark:${bg === "#FC4436" ? "#FEE33F" : "#FC4436"}">
      <article class="bc-item">
        <div class="bc-inner">
          <span class="bc-handle" aria-hidden="true"></span>
          <span class="bc-spark" aria-hidden="true"></span>
          <span class="bc-tab" aria-hidden="true"></span>
          <div class="bc-card">
            <div class="bc-pic turn" data-pv="${p.id}">${p.selo ? `<span class="bc-selo">${esc(p.selo)}</span>` : ""}${faces(p)}</div>
            <div class="bc-tags"><span style="background:${tb};color:${tc}">${esc(colLabel(p))}</span><span class="bc-price">${brl(p.preco)}</span></div>
            <h3><button type="button" class="pv-link" data-pv="${p.id}">${esc(p.nome)}</button></h3>
            <p>${esc(p.desc || "")}</p>
          </div>
          <div class="bc-cta">
            <button type="button" class="bc-add" data-add="${p.id}">Adicionar à sacola</button>
            <button type="button" class="bc-plus" data-add="${p.id}" aria-label="Adicionar ${esc(p.nome)} à sacola">+</button>
          </div>
        </div>
      </article>
    </li>`;
  };
  $("#bestRow").innerHTML = CFG.maisVendidas.map((id) => bcard(byId[id])).join("");
  // Destaque do momento (config.destaque): fotos das pessoas com a caneca (o movimento fica em slider.js)
  const sqRow = $("#sqRow"), D = CFG.destaque || { colecao: "sotaque" };
  if (sqRow) {
    const set = (id, v, attr) => { const el = $("#" + id); if (el && v) attr ? el.setAttribute(attr, v) : (el.textContent = v); };
    set("sqKicker", D.selo); set("sqNote", D.nota); set("sqMore", D.botao); set("sqMore", D.colecao, "data-filter-link"); set("navDestaque", D.menu);
    if (D.titulo) $("#sq-t").innerHTML = `${esc(D.titulo)}${D.tituloDestaque ? ` <span>${esc(D.tituloDestaque)}</span>` : ""}`;
    const SQ = ["#FEE33F", "#FC4436", "#F3E8F3"];
    const foto = (p) => p.retrato || (p.fotos && p.fotos[0] && p.fotos[0].src) || p.foto;
    sqRow.innerHTML = CFG.produtos.filter((p) => (p.col === D.colecao || (p.tambemEm || []).includes(D.colecao)) && foto(p)).map((p, i) => {
      const v = (p.descricao || []).join(" ").match(/No verso: “(.+?)”/), [w, ...rest] = (v ? v[1] : p.desc || "").split(":");
      const bg = SQ[i % 3], ink = bg === "#FC4436" ? "#fff" : "#3F0941";
      return `
    <li class="bc sq" style="--sq:${bg};--sq-ink:${ink}">
      <article class="bc-item sq-item">
        <button type="button" class="sq-card" data-pv="${p.id}" aria-label="Ver a caneca ${esc(p.nome)}">
          <span class="sq-top">
            <span class="sq-photo"><img src="${esc(foto(p))}" alt="${esc((p.fotos && p.fotos[0] && p.fotos[0].alt) || p.nome)}" loading="lazy" draggable="false"></span>
            ${p.regiao ? `<span class="sq-reg">${esc(p.regiao)}</span>` : ""}
            <img class="sq-mug" src="${esc(p.fotoVerso || p.foto)}" alt="" loading="lazy" draggable="false">
          </span>
          <span class="sq-txt">
            <strong>${esc(p.nome)}</strong>
            <span>${rest.length ? `<b>${esc(w)}:</b>${esc(rest.join(":"))}` : esc(w)}</span>
            <span class="sq-go">Ver caneca · ${brl(p.precoPix || p.preco)} no Pix</span>
          </span>
        </button>
      </article>
    </li>`;
    }).join("");
  }
  $("#grid").innerHTML = CFG.produtos.map(card).join("");
  // Vitrine "Todas": poucas canecas de cada categoria + botão "ver mais" (a quantidade visível acompanha as colunas, no CSS)
  const PREV = 6;
  $("#groups").innerHTML = CATS.filter((c) => c.status === "ativa" && countIn(c.id)).map((c) => {
    const ps = CFG.produtos.filter((p) => p.col === c.id), n = ps.length;
    return `
    <section class="grp" aria-labelledby="grp-${c.id}">
      <div class="grp-head">
        <h3 id="grp-${c.id}">${ICON(c.id, "grp-ico")}${esc(c.nome)}</h3>
        <span class="grp-count">${n} ${n === 1 ? "modelo" : "modelos"}</span>
      </div>
      <ul class="product-grid grp-grid">${ps.slice(0, PREV).map(card).join("")}</ul>
      ${n > 4 ? `<p class="grp-foot"><button type="button" class="btn btn-plum grp-more" data-filter-go="${c.id}">${esc(c.verTodas ? c.verTodas.replace("{n}", n) : `Ver todas as ${n} canecas`)} <span aria-hidden="true">→</span></button></p>` : ""}
    </section>`;
  }).join("");

  // Na janela da caneca, um toque na foto vira para o verso (nas vitrines, o clique abre a caneca)
  document.addEventListener("click", (e) => {
    const tn = e.target.closest(".pv .turn");
    if (tn && !e.target.closest("button")) tn.classList.toggle("verso");
  });

  $$("[data-mugs]").forEach((el) => {
    el.innerHTML = el.dataset.mugs.split(",").map((id) => visual(byId[id], "pm")).join("");
  });

  $$("[data-scroll]").forEach((b) => b.addEventListener("click", () => {
    const row = document.getElementById(b.dataset.scroll);
    row.scrollBy({ left: +b.dataset.dir * row.clientWidth * 0.8, behavior: reduce ? "auto" : "smooth" });
  }));

  // Filtros e busca
  const chips = $("#chips");
  chips.innerHTML = [{ id: "todas", nome: "Todas" }, ...catsVis.filter((c) => c.status !== "personalizavel")].map((c, i) =>
    `<button type="button" class="chip${i ? "" : " on"}${c.status === "em-breve" ? " chip-soon" : ""}" data-col="${c.id}" aria-pressed="${!i}">${c.emoji ? ICON(c.id, "chip-ico") : ""}${esc(c.nome)}</button>`).join("");
  let col = "todas", q = "";
  function applyFilter() {
    const grouped = col === "todas" && !q;
    $("#groups").hidden = !grouped; $("#grid").hidden = grouped;
    let n = grouped ? 1 : 0;
    if (!grouped) $$("#grid .card").forEach((c) => {
      const ok = (col === "todas" || c.dataset.col.split(" ").includes(col)) && (!q || c.dataset.name.includes(q));
      c.hidden = !ok; n += ok;
    });
    const soon = catOf[col] && catOf[col].status === "em-breve" && !q;
    $("#empty").innerHTML = soon
      ? `<b>${esc(catOf[col].nome)}: em breve!</b> Os primeiros modelos estão saindo do forno. Siga <a href="${esc(CFG.instagram)}" target="_blank" rel="noopener">@billiebillie.br</a> para ver primeiro, ou <a href="#sob-encomenda">peça uma caneca personalizada</a>.`
      : "Nenhuma caneca encontrada. Tente outra palavra ou veja todas as categorias.";
    $("#empty").hidden = n > 0;
    $$(".chip", chips).forEach((c) => { const on = c.dataset.col === col; c.classList.toggle("on", on); c.setAttribute("aria-pressed", on); });
  }
  chips.addEventListener("click", (e) => { const c = e.target.closest(".chip"); if (c) { col = c.dataset.col; applyFilter(); } });
  $("#groups").addEventListener("click", (e) => {
    const b = e.target.closest("[data-filter-go]");
    if (!b) return;
    col = b.dataset.filterGo; q = ""; $("#search").value = ""; applyFilter();
    const y = $("#loja-t").getBoundingClientRect().top + scrollY - ($(".header").offsetHeight + 16);
    window.BILLIE_LENIS ? window.BILLIE_LENIS.scrollTo(y, { duration: .9 }) : scrollTo({ top: y, behavior: reduce ? "auto" : "smooth" });
  });
  applyFilter();
  document.addEventListener("click", (e) => {
    const l = e.target.closest("[data-filter-link]");
    if (l) { col = l.dataset.filterLink; q = ""; $("#search").value = ""; applyFilter(); }
  });
  $("#search").addEventListener("input", (e) => {
    q = e.target.value.trim().toLowerCase(); col = "todas"; applyFilter();
    if (q.length === 1) $("#loja").scrollIntoView({ behavior: reduce ? "auto" : "smooth" });
  });

  /* ---------- Menu mobile ---------- */
  const menuBtn = $(".menu-btn"), nav = $("#mainNav");
  menuBtn.addEventListener("click", () => {
    const open = nav.classList.toggle("open");
    menuBtn.setAttribute("aria-expanded", open);
  });
  nav.addEventListener("click", (e) => { if (e.target.closest("a")) { nav.classList.remove("open"); menuBtn.setAttribute("aria-expanded", "false"); } });

  /* ---------- Sacola ---------- */
  const KEY = "billie-sacola-v2";
  const form = $("#coForm");
  let bag = [];
  try { bag = JSON.parse(localStorage.getItem(KEY)) || []; } catch { bag = []; }
  bag = bag.filter((i) => byId[i.id] && (!byId[i.id].personalizar || i.nome));
  const save = () => { try { localStorage.setItem(KEY, JSON.stringify(bag)); } catch {} };

  document.addEventListener("click", (e) => {
    const b = e.target.closest("[data-add]");
    if (!b) return;
    const p = byId[b.dataset.add];
    let nome = "";
    if (p.personalizar) {
      const inp = b.closest(".pv") && $("#pvNome");
      if (!inp) { openPV(p); setTimeout(() => $("#pvNome")?.focus(), 60); return; }
      nome = inp.value.trim().replace(/\s+/g, " ");
      if (!nome) { inp.setAttribute("aria-invalid", "true"); inp.focus(); toast(`Escreva o ${(p.personalizar.campo || "nome").toLowerCase()} antes de adicionar`); return; }
      inp.removeAttribute("aria-invalid");
    }
    const f = bag.find((i) => i.id === p.id && (i.nome || "") === nome);
    f ? f.qtd++ : bag.push(nome ? { id: p.id, qtd: 1, nome } : { id: p.id, qtd: 1 });
    save(); renderBag(); toast(`${p.nome}${nome ? ` (${nome})` : ""} foi para a sacola`);
    const c = $(".bag-count"); c.classList.remove("bump"); void c.offsetWidth; c.classList.add("bump");
  });
  document.addEventListener("keydown", (e) => { if (e.key === "Enter" && e.target.id === "pvNome") { e.preventDefault(); $(".pv .pv-add")?.click(); } });
  function renderBag() {
    const count = bag.reduce((n, i) => n + i.qtd, 0);
    const total = bag.reduce((s, i) => s + byId[i.id].preco * i.qtd, 0);
    const totalPix = bag.reduce((s, i) => s + pixOf(byId[i.id]) * i.qtd, 0);
    $(".bag-count").textContent = count;
    $("#bagItems").innerHTML = bag.map((i, k) => {
      const p = byId[i.id];
      return `<li>
        <div class="bag-pic">${visual(p)}</div>
        <div class="bag-info"><strong>${esc(p.nome)}</strong><small>${i.nome ? `${esc(p.personalizar?.campo || "Nome")}: <b>${esc(i.nome)}</b>` : esc(MUGS[p.mug].label)}</small><span>${brl(p.preco)}</span></div>
        <div class="qty" role="group" aria-label="Quantidade de ${esc(p.nome)}">
          <button type="button" data-q="${k}" data-d="-1" aria-label="Diminuir">−</button><output>${i.qtd}</output><button type="button" data-q="${k}" data-d="1" aria-label="Aumentar">+</button>
        </div></li>`;
    }).join("");
    $("#bagEmpty").hidden = count > 0;
    $("#bagFoot").hidden = count === 0 || !form.hidden;
    $("#subtotal").textContent = brl(total);
    $("#pixLine").textContent = totalPix < total - 0.001 ? `ou ${brl(totalPix)} no Pix` : "";
    if (!count && !form.hidden) showCheckout(false);
    else if (!form.hidden) renderCheckout();
  }
  $("#bagItems").addEventListener("click", (e) => {
    const b = e.target.closest("[data-q]"); if (!b) return;
    const i = bag[+b.dataset.q]; i.qtd += +b.dataset.d;
    if (i.qtd <= 0) bag.splice(+b.dataset.q, 1);
    save(); renderBag();
  });
  const drawer = $("#sacola"), scrim = $("#scrim"), bagBtn = $(".bag-btn");
  const openBag = () => { drawer.classList.add("open"); drawer.setAttribute("aria-hidden", "false"); scrim.hidden = false; bagBtn.setAttribute("aria-expanded", "true"); drawer.focus(); };
  const closeBag = () => { drawer.classList.remove("open"); drawer.setAttribute("aria-hidden", "true"); scrim.hidden = true; bagBtn.setAttribute("aria-expanded", "false"); };
  bagBtn.addEventListener("click", openBag);
  $("#closeBag").addEventListener("click", () => { closeBag(); bagBtn.focus(); });
  scrim.addEventListener("click", closeBag);
  $$("[data-close-bag]").forEach((a) => a.addEventListener("click", closeBag));
  document.addEventListener("keydown", (e) => { if (e.key === "Escape" && drawer.classList.contains("open")) { closeBag(); bagBtn.focus(); } });

  /* ---------- Detalhes da caneca (janela) ---------- */
  const pv = $("#pv"), pvBody = $("#pvBody");
  const slugOf = (p) => p.slug || p.id;
  const baseTitle = document.title, metaDesc = $('meta[name="description"]'), baseDesc = metaDesc?.content || "";
  function openPV(p, push = true) {
    const [tb, tc] = TAGS[p.col] || ["#3F0941", "#fff"];
    const specs = [["Material", p.material || "Cerâmica"], ["Capacidade", p.capacidade || "325 ml"],
      ["Estampa", p.estampa || "Frente e verso"], ["Técnica", p.tecnica || "Sublimação"],
      [p.corCaneca ? "Cor" : "Modelo", p.corCaneca || MUGS[p.mug].label], ["Código", p.sku]].filter(([, v]) => v);
    const text = p.descricao || [p.desc || "Caneca Billie Billie, feita sob pedido com estampa que não desbota."];
    pvBody.innerHTML = `
      <button type="button" class="pv-close" data-pv-close aria-label="Fechar">×</button>
      <div class="pv-gal">
        <div class="pv-stage turn" style="--bc:${p.cor || "#F3E8F3"}">${p.selo ? `<span class="bc-selo">${esc(p.selo)}</span>` : ""}${faces(p)}${(p.fotos || []).map((f, i) => `<img class="pv-photo" data-photo="${i}" src="${esc(f.src)}" alt="${esc(f.alt || "")}" loading="lazy">`).join("")}</div>
        <div class="pv-thumbs" role="group" aria-label="Fotos do produto">
          <button type="button" data-side="frente" aria-pressed="true">${visual(p, "pic")}<span>Frente</span></button>
          <button type="button" data-side="verso" aria-pressed="false">${back(p)}<span>Verso</span></button>
          ${(p.fotos || []).map((f, i) => `<button type="button" data-side="foto-${i}" aria-pressed="false"><img class="pv-tp" src="${esc(f.src)}" alt="" loading="lazy"><span>${esc(f.legenda || "Foto")}</span></button>`).join("")}
        </div>
      </div>
      <div class="pv-info">
        <p class="pv-tags"><span style="background:${tb};color:${tc}">${esc(colLabel(p))}</span>${p.categoria && p.categoria !== colLabel(p) ? `<span>${esc(p.categoria)}</span>` : ""}</p>
        <h2 id="pvTitle">${esc(p.titulo || p.nome)}</h2>
        <p class="pv-price"><strong>${brl(p.preco)}</strong>${hasPix(p) ? ` <span>${brl(pixOf(p))} no Pix</span>` : ""}</p>
        <div class="pv-desc">${text.map((t) => Array.isArray(t)
          ? `<ul>${t.map((li) => `<li>${esc(li)}</li>`).join("")}</ul>`
          : `<p>${esc(t)}</p>`).join("")}</div>
        ${p.personalizar ? `<div class="pv-perso">
          <label for="pvNome">${esc(p.personalizar.campo || "Nome")}</label>
          <input id="pvNome" type="text" maxlength="${p.personalizar.max || 24}" autocomplete="off" placeholder="Ex.: ${esc(p.personalizar.exemplo || "")}" aria-describedby="pvNomeAj">
          <small id="pvNomeAj">Imprimimos exatamente como você escrever, com acentos e abreviações.</small>
        </div>` : ""}
        <button type="button" class="btn btn-coral pv-add" data-add="${p.id}">Adicionar à sacola</button>
        <dl class="pv-specs">${specs.map(([k, v]) => `<div><dt>${k}</dt><dd>${esc(v)}</dd></div>`).join("")}</dl>
        <p class="pv-ship">Envio para todo o Brasil · Embalagem pronta para presentear</p>
      </div>`;
    document.title = p.seoTitulo || `${p.titulo || p.nome} | Billie Billie`;
    metaDesc?.setAttribute("content", p.seoDescricao || p.desc || baseDesc);
    if (!pv.open) pv.showModal();
    pvBody.scrollTop = 0;
    window.BILLIE_LENIS?.stop();
    if (push) history.replaceState(null, "", `#produto/${slugOf(p)}`);
  }
  const syncThumbs = () => {
    const st = $(".pv-stage", pvBody); if (!st) return;
    const cur = st.dataset.show ? `foto-${st.dataset.show}` : st.classList.contains("verso") ? "verso" : "frente";
    $$(".pv-thumbs button", pvBody).forEach((b) => b.setAttribute("aria-pressed", String(b.dataset.side === cur)));
  };
  document.addEventListener("click", (e) => {
    const t = e.target.closest("[data-pv]");
    if (t) { const p = byId[t.dataset.pv]; if (p) openPV(p); }
  });
  pv.addEventListener("click", (e) => {
    if (e.target === pv || e.target.closest("[data-pv-close]")) return pv.close();
    const st = $(".pv-stage", pvBody), sd = e.target.closest("[data-side]");
    if (sd) {
      const side = sd.dataset.side;
      if (side.startsWith("foto-")) st.dataset.show = side.slice(5);
      else { delete st.dataset.show; st.classList.toggle("verso", side === "verso"); }
    } else if (e.target.closest(".pv-stage") && st.dataset.show) {
      delete st.dataset.show; e.stopPropagation(); // volta para a caneca sem girar
    }
    const ad = e.target.closest("[data-add]");
    if (ad && !(byId[ad.dataset.add]?.personalizar && !$("#pvNome")?.value.trim())) setTimeout(() => pv.close(), 350);
    setTimeout(syncThumbs);
  });
  pv.addEventListener("close", () => {
    document.title = baseTitle; metaDesc?.setAttribute("content", baseDesc);
    window.BILLIE_LENIS?.start();
    if (location.hash.startsWith("#produto/")) history.replaceState(null, "", location.pathname + location.search);
  });
  const fromHash = () => {
    const m = location.hash.match(/^#produto\/(.+)$/);
    const p = m && CFG.produtos.find((x) => slugOf(x) === decodeURIComponent(m[1]));
    if (p) openPV(p, false);
  };
  addEventListener("hashchange", fromHash);
  fromHash();

  /* ---------- WhatsApp ---------- */
  function whats(msg) {
    if (/^0*$/.test(CFG.whatsapp.replace(/^55/, ""))) { toast("Falta colocar o número do WhatsApp em config.js"); return; }
    window.open(`https://wa.me/${CFG.whatsapp}?text=${encodeURIComponent(msg)}`, "_blank", "noopener");
  }
  /* ---------- Finalizar compra: dados, frete e pagamento ---------- */
  const FR = CFG.frete;
  const F = (n) => form.elements[n];
  const UF_FAIXAS = [[1000,19999,"SP"],[20000,28999,"RJ"],[29000,29999,"ES"],[30000,39999,"MG"],[40000,48999,"BA"],[49000,49999,"SE"],
    [50000,56999,"PE"],[57000,57999,"AL"],[58000,58999,"PB"],[59000,59999,"RN"],[60000,63999,"CE"],[64000,64999,"PI"],[65000,65999,"MA"],
    [66000,68899,"PA"],[68900,68999,"AP"],[69000,69299,"AM"],[69300,69399,"RR"],[69400,69899,"AM"],[69900,69999,"AC"],[70000,72799,"DF"],
    [72800,72999,"GO"],[73000,73699,"DF"],[73700,76799,"GO"],[76800,76999,"RO"],[77000,77999,"TO"],[78000,78899,"MT"],[79000,79999,"MS"],
    [80000,87999,"PR"],[88000,89999,"SC"],[90000,99999,"RS"]];
  const REG = { PR:"sul", SC:"sul", RS:"sul", SP:"sudeste", RJ:"sudeste", ES:"sudeste", MG:"sudeste", DF:"centro-oeste", GO:"centro-oeste", MT:"centro-oeste", MS:"centro-oeste",
    BA:"nordeste", SE:"nordeste", PE:"nordeste", AL:"nordeste", PB:"nordeste", RN:"nordeste", CE:"nordeste", PI:"nordeste", MA:"nordeste" };
  const ufDoCep = (cep) => { const n = +cep.slice(0, 5); const f = UF_FAIXAS.find(([a, b]) => n >= a && n <= b); return f ? f[2] : null; };
  const onlyDigits = (v) => String(v || "").replace(/\D/g, "");
  const prazo = (d) => { const [a, b] = d.split(" a ").map((x) => +x + (FR.producao || 0)); return `${a} a ${b} dias úteis`; };
  const qtdBag = () => bag.reduce((n, i) => n + i.qtd, 0);
  const CO_KEY = "billie-dados-v1";
  let ship = null, pay = "pix", cepOk = "";

  function shipOptions() {
    const cep = onlyDigits(F("cep").value);
    const out = [];
    if (cep.length === 8 && ufDoCep(cep)) {
      const L = FR.local;
      if (cep >= L.cepInicio && cep <= L.cepFim) out.push({ id: "local", nome: `Entrega em ${L.cidade}`, valor: L.entrega, info: `${prazo(L.prazoEntrega)} · a gente leva até você` });
      const r = FR.regioes[REG[ufDoCep(cep)] || "norte"], extra = Math.max(0, qtdBag() - 1) * (FR.adicional || 0);
      out.push({ id: "pac", nome: "PAC (Correios)", valor: r.pac + extra, info: prazo(r.prazoPac) });
      out.push({ id: "sedex", nome: "SEDEX (Correios)", valor: r.sedex + extra, info: prazo(r.prazoSedex) });
    }
    if (FR.local.retirada) out.push({ id: "retirada", nome: `Retirar em ${FR.local.cidade}`, valor: 0, info: "grátis · combinamos o local e o horário pelo WhatsApp" });
    return out;
  }
  const subOf = (m) => bag.reduce((s, i) => s + (m === "pix" ? pixOf(byId[i.id]) : byId[i.id].preco) * i.qtd, 0);
  function renderCheckout() {
    const opts = shipOptions();
    if (!opts.find((o) => o.id === ship)) ship = opts.find((o) => o.id === "local")?.id || (opts.length > 1 ? opts.find((o) => o.id === "pac")?.id : null) || null;
    const cep = onlyDigits(F("cep").value);
    $("#coShip").innerHTML = opts.map((o) => `<label class="opt${o.id === ship ? " on" : ""}"><input type="radio" name="ship" value="${o.id}"${o.id === ship ? " checked" : ""}>
      <span><b>${esc(o.nome)}</b><small>${esc(o.info)}</small></span><strong>${o.valor ? brl(o.valor) : "Grátis"}</strong></label>`).join("")
      + (cep.length === 8 ? "" : `<p class="co-note">Digite o CEP para ver os valores de envio.</p>`);
    $("#coAddr").hidden = !ship || ship === "retirada";
    const frete = opts.find((o) => o.id === ship)?.valor || 0;
    const sp = subOf("pix"), sc = subOf("cartao");
    $("#coPay").innerHTML = [["pix", "Pix", "aprovação na hora", sp + frete], ["cartao", "Cartão de crédito", "em até 6x", sc + frete]].map(([id, n, i, v]) =>
      `<label class="opt${id === pay ? " on" : ""}"><input type="radio" name="pay" value="${id}"${id === pay ? " checked" : ""}><span><b>${n}</b><small>${i}</small></span><strong>${brl(v)}</strong></label>`).join("");
    const sub = subOf(pay);
    $("#coSum").innerHTML = `<div><dt>${itensRotulo()} (${qtdBag()})</dt><dd>${brl(sub)}</dd></div><div><dt>Entrega</dt><dd>${ship ? (frete ? brl(frete) : "Grátis") : "—"}</dd></div>
      <div class="tot"><dt>Total${pay === "pix" ? " no Pix" : ""}</dt><dd>${brl(sub + frete)}</dd></div>`;
    const online = !!CFG.pagamentoOnline;
    $("#coGo").textContent = online ? `Pagar ${brl(sub + frete)} com ${pay === "pix" ? "Pix" : "cartão"}` : "Enviar pedido pelo WhatsApp";
    $("#coHint").textContent = online ? "Você vai para o ambiente seguro do Mercado Pago para concluir o pagamento." : "Confirmamos o pedido e mandamos o pagamento pelo WhatsApp.";
    $("#coWhats").hidden = !online;
  }
  async function buscaCep() {
    const cep = onlyDigits(F("cep").value);
    F("cep").value = cep.length > 5 ? cep.slice(0, 5) + "-" + cep.slice(5, 8) : cep;
    $("#cepMsg").textContent = "";
    if (cep.length === 8 && !ufDoCep(cep)) $("#cepMsg").textContent = "CEP inválido.";
    if (cep.length === 8 && cep !== cepOk && ship !== "retirada") ship = null; // CEP novo: volta para a sugestão padrão
    renderCheckout();
    if (cep.length !== 8 || cep === cepOk) return;
    cepOk = cep;
    try {
      const r = await fetch(`https://viacep.com.br/ws/${cep}/json/`).then((x) => x.json());
      if (r.erro) { $("#cepMsg").textContent = "Não achamos esse CEP. Confira ou preencha o endereço."; return; }
      F("rua").value = r.logradouro || F("rua").value; F("bairro").value = r.bairro || F("bairro").value;
      F("cidade").value = r.localidade || ""; F("uf").value = r.uf || "";
      if (!F("numero").value && ship !== "retirada") F("numero").focus();
    } catch { /* sem internet para o ViaCEP: a pessoa digita o endereço */ }
  }
  const dados = () => Object.fromEntries(["nome", "tel", "email", "cep", "rua", "numero", "compl", "bairro", "cidade", "uf", "obs"].map((n) => [n, F(n).value.trim()]));
  function showCheckout(on) {
    form.hidden = !on;
    $("#bagItems").hidden = on; $("#bagFoot").hidden = on || qtdBag() === 0;
    $(".drawer-head h2").textContent = on ? "Finalizar compra" : "Sua sacola";
    if (on) {
      try { const d = JSON.parse(localStorage.getItem(CO_KEY)) || {}; for (const k in d) if (F(k) && !F(k).value && k !== "obs") F(k).value = d[k]; } catch {}
      buscaCep(); form.scrollTop = 0; drawer.scrollTop = 0;
      setTimeout(() => (F("nome").value ? F("cep") : F("nome")).focus({ preventScroll: true }), 350);
    }
  }
  $("#checkout").addEventListener("click", () => showCheckout(true));
  $("#coBack").addEventListener("click", () => showCheckout(false));
  F("cep").addEventListener("input", buscaCep);
  F("tel").addEventListener("input", () => {
    const d = onlyDigits(F("tel").value).slice(0, 11);
    F("tel").value = d.length > 6 ? `(${d.slice(0, 2)}) ${d.slice(2, d.length - 4)}-${d.slice(-4)}` : d.length > 2 ? `(${d.slice(0, 2)}) ${d.slice(2)}` : d;
  });
  form.addEventListener("input", (e) => {
    if (e.target.getAttribute("aria-invalid")) { e.target.removeAttribute("aria-invalid"); if (!$(".co [aria-invalid]")) $("#coErr").textContent = ""; }
  });
  form.addEventListener("change", (e) => {
    if (e.target.name === "ship") ship = e.target.value;
    if (e.target.name === "pay") pay = e.target.value;
    if (e.target.name === "ship" || e.target.name === "pay") renderCheckout();
  });
  function validar() {
    const d = dados(), err = [];
    if (d.nome.length < 3) err.push(["nome", "Informe seu nome."]);
    const t = onlyDigits(d.tel); if (t.length < 10 || t.length > 11) err.push(["tel", "Informe o WhatsApp com DDD."]);
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(d.email)) err.push(["email", "Informe um e-mail válido."]);
    if (!ship) err.push(["cep", "Digite o CEP ou escolha retirar."]);
    if (ship && ship !== "retirada") {
      if (onlyDigits(d.cep).length !== 8) err.push(["cep", "Informe o CEP."]);
      if (d.rua.length < 3) err.push(["rua", "Informe a rua."]);
      if (!d.numero) err.push(["numero", "Informe o número (ou s/n)."]);
      if (!d.cidade) err.push(["cidade", "Informe a cidade."]);
    }
    $$(".co [aria-invalid]").forEach((x) => x.removeAttribute("aria-invalid"));
    err.forEach(([n]) => F(n).setAttribute("aria-invalid", "true"));
    $("#coErr").textContent = err.length ? err[0][1] : "";
    if (err.length) F(err[0][0]).focus();
    return err.length ? null : d;
  }
  // "Canecas" quando a sacola só tem canecas; "Produtos" quando tem squeeze ou outro item
  function itensRotulo() { return bag.every((i) => (byId[i.id]?.tipo || "Caneca") === "Caneca") ? "Canecas" : "Produtos"; }
  function resumoTexto(d, id, viaWhats) {
    const o = shipOptions().find((x) => x.id === ship);
    const sub = subOf(pay), frete = o?.valor || 0;
    const lines = bag.map((i) => `• ${i.qtd}x ${byId[i.id].tipo ? byId[i.id].tipo + " " : ""}${byId[i.id].nome}${byId[i.id].sku ? ` (${byId[i.id].sku})` : ""}${i.nome ? ` — ${byId[i.id].personalizar?.campo || "Nome"}: ${i.nome}` : ""}`);
    const end = ship === "retirada" ? "Retirada (combinar local e horário)" : `${d.rua}, ${d.numero}${d.compl ? " " + d.compl : ""} - ${d.bairro} - ${d.cidade}/${d.uf} - CEP ${d.cep}`;
    return `Oi, Billie Billie! ${id ? (viaWhats ? `Quero finalizar o pedido ${id}` : `Fiz o pedido ${id} pelo site`) : "Quero fazer este pedido"}:\n\n${lines.join("\n")}\n\n${itensRotulo()}: ${brl(sub)}\nEntrega: ${o ? o.nome : ""} ${frete ? brl(frete) : "(grátis)"}\nTotal ${pay === "pix" ? "no Pix" : "no cartão"}: ${brl(sub + frete)}\n\nNome: ${d.nome}\nWhatsApp: ${d.tel}\nE-mail: ${d.email}\nEndereço: ${end}${d.obs ? `\nObs.: ${d.obs}` : ""}`;
  }
  const dadosPedido = (d) => ({
    itens: bag.map((i) => ({ id: i.id, qtd: i.qtd, ...(i.nome ? { nome: i.nome } : {}) })), metodo: pay, obs: d.obs,
    cliente: { nome: d.nome, tel: d.tel, email: d.email },
    entrega: { tipo: ship, cep: d.cep, rua: d.rua, numero: d.numero, compl: d.compl, bairro: d.bairro, cidade: d.cidade, uf: d.uf } });
  /* Finalizar pelo WhatsApp: registra o pedido na loja e abre a conversa já com o número dele.
     A janela abre na hora do toque (senão o navegador bloqueia) e recebe o endereço quando o registro volta. */
  async function finalizarWhats(d) {
    let w = null;
    try { w = window.open("", "_blank"); if (w) w.opener = null; } catch {}
    let id = "";
    try {
      const ctl = new AbortController(); const t = setTimeout(() => ctl.abort(), 6000);
      const r = await fetch("api/pedido-whatsapp.php", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(dadosPedido(d)), signal: ctl.signal });
      clearTimeout(t);
      const j = await r.json().catch(() => ({}));
      if (r.ok && j.pedido) id = j.pedido;
    } catch {}
    const url = `https://wa.me/${CFG.whatsapp}?text=${encodeURIComponent(resumoTexto(d, id, true))}`;
    if (w && !w.closed) w.location.href = url; else location.href = url;
  }
  form.addEventListener("submit", async (e) => {
    e.preventDefault();
    const d = validar(); if (!d) return;
    try { localStorage.setItem(CO_KEY, JSON.stringify({ ...d, obs: "" })); } catch {}
    if (!CFG.pagamentoOnline) { finalizarWhats(d); return; }
    const btn = $("#coGo"); btn.disabled = true; btn.textContent = "Abrindo o pagamento…";
    try {
      const r = await fetch("api/checkout.php", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(dadosPedido(d)) });
      const j = await r.json().catch(() => ({}));
      if (r.ok && j.url) {
        try { localStorage.setItem("billie-ultimo-pedido", JSON.stringify({ id: j.pedido, texto: resumoTexto(d, j.pedido) })); } catch {}
        location.href = j.url; return;
      }
      $("#coErr").textContent = j.erro && j.erro !== "pagamento_indisponivel" ? j.erro : "O pagamento on-line está fora do ar agora. Toque em “Prefiro finalizar pelo WhatsApp” que a gente conclui por lá.";
    } catch { $("#coErr").textContent = "Sem conexão. Confira a internet e tente de novo."; }
    btn.disabled = false; renderCheckout();
  });
  $("#coWhats").addEventListener("click", () => { const d = validar(); if (d) finalizarWhats(d); });

  /* ---------- Volta do Mercado Pago: ?pedido=BB... ---------- */
  (async () => {
    const q = new URLSearchParams(location.search), id = q.get("pedido");
    if (!id) return;
    history.replaceState(null, "", location.pathname + location.hash);
    const dlg = $("#orderDlg"), body = $("#odBody");
    let ult = {}; try { ult = JSON.parse(localStorage.getItem("billie-ultimo-pedido")) || {}; } catch {}
    const show = (st) => {
      const M = {
        approved: ["Pagamento aprovado! 🎉", "Recebemos seu pedido e já vamos colocar a mão na massa. Você recebe as novidades pelo WhatsApp e pelo e-mail."],
        pending: ["Pagamento pendente", "Assim que o Mercado Pago confirmar, seu pedido entra em produção. Se for Pix, é só concluir o pagamento no app do banco."],
        in_process: ["Pagamento em análise", "O Mercado Pago está analisando o pagamento. Avisamos você assim que for aprovado."],
      };
      const [t, m] = M[st] || ["Pagamento não concluído", "Nada foi cobrado. Seus itens continuam na sacola para você tentar de novo, ou fale com a gente pelo WhatsApp."];
      body.innerHTML = `<h2 id="odTitle">${t}</h2><p>${m}</p><p class="od-id">Pedido <b>${esc(id)}</b></p>
        <div class="od-act">${ult.id === id ? `<button type="button" class="btn btn-plum" id="odWa">Falar no WhatsApp</button>` : ""}
        <button type="button" class="btn btn-yellow" id="odOk">${M[st] ? "Continuar no site" : "Voltar para a sacola"}</button></div>`;
      if (st === "approved" || st === "pending" || st === "in_process") { bag = []; save(); renderBag(); }
      $("#odOk").onclick = () => { dlg.close(); if (!M[st] && bag.length) openBag(); };
      const wa = $("#odWa"); if (wa) wa.onclick = () => whats(ult.texto + (M[st] ? "" : "\n\n(O pagamento não foi concluído no site.)"));
      if (!dlg.open) dlg.showModal();
    };
    try {
      const r = await fetch(`api/pedido.php?id=${encodeURIComponent(id)}&payment_id=${encodeURIComponent(q.get("payment_id") || "")}`).then((x) => x.json());
      show(r.status === "aguardando" ? (q.get("status") === "approved" ? "pending" : q.get("status") || "") : r.status);
    } catch { show(q.get("status") === "approved" ? "pending" : q.get("status") || ""); }
  })();

  /* ---------- Galeria: feitas para clientes ---------- */
  (() => {
    const G = CFG.galeria || [], grid = $("#galGrid");
    if (!G.length || !grid) return;
    grid.innerHTML = G.map((g, i) => `<li class="gal-card">
      <img src="${esc(g.img)}" alt="${esc(g.alt || g.titulo)}" loading="lazy" width="1000" height="1000">
      <div class="gal-txt"><h3>${esc(g.titulo)}</h3><p>${esc(g.texto)}</p>
      <button type="button" class="btn btn-plum" data-gal="${i}">Quero uma assim</button></div></li>`).join("");
    grid.addEventListener("click", (e) => { const b = e.target.closest("[data-gal]"); if (b) whats(G[+b.dataset.gal].msg || "Oi, Billie Billie! Vi uma caneca na galeria do site e quero uma parecida."); });
    $("#feitas-para-clientes").hidden = false;
  })();

  $$("[data-whatsapp]").forEach((a) => a.addEventListener("click", (e) => {
    e.preventDefault();
    whats(a.dataset.whatsapp === "custom"
      ? "Oi, Billie Billie! Tenho uma ideia de caneca sob encomenda e queria um orçamento."
      : "Oi, Billie Billie! Vim pelo site e queria tirar uma dúvida.");
  }));


  /* ---------- Detalhes ---------- */
  let tt;
  function toast(m) { const el = $("#toast"); el.textContent = m; el.classList.add("show"); clearTimeout(tt); tt = setTimeout(() => el.classList.remove("show"), 2600); }
  $("#ano").textContent = new Date().getFullYear();
  renderBag();
})();
