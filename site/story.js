/*
 * A jornada da caneca (seção "Sob encomenda").
 * Animação ilustrada provisória, guiada pela rolagem. Quando o vídeo animado ficar pronto,
 * basta preencher "videoEncomenda" em config.js: o vídeo passa a avançar com a rolagem no lugar desta animação.
 */
(() => {
  const stage = document.getElementById("storyStage");
  if (!stage) return;
  const CFG = window.BILLIE_CONFIG;
  const { mugSVG, ARTS } = window.BILLIE_MUG;
  const P = "#3F0941", C = "#FC4436", Y = "#FEE33F", SKIN = "#F4C7A1", KRAFT = "#E3AE6E", KRAFT2 = "#D69C58";
  const heartD = "M0 6C-6-4-18 0-14 10-11 17 0 24 0 24S11 17 14 10C18 0 6-4 0 6Z";
  const starD = "M0-12C1.5-3 3-1.5 12 0 3 1.5 1.5 3 0 12-1.5 3-3 1.5-12 0-3-1.5-1.5-3 0-12Z";
  const steps = [...document.querySelectorAll("#storySteps li")];
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const hasGsap = !!(window.gsap && window.ScrollTrigger);

  /* ---------- Modo vídeo ---------- */
  // Toca sozinho, em loop, enquanto a seção está na tela (a rolagem nunca fica presa)
  if (CFG.videoEncomenda) {
    stage.innerHTML = `<video class="story-video" src="${CFG.videoEncomenda}" muted playsinline loop preload="metadata"></video>`;
    const v = stage.querySelector("video");
    if (reduce) { v.controls = true; return; }
    new IntersectionObserver(([e]) => (e.isIntersecting ? v.play().catch(() => {}) : v.pause()), { threshold: .25 }).observe(stage);
    v.addEventListener("timeupdate", () => {
      if (!v.duration) return;
      const i = Math.min(steps.length - 1, Math.floor(v.currentTime / v.duration * steps.length));
      steps.forEach((s, k) => { s.classList.toggle("on", k === i); s.classList.toggle("done", k < i); });
    });
    return;
  }

  /* ---------- Ilustrações ---------- */
  const avatar = (arms) => `
    <circle class="ln" cx="30" cy="-80" r="15" fill="${P}"/>
    <path class="ln" fill="${C}" d="M-62 92V58C-62 20 62 20 62 58V92Z"/>
    <path class="ln" fill="${SKIN}" d="M-12 2V24H12V2Z"/>
    <circle class="ln" cx="0" cy="-34" r="44" fill="${SKIN}"/>
    <path class="ln" fill="${P}" d="M-46-30C-52-86 52-92 46-34C30-52-6-58-46-30Z"/>
    <circle cx="-15" cy="-28" r="4.5" fill="${P}"/><circle cx="15" cy="-28" r="4.5" fill="${P}"/>
    <circle cx="-27" cy="-14" r="7" fill="${C}" opacity=".35"/><circle cx="27" cy="-14" r="7" fill="${C}" opacity=".35"/>
    <path class="ln" fill="none" d="M-12-10Q0 4 12-10"/>
    ${arms === "chin" ? `
      <path d="M44 50Q64 22 26 4" stroke="${P}" stroke-width="24" fill="none" stroke-linecap="round"/>
      <path d="M44 50Q64 22 26 4" stroke="${C}" stroke-width="16" fill="none" stroke-linecap="round"/>
      <circle class="ln" cx="22" cy="2" r="11" fill="${SKIN}"/>` : ""}
    ${arms === "up" ? `
      <path d="M-48 48Q-86 14-74-38" stroke="${P}" stroke-width="24" fill="none" stroke-linecap="round"/>
      <path d="M-48 48Q-86 14-74-38" stroke="${C}" stroke-width="16" fill="none" stroke-linecap="round"/>
      <path d="M48 48Q86 14 74-38" stroke="${P}" stroke-width="24" fill="none" stroke-linecap="round"/>
      <path d="M48 48Q86 14 74-38" stroke="${C}" stroke-width="16" fill="none" stroke-linecap="round"/>
      <circle class="ln" cx="-74" cy="-44" r="11" fill="${SKIN}"/><circle class="ln" cx="74" cy="-44" r="11" fill="${SKIN}"/>` : ""}`;
  const miniMug = (fill = "#fff") => `
    <path class="ln" fill="none" d="M24-12h6a12 12 0 0 1 0 24h-6"/>
    <rect class="ln" x="-26" y="-26" width="52" height="56" rx="7" fill="${fill}"/>
    <path transform="translate(0 -6) scale(.85)" d="${heartD}" fill="${C}"/>`;
  const nestedMug = (id, x, y, w, model, art) =>
    mugSVG(model, art).replace("<svg ", `<svg id="${id}" x="${x}" y="${y}" width="${w}" height="${w * 290 / 300}" `);
  const star = (id, x, y, s, fill) => `<path id="${id}" transform="translate(${x} ${y}) scale(${s})" d="${starD}" fill="${fill}"/>`;
  const heart = (id, x, y, s, fill) => `<path id="${id}" transform="translate(${x} ${y}) scale(${s})" d="${heartD}" fill="${fill}"/>`;
  const T = (x, y, txt, size, fill, o = "") => `<text x="${x}" y="${y}" font-size="${size}" fill="${fill}" ${o}>${txt}</text>`;

  stage.innerHTML = `
  <svg viewBox="0 0 600 520" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <style>
      .ln{stroke:${P};stroke-width:4;stroke-linejoin:round;stroke-linecap:round}
      .draw{fill:none;stroke-linecap:round;stroke-linejoin:round}
      text{font-family:Montserrat,sans-serif;font-weight:700}
      .rb{font-family:Rubik,sans-serif;font-weight:800}
      .hand{font-family:Caveat,cursive;font-weight:700}
    </style>
    <path d="M30 470H570" class="ln" fill="none" opacity=".25"/>

    <!-- 1. A ideia -->
    <g id="s1">
      <g id="s1av" transform="translate(170 378) scale(1.35)">${avatar("chin")}</g>
      <circle id="s1d1" class="ln" cx="262" cy="262" r="9" fill="#fff"/>
      <circle id="s1d2" class="ln" cx="298" cy="220" r="13" fill="#fff"/>
      <circle id="s1d3" class="ln" cx="342" cy="176" r="17" fill="#fff"/>
      <g id="s1cloud" transform="translate(448 128)">
        <path class="ln" fill="#fff" d="M-80 40C-118 40-122-8-88-14C-96-58-40-74-18-46C-6-84 58-84 64-42C104-50 120 6 86 22C96 44 64 60 40 46C24 64-20 64-30 46C-46 58-74 56-80 40Z"/>
        <g id="s1mug" transform="translate(-4 -6) scale(1.25)">${miniMug()}</g>
      </g>
      ${star("s1st1", 548, 58, 1.2, C)}${star("s1st2", 352, 86, .8, Y)}
      ${T(448, 236, "e se fosse uma caneca?", 26, P, 'id="s1txt" class="hand" text-anchor="middle"')}
    </g>

    <!-- 2. O pedido -->
    <g id="s2">
      <g id="s2lap" transform="translate(300 280)">
        <rect class="ln" x="-190" y="-170" width="380" height="244" rx="16" fill="${P}"/>
        <rect x="-176" y="-156" width="352" height="216" rx="6" fill="#fff"/>
        <rect x="-176" y="-156" width="352" height="30" fill="${Y}"/>
        ${T(-160, -135, "billie billie!", 14, P, 'class="rb"')}
        <rect x="-160" y="-112" width="150" height="156" rx="10" fill="#F3E8F3"/>
        <g transform="translate(-85 -32) scale(1.6)">${miniMug()}</g>
        <rect x="8" y="-108" width="146" height="14" rx="7" fill="${P}"/>
        <rect x="8" y="-86" width="110" height="10" rx="5" fill="#E8DDE9"/>
        <rect x="8" y="-70" width="128" height="10" rx="5" fill="#E8DDE9"/>
        ${T(8, -36, "R$ 34,90", 20, P, 'class="rb"')}
        <g id="s2btn"><rect id="s2btnbg" x="8" y="-16" width="150" height="40" rx="20" fill="${C}"/>${T(83, 10, "Quero essa!", 15, "#fff", 'text-anchor="middle"')}</g>
        <path class="ln" fill="#E8DDE9" d="M-232 74H232L210 98H-210Z"/>
      </g>
      <g id="s2cur" transform="translate(540 480)"><path class="ln" fill="#fff" stroke-width="3" d="M0 0V34L9 26L16 42L23 39L16 23H28Z"/></g>
      <g id="s2toast" transform="translate(300 54)">
        <rect x="-124" y="-25" width="248" height="50" rx="25" fill="${P}"/>
        ${T(0, 7, "Pedido enviado ✓", 18, Y, 'text-anchor="middle"')}
      </g>
    </g>

    <!-- 3. Layout e mockup -->
    <g id="s3">
      ${nestedMug("s3mug", 30, 110, 320, "branca", "")}
      <path id="s3heart" class="draw" stroke="${C}" stroke-width="3.4" transform="translate(180 196) scale(1.7)" d="${heartD}"/>
      ${T(180, 300, "Juliana", 58, P, 'id="s3name" class="hand" text-anchor="middle"')}
      <path id="s3line" class="draw" stroke="${C}" stroke-width="4" d="M118 318Q149 306 180 318T242 318"/>
      ${star("s3st", 246, 222, .9, C)}
      <g id="s3phone" transform="translate(478 270)">
        <rect class="ln" x="-82" y="-160" width="164" height="316" rx="26" fill="${P}"/>
        <rect x="-70" y="-144" width="140" height="284" rx="16" fill="#F8F4F8"/>
        <g id="s3b1"><rect x="-62" y="-118" width="112" height="54" rx="14" fill="#fff" stroke="${P}" stroke-opacity=".15" stroke-width="2"/>
          ${T(-52, -94, "Ficou assim.", 12, P)}${T(-52, -76, "Aprova?", 12, P)}</g>
        <g id="s3b2"><rect x="-44" y="-46" width="106" height="54" rx="14" fill="${Y}"/>
          ${T(-34, -22, "Amei! Pode", 12, P)}${T(-34, -4, "produzir", 12, P)}${heart("s3hb", 44, -24, .5, C)}</g>
      </g>
      <g id="s3stamp" transform="translate(470 360) rotate(-14)">
        <rect x="-86" y="-30" width="172" height="60" rx="12" fill="#fff" stroke="${C}" stroke-width="5"/>
        ${T(0, 12, "Aprovado!", 30, C, 'class="rb" text-anchor="middle"')}
      </g>
    </g>

    <!-- 4. Produção e embalagem -->
    <g id="s4">
      <g id="s4box" transform="translate(300 380)">
        <path class="ln" fill="#B9803F" d="M-120-40H120V0H-120Z"/>
        <path id="s4tissue" class="ln" fill="${C}" d="M-112-40L-94-72L-74-40L-54-74L-34-40L-14-72L6-40L26-74L46-40L66-72L86-40L108-70L112-40Z"/>
        ${nestedMug("s4mug", -66, -240, 132, "coral", ARTS.amor())}
        <rect class="ln" x="-120" y="-40" width="240" height="132" rx="6" fill="${KRAFT}"/>
        <rect class="ln" x="-56" y="4" width="112" height="44" rx="8" fill="#fff"/>
        ${T(0, 33, "billie billie!", 15, P, 'class="rb" text-anchor="middle"')}
        <path id="s4fl" class="ln" fill="${KRAFT2}" d="M-120-40L-148-134H-8L0-40Z"/>
        <path id="s4fr" class="ln" fill="${KRAFT2}" d="M120-40L148-134H8L0-40Z"/>
        <rect id="s4lid" class="ln" x="-126" y="-58" width="252" height="24" rx="6" fill="${KRAFT2}"/>
        <g id="s4seal" transform="translate(0 -46)"><circle class="ln" r="24" fill="${C}"/><path transform="translate(0 -10) scale(.8)" d="${heartD}" fill="#fff"/></g>
      </g>
      ${heart("s4h1", 150, 250, 1, C)}${heart("s4h2", 455, 220, .8, C)}${heart("s4h3", 420, 300, .6, Y)}
      ${T(300, 96, "embalada com todo o carinho", 32, P, 'id="s4note" class="hand" text-anchor="middle"')}
    </g>

    <!-- 5. Na sua casa -->
    <g id="s5">
      <g id="s5house" transform="translate(470 300)">
        <rect class="ln" x="-92" y="0" width="184" height="170" fill="#fff"/>
        <path class="ln" fill="${C}" d="M-114 8L0-92L114 8Z"/>
        <rect class="ln" x="-26" y="70" width="52" height="100" rx="6" fill="${P}"/>
        <circle cx="16" cy="122" r="4" fill="${Y}"/>
        <rect class="ln" x="36" y="30" width="42" height="42" rx="4" fill="${Y}"/>
        <rect class="ln" x="-78" y="30" width="42" height="42" rx="4" fill="${Y}"/>
      </g>
      <g id="s5av" transform="translate(300 380) scale(.95)">${avatar("up")}</g>
      <g id="s5box" transform="translate(-60 440)">
        <rect class="ln" x="-32" y="-28" width="64" height="58" rx="5" fill="${KRAFT}"/>
        <rect class="ln" x="-34" y="-34" width="68" height="14" rx="4" fill="${KRAFT2}"/>
        <circle cx="0" cy="4" r="11" fill="${C}"/><path transform="translate(0 -1) scale(.42)" d="${heartD}" fill="#fff"/>
      </g>
      <g id="s5lines" transform="translate(-60 0)" stroke="${P}" stroke-width="4" stroke-linecap="round" opacity=".5"><path d="M-82 420H-50M-100 440H-60M-82 460H-50"/></g>
      <g id="s5bub" transform="translate(300 180)">
        <rect class="ln" x="-70" y="-30" width="140" height="56" rx="28" fill="#fff"/>
        <path class="ln" fill="#fff" d="M-10 24L0 42L12 24"/>
        <rect x="-12" y="20" width="26" height="8" fill="#fff"/>
        ${T(0, 9, "Chegou!", 26, P, 'class="rb" text-anchor="middle"')}
      </g>
      ${heart("s5h1", 220, 220, 1, C)}${heart("s5h2", 380, 200, .8, C)}${star("s5s1", 200, 300, 1.2, Y)}${star("s5s2", 400, 280, 1, C)}${star("s5s3", 300, 120, .9, Y)}
    </g>
  </svg>`;

  /* ---------- Passos ---------- */
  let active = -1;
  function mark(progress) {
    const i = Math.min(steps.length - 1, Math.floor(progress * steps.length * 0.9999));
    if (i === active) return;
    active = i;
    steps.forEach((s, k) => { s.classList.toggle("on", k === i); s.classList.toggle("done", k < i); });
  }
  mark(0);

  if (!hasGsap) { stage.classList.add("no-anim"); return; }
  gsap.registerPlugin(ScrollTrigger, window.DrawSVGPlugin);

  /* ---------- Linha do tempo (5 cenas, 1 unidade cada) ---------- */
  const q = (id) => stage.querySelector("#" + id);
  gsap.set(["s2", "s3", "s4", "s5"].map(q), { autoAlpha: 0 });
  const tl = gsap.timeline({ defaults: { ease: "back.out(1.7)", duration: .3 }, paused: true });
  const swap = (from, to, at) => {
    tl.to(q(from), { autoAlpha: 0, duration: .12, ease: "none" }, at);
    tl.fromTo(q(to), { autoAlpha: 0 }, { autoAlpha: 1, duration: .12, ease: "none", immediateRender: false }, at + .06);
  };

  // 1. A ideia
  tl.from(q("s1av"), { y: 60, autoAlpha: 0 }, 0)
    .from(["s1d1", "s1d2", "s1d3"].map(q), { scale: 0, transformOrigin: "50% 50%", stagger: .08, duration: .2 }, .15)
    .from(q("s1cloud"), { scale: 0, transformOrigin: "50% 50%" }, .38)
    .from(q("s1mug"), { rotation: -30, scale: .4, transformOrigin: "50% 50%" }, .5)
    .from(["s1st1", "s1st2"].map(q), { scale: 0, rotation: -90, transformOrigin: "50% 50%", stagger: .06 }, .55)
    .from(q("s1txt"), { autoAlpha: 0, y: 14, duration: .2 }, .62)
    .to(q("s1mug"), { rotation: 8, transformOrigin: "50% 50%", duration: .2, ease: "sine.inOut" }, .75);
  // 2. O pedido
  swap("s1", "s2", .92);
  tl.from(q("s2lap"), { y: 80, autoAlpha: 0 }, 1.0)
    .from(q("s2cur"), { autoAlpha: 0, duration: .1 }, 1.2)
    .to(q("s2cur"), { x: 392, y: 288, duration: .3, ease: "power2.inOut" }, 1.25)
    .to(q("s2btn"), { scale: .9, transformOrigin: "50% 50%", duration: .06, ease: "power1.in", yoyo: true, repeat: 1 }, 1.56)
    .to(q("s2btnbg"), { fill: P, duration: .06, ease: "none" }, 1.6)
    .from(q("s2toast"), { y: -40, scale: .6, autoAlpha: 0, transformOrigin: "50% 50%" }, 1.66);
  // 3. Layout e mockup
  swap("s2", "s3", 1.92);
  tl.from(q("s3mug"), { x: -60, autoAlpha: 0 }, 2.0)
    .fromTo(q("s3heart"), { drawSVG: "0%" }, { drawSVG: "100%", duration: .25, ease: "power1.inOut" }, 2.12)
    .from(q("s3name"), { autoAlpha: 0, y: 12, duration: .15 }, 2.3)
    .fromTo(q("s3line"), { drawSVG: "0%" }, { drawSVG: "100%", duration: .15, ease: "power1.inOut" }, 2.38)
    .from(q("s3st"), { scale: 0, rotation: -120, transformOrigin: "50% 50%" }, 2.45)
    .from(q("s3phone"), { x: 80, autoAlpha: 0 }, 2.15)
    .from(q("s3b1"), { scale: 0, transformOrigin: "0% 100%" }, 2.4)
    .from(q("s3b2"), { scale: 0, transformOrigin: "100% 100%" }, 2.55)
    .from(q("s3stamp"), { scale: 2.6, autoAlpha: 0, rotation: -40, transformOrigin: "50% 50%", ease: "power4.in", duration: .12 }, 2.72);
  // 4. Produção e embalagem
  swap("s3", "s4", 2.92);
  tl.from(q("s4box"), { y: 90, autoAlpha: 0 }, 3.0)
    .from(q("s4note"), { autoAlpha: 0, y: -14, duration: .2 }, 3.08)
    .from(q("s4mug"), { y: -120, autoAlpha: 0, duration: .15, ease: "power2.out" }, 3.12)
    .to(q("s4mug"), { y: 196, duration: .22, ease: "power2.inOut" }, 3.3)
    .to(q("s4tissue"), { scaleY: .4, transformOrigin: "50% 100%", duration: .1, ease: "power1.out" }, 3.5)
    .to([q("s4fl"), q("s4fr")], { scaleY: 0, transformOrigin: "50% 100%", duration: .14, ease: "power2.in", stagger: .05 }, 3.56)
    .from(q("s4lid"), { autoAlpha: 0, duration: .04, ease: "none" }, 3.72)
    .from(q("s4seal"), { scale: 0, rotation: -90, transformOrigin: "50% 50%" }, 3.76)
    .from(["s4h1", "s4h2", "s4h3"].map(q), { y: 40, scale: 0, autoAlpha: 0, transformOrigin: "50% 50%", stagger: .05 }, 3.78);
  // 5. Na sua casa
  swap("s4", "s5", 3.92);
  tl.from(q("s5house"), { y: 60, autoAlpha: 0 }, 4.0)
    .from(q("s5lines"), { autoAlpha: 0, duration: .05 }, 4.1)
    .to(q("s5box"), { x: 236, duration: .3, ease: "power2.out" }, 4.1)
    .to(q("s5lines"), { x: 236, autoAlpha: 0, duration: .3, ease: "power2.out" }, 4.1)
    .from(q("s5av"), { scale: 0, autoAlpha: 0, transformOrigin: "50% 100%" }, 4.3)
    .from(q("s5bub"), { scale: 0, autoAlpha: 0, transformOrigin: "50% 100%" }, 4.48)
    .from(["s5h1", "s5h2", "s5s1", "s5s2", "s5s3"].map(q), { scale: 0, rotation: -90, autoAlpha: 0, transformOrigin: "50% 50%", stagger: .04 }, 4.55)
    .to(q("s5av"), { y: "-=24", duration: .08, ease: "power1.out", yoyo: true, repeat: 1 }, 4.62)
    .to({}, { duration: .3 }, 4.7);

  const TOTAL = tl.duration();
  const sceneEnd = (i) => Math.min(TOTAL, (i + 0.85) / steps.length * TOTAL);

  if (reduce) {
    // Sem animação automática: cada passo mostra o final da sua cena
    tl.progress(sceneEnd(0) / TOTAL);
    steps.forEach((s, i) => s.querySelector("button").addEventListener("click", () => { tl.progress(sceneEnd(i) / TOTAL); mark(i / steps.length); }));
    return;
  }

  // A história toca sozinha (cerca de 3 s por passo) enquanto a seção está na tela.
  // Nada de prender a rolagem: quem quiser rever um passo clica nele.
  tl.timeScale(.34).repeat(-1).repeatDelay(1.4);
  tl.eventCallback("onUpdate", () => mark(tl.progress()));
  const sceneStart = (i) => (i ? i - 0.06 : 0);
  ScrollTrigger.create({
    trigger: "#sob-encomenda", start: "top 80%", end: "bottom 20%",
    onToggle: (s) => (s.isActive ? tl.play() : tl.pause())
  });
  steps.forEach((s, i) => s.querySelector("button").addEventListener("click", () => {
    tl.totalTime(tl.totalTime() - tl.time() + sceneStart(i)).play();
    mark(sceneStart(i) / TOTAL);
  }));
})();
