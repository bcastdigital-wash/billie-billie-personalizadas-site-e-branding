/*
 * Carrosséis "Categorias", "Destaque" e "As mais vendidas": passam sozinhos de lado, em loop infinito.
 * Arrastar com inércia, cards inclinados que mudam de inclinação conforme se afastam
 * do centro, setas, botão de pausa e rolagem lateral do trackpad.
 * Para quando: o mouse está em cima, alguém arrasta/toca, o foco do teclado está nele,
 * a janela de detalhes está aberta, ele não está na tela ou a aba está escondida.
 */
(() => {
 const makeRow = (k, opt = {}) => {
  const $id = (s) => document.getElementById(k + s);
  const view = $id("View"), track = $id("Row");
  if (!view || !track || !track.children.length || view.dataset.static) return;
  const prev = $id("Prev"), next = $id("Next");
  const pauseBtn = $id("Pause"), box = view.closest("section") || view;
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const SPEED = opt.speed || 38;   // px por segundo
  const RESUME_MS = 2600;      // volta a andar depois de uma interação
  const clamp = (a, b, v) => Math.min(b, Math.max(a, v));

  // cópias antes e depois para o loop não ter emenda (as originais ficam no meio)
  const originals = [...track.children];
  const clone = (el) => {
    const c = el.cloneNode(true);
    c.setAttribute("aria-hidden", "true"); c.classList.add("bc-clone");
    c.querySelectorAll("button, a, [tabindex]").forEach((f) => f.setAttribute("tabindex", "-1"));
    return c;
  };
  track.prepend(...originals.map(clone));
  track.append(...originals.map(clone));
  const all = [...track.children], n = originals.length;

  // inclinação aleatória por card (a mesma nas cópias, para a emenda não aparecer)
  const base = originals.map((_, i) => {
    const dir = i % 2 ? 1 : -1;
    return { rot: (1.5 + Math.random() * 1.5) * dir, y: (3 + Math.random() * 6) * dir };
  });
  const tilt = opt.tilt === false ? [] : all.map((el, i) => ({ el: el.querySelector(".bc-item"), ...base[i % n] })).filter((t) => t.el);

  let setW = 0, x = 0, target = 0;
  const measure = () => {
    const old = setW;
    setW = all[n * 2].offsetLeft - all[n].offsetLeft;
    if (!old) { x = target = -setW; return; }
    const off = (x + old) / old;           // mantém a posição relativa ao redimensionar
    x = target = -setW + off * setW;
  };
  measure();
  addEventListener("resize", measure);
  document.fonts?.ready.then(measure);
  const wrap = () => {                     // mantém x dentro do conjunto do meio
    if (x > -setW * 0.5) { x -= setW; target -= setW; }
    else if (x < -setW * 1.5) { x += setW; target += setW; }
  };

  // ---- quando andar sozinho
  let hover = false, focused = false, visible = true, paused = reduce, resumeAt = 0;
  const pv = document.getElementById("pv");
  const hold = (ms = RESUME_MS) => { resumeAt = performance.now() + ms; };
  view.addEventListener("pointerenter", (e) => { if (e.pointerType === "mouse") hover = true; });
  view.addEventListener("pointerleave", (e) => { if (e.pointerType === "mouse") { hover = false; hold(900); } });
  view.addEventListener("focusin", () => { focused = true; });
  view.addEventListener("focusout", () => { focused = false; hold(); });
  new IntersectionObserver(([en]) => { visible = en.isIntersecting; }).observe(view);
  const setPaused = (p) => {
    paused = p; box.classList.toggle("bc-paused", p);
    pauseBtn?.setAttribute("aria-label", p ? "Continuar carrossel" : "Pausar carrossel");
    pauseBtn?.setAttribute("aria-pressed", String(p));
  };
  setPaused(paused);
  pauseBtn?.addEventListener("click", () => { setPaused(!paused); hold(400); });
  const autoplay = (now) => !paused && !hover && !focused && !dragging && visible && !document.hidden && !(pv && pv.open) && now > resumeAt;

  // ---- arrastar
  let dragging = false, sx = 0, st = 0, lastX = 0, vel = 0, moved = false;
  view.addEventListener("pointerdown", (e) => {
    if (e.button !== 0) return;
    dragging = true; moved = false; sx = lastX = e.clientX; st = target; vel = 0; hold(4000);
  });
  addEventListener("pointermove", (e) => {
    if (!dragging) return;
    const dx = e.clientX - sx;
    if (Math.abs(dx) > 6) { moved = true; view.classList.add("dragging"); }
    target = st + dx; vel = e.clientX - lastX; lastX = e.clientX;
  });
  const release = () => {
    if (!dragging) return;
    dragging = false; view.classList.remove("dragging");
    target += vel * 14; hold();
  };
  addEventListener("pointerup", release);
  addEventListener("pointercancel", () => { dragging = false; view.classList.remove("dragging"); hold(); });
  // um arrasto não deve virar clique em "adicionar"
  view.addEventListener("click", (e) => { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
  view.addEventListener("dragstart", (e) => e.preventDefault());

  // ---- trackpad / shift + rolagem
  view.addEventListener("wheel", (e) => {
    const d = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : (e.shiftKey ? e.deltaY : 0);
    if (!d) return;
    e.preventDefault(); target -= d; hold();
  }, { passive: false });

  // ---- setas
  const step = () => all[n].getBoundingClientRect().width + parseFloat(getComputedStyle(track).columnGap || 28);
  prev?.addEventListener("click", () => { target += step() * 2; hold(3500); });
  next?.addEventListener("click", () => { target -= step() * 2; hold(3500); });

  // ---- teclado: card focado aparece inteiro
  view.addEventListener("focusin", (e) => {
    const li = e.target.closest("li"); if (!li) return;
    view.scrollLeft = 0;
    const r = li.getBoundingClientRect(), v = view.getBoundingClientRect();
    if (r.left < v.left + 20) target += v.left + 20 - r.left;
    if (r.right > v.right - 20) target -= r.right - v.right + 20;
  });

  let last = performance.now();
  (function tick(now) {
    now = now || performance.now();
    const dt = Math.min(0.05, (now - last) / 1000); last = now;
    if (autoplay(now)) target -= SPEED * dt;
    x += (target - x) * (reduce ? 1 : .225);
    wrap();
    track.style.transform = `translate3d(${x.toFixed(2)}px,0,0)`;
    if (!reduce) {
      const v = view.getBoundingClientRect(), c = v.left + v.width / 2, md = v.width / 2;
      for (const t of tilt) {
        const r = t.el.getBoundingClientRect();
        if (r.right < v.left - 200 || r.left > v.right + 200) continue;   // fora da tela
        const k = Math.sin(clamp(-2, 2, (r.left + r.width / 2 - c) / md) * 1.2);
        t.el.style.transform = `translateY(${(k * t.y).toFixed(2)}%) rotate(${(k * t.rot).toFixed(2)}deg)`;
      }
    }
    requestAnimationFrame(tick);
  })();
 };
 makeRow("occ", { tilt: false, speed: 30 });
 makeRow("sq");
 makeRow("best");
})();
