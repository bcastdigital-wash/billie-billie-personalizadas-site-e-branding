/*
 * Animações e interações (inspiradas em sites de marca com ilustração e movimento):
 * rolagem suave, títulos que sobem palavra por palavra, anotações à mão que se desenham,
 * canecas que reagem ao mouse, itens com física para arrastar, botões com texto que rola
 * e estrelinhas quando algo vai para a sacola.
 */
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const finePointer = matchMedia("(hover: hover) and (pointer: fine)").matches;
  const { mugSVG, ARTS, esc } = window.BILLIE_MUG;
  const G = window.gsap;

  /* ---------- Itens com física: preparar as canecas ---------- */
  $$(".why-items [data-mug]").forEach((li) => { li.innerHTML = mugSVG(li.dataset.mug, ARTS[li.dataset.art]()); });

  /* ---------- Botões: texto que rola no hover ---------- */
  $$(".btn").forEach((b) => {
    if (b.children.length) return;
    const t = b.textContent.trim();
    b.innerHTML = `<span class="roll"><span data-t="${esc(t)}">${esc(t)}</span></span>`;
  });

  if (!G || !window.ScrollTrigger || reduce) {
    $("#whyBox")?.classList.add("static");
    return;
  }
  G.registerPlugin(ScrollTrigger, SplitText, DrawSVGPlugin, InertiaPlugin);

  /* ---------- Rolagem suave ---------- */
  if (window.Lenis) {
    const lenis = new Lenis({ anchors: { offset: -84 }, lerp: 0.12 });
    lenis.on("scroll", ScrollTrigger.update);
    G.ticker.add((t) => lenis.raf(t * 1000));
    G.ticker.lagSmoothing(0);
    window.BILLIE_LENIS = lenis;
    // a sacola aberta trava a rolagem da página
    const drawer = $("#sacola");
    new MutationObserver(() => drawer.classList.contains("open") ? lenis.stop() : lenis.start())
      .observe(drawer, { attributes: true, attributeFilter: ["class"] });
  }

  /* ---------- Títulos que sobem palavra por palavra ---------- */
  document.fonts.ready.then(() => {
    $$("main h2:not(.slide-title)").forEach((el) => {
      SplitText.create(el, {
        type: "lines,words", mask: "lines", autoSplit: true,
        onSplit: (self) => G.from(self.words, {
          yPercent: 115, rotate: 6, duration: .9, ease: "back.out(1.4)", stagger: .045,
          scrollTrigger: { trigger: el, start: "top 88%", once: true }
        })
      });
    });

    /* ---------- Anotações à mão que se desenham ---------- */
    $$(".note").forEach((n) => {
      G.timeline({ scrollTrigger: { trigger: n, start: "top 90%", once: true }, delay: .5 })
        .from($("span", n), { autoAlpha: 0, y: 10, rotate: -6, duration: .5, ease: "back.out(2)" })
        .from($$(".draw", n), { drawSVG: "0%", duration: .7, ease: "power2.inOut" }, "-=.2");
    });
    ScrollTrigger.refresh();
  });

  /* ---------- Canecas que reagem ao movimento do mouse ---------- */
  if (finePointer) {
    let px = 0, py = 0, dx = 0, dy = 0;
    addEventListener("mousemove", (e) => { dx = e.clientX - px; dy = e.clientY - py; px = e.clientX; py = e.clientY; }, { passive: true });
    $$(".slide .sm svg, .slide .sm img, .occ-pic svg, .promo-mugs .pm svg, .promo-mugs .pm img").forEach((el) => {
      el.addEventListener("mouseenter", (e) => {
        const r = el.getBoundingClientRect();
        const ox = e.clientX - (r.left + r.width / 2), oy = e.clientY - (r.top + r.height / 2);
        const spin = G.utils.clamp(-500, 500, (ox * dy - oy * dx) * 0.5);
        G.to(el, {
          inertia: { x: { velocity: dx * 26, end: 0 }, y: { velocity: dy * 26, end: 0 }, rotation: { velocity: spin, end: 0 } },
          overwrite: "auto"
        });
      });
    });
  }

  /* ---------- Estrelinhas quando algo vai para a sacola ---------- */
  const COLORS = ["#FC4436", "#FEE33F", "#3F0941", "#FC4436"];
  document.addEventListener("click", (e) => {
    const b = e.target.closest("[data-add]");
    if (!b) return;
    const r = b.getBoundingClientRect();
    const cx = r.left + r.width / 2, cy = r.top + r.height / 2;
    for (let i = 0; i < 14; i++) {
      const s = document.createElement("span");
      s.className = "burst";
      s.style.background = COLORS[i % COLORS.length];
      s.style.left = cx + "px"; s.style.top = cy + "px";
      document.body.appendChild(s);
      const a = (i / 14) * Math.PI * 2 + Math.random() * .4, d = 50 + Math.random() * 60;
      G.fromTo(s, { scale: .4 + Math.random() * .6, rotation: 0 }, {
        x: Math.cos(a) * d, y: Math.sin(a) * d - 30, rotation: 180 + Math.random() * 180, scale: 0,
        duration: .9 + Math.random() * .3, ease: "power3.out", onComplete: () => s.remove()
      });
    }
  });

  /* ---------- Itens com física (Matter.js) ---------- */
  const box = $("#whyBox");
  if (!box || !window.Matter) { box?.classList.add("static"); return; }
  const { Engine, Bodies, Composite, Mouse, MouseConstraint, Runner, Body } = Matter;
  const items = $$(".why-items li", box);

  function startPhysics() {
    box.classList.add("live");
    const W = box.clientWidth, H = box.clientHeight, T = 400;
    const engine = Engine.create({ gravity: { y: 1.1 } });
    const floor = Bodies.rectangle(W / 2, H + T / 2, W * 3, T, { isStatic: true });
    const left = Bodies.rectangle(-T / 2, H / 2 - 600, T, H * 3 + 1200, { isStatic: true });
    const right = Bodies.rectangle(W + T / 2, H / 2 - 600, T, H * 3 + 1200, { isStatic: true });
    const bodies = items.map((el, i) => {
      const w = el.offsetWidth, h = el.offsetHeight;
      const x = W * 0.12 + Math.random() * W * 0.76;
      const y = -h - i * 60 - Math.random() * 60;
      const round = el.classList.contains("bit-dot") || el.classList.contains("bit-star");
      const b = round
        ? Bodies.circle(x, y, w / 2, { restitution: .55, friction: .2 })
        : Bodies.rectangle(x, y, w, h, { restitution: .3, friction: .35, chamfer: { radius: el.classList.contains("pill") ? h / 2 - 1 : 14 } });
      Body.setAngle(b, (Math.random() - .5) * .9);
      return { el, b, w, h };
    });
    Composite.add(engine.world, [floor, left, right, ...bodies.map((o) => o.b)]);

    if (finePointer) {
      const mouse = Mouse.create(box);
      ["mousewheel", "DOMMouseScroll", "wheel"].forEach((ev) => mouse.element.removeEventListener(ev, mouse.mousewheel));
      Composite.add(engine.world, MouseConstraint.create(engine, { mouse, constraint: { stiffness: .18, render: { visible: false } } }));
      box.classList.add("grab");
    } else {
      // Celular/tablet: arrasta o item com o dedo; toque no fundo faz tudo pular
      const { Constraint } = Matter;
      box.classList.add("touch");
      const pt = (e) => { const r = box.getBoundingClientRect(); return { x: Math.max(0, Math.min(r.width, e.clientX - r.left)), y: Math.max(-200, Math.min(r.height, e.clientY - r.top)) }; };
      let drag = null;
      box.addEventListener("pointerdown", (e) => {
        const li = e.target.closest(".why-items li");
        const p = pt(e);
        const o = li && bodies.find((x) => x.el === li);
        if (!o) {
          bodies.forEach(({ b }) => {
            const dx = b.position.x - p.x, d = Math.hypot(dx, b.position.y - p.y);
            const k = Math.max(0, 1 - d / 700);
            Body.setVelocity(b, { x: b.velocity.x + dx / 30, y: -6 - 12 * k });
            Body.setAngularVelocity(b, (Math.random() - .5) * .2);
          });
          return;
        }
        e.preventDefault();
        try { box.setPointerCapture(e.pointerId); } catch {}
        const b = o.b;
        const c = Constraint.create({ pointA: p, bodyB: b, pointB: { x: p.x - b.position.x, y: p.y - b.position.y }, angleB: b.angle, stiffness: .2, length: .01, render: { visible: false } });
        Composite.add(engine.world, c);
        drag = { id: e.pointerId, c };
      });
      box.addEventListener("pointermove", (e) => { if (drag && e.pointerId === drag.id) { e.preventDefault(); drag.c.pointA = pt(e); } });
      const end = (e) => { if (drag && e.pointerId === drag.id) { Composite.remove(engine.world, drag.c); drag = null; } };
      box.addEventListener("pointerup", end);
      box.addEventListener("pointercancel", end);
    }
    const runner = Runner.create();
    Runner.run(runner, engine);
    // só calcula enquanto a seção está na tela
    ScrollTrigger.create({ trigger: box, start: "top bottom", end: "bottom top", onToggle: (s) => { runner.enabled = s.isActive; } });

    (function draw() {
      for (const { el, b, w, h } of bodies) {
        el.style.transform = `translate(${b.position.x - w / 2}px, ${b.position.y - h / 2}px) rotate(${b.angle}rad)`;
      }
      requestAnimationFrame(draw);
    })();

    let lastW = W;
    addEventListener("resize", () => {
      const nw = box.clientWidth, nh = box.clientHeight;
      if (nw === lastW) return;
      lastW = nw;
      Body.setPosition(floor, { x: nw / 2, y: nh + T / 2 });
      Body.setPosition(right, { x: nw + T / 2, y: nh / 2 - 600 });
      bodies.forEach(({ b }) => { if (b.position.x > nw) Body.setPosition(b, { x: nw - 60, y: -100 }); });
    });
  }
  ScrollTrigger.create({ trigger: box, start: "top 70%", once: true, onEnter: startPhysics });
})();
