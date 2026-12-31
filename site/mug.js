/*
 * Caneca ilustrativa em SVG (usada só enquanto não houver foto/mockup real do produto).
 */
(() => {
  const PLUM = "#3F0941", CORAL = "#FC4436", YELLOW = "#FEE33F";
  const FONTS = {
    fun: "'Rubik', sans-serif",
    hand: "'Caveat', cursive",
    classic: "'Montserrat', sans-serif"
  };
  const MUGS = {
    branca: { body: "#FFFFFF", handle: "#FFFFFF", inner: "#EDE6EE", label: "Branca" },
    coral: { body: "#FFFFFF", handle: CORAL, inner: CORAL, label: "Alça e interior coral" },
    ameixa: { body: "#FFFFFF", handle: PLUM, inner: PLUM, label: "Alça e interior ameixa" },
    magica: { body: "#1D1A1F", handle: "#1D1A1F", inner: "#2C272F", label: "Mágica" }
  };
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

  let uid = 0;
  const BODY = "M40 62V242A100 24 0 0 0 240 242V62Z";
  function mugSVG(model, art) {
    const m = MUGS[model] || MUGS.branca;
    const id = "m" + ++uid;
    const dark = model === "magica";
    return `<svg viewBox="0 0 300 290" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
      <defs>
        <linearGradient id="${id}s" x1="0" x2="1">
          <stop offset="0" stop-color="#000" stop-opacity="${dark ? .45 : .16}"/>
          <stop offset=".14" stop-color="#000" stop-opacity="0"/>
          <stop offset=".24" stop-color="#fff" stop-opacity="${dark ? .14 : .5}"/>
          <stop offset=".36" stop-color="#fff" stop-opacity="0"/>
          <stop offset=".78" stop-color="#000" stop-opacity="0"/>
          <stop offset="1" stop-color="#000" stop-opacity="${dark ? .5 : .2}"/>
        </linearGradient>
        <linearGradient id="${id}h" x1="0" x2="1">
          <stop offset="0" stop-color="#000" stop-opacity=".22"/>
          <stop offset=".5" stop-color="#fff" stop-opacity=".18"/>
          <stop offset="1" stop-color="#000" stop-opacity=".18"/>
        </linearGradient>
        <radialGradient id="${id}i" cx=".5" cy=".2" r=".8">
          <stop offset="0" stop-color="#000" stop-opacity=".35"/>
          <stop offset="1" stop-color="#000" stop-opacity="0"/>
        </radialGradient>
        <clipPath id="${id}c"><path d="${BODY}"/></clipPath>
      </defs>
      <ellipse cx="142" cy="268" rx="112" ry="15" fill="${PLUM}" opacity=".16"/>
      <path d="M226 100C298 94 304 222 226 226V200C268 198 268 124 226 126Z" fill="${m.handle}"/>
      <path d="M226 100C298 94 304 222 226 226V200C268 198 268 124 226 126Z" fill="url(#${id}h)"/>
      <path d="${BODY}" fill="${m.body}"/>
      <g clip-path="url(#${id}c)"><g transform="translate(140 162)">${art || ""}</g></g>
      <path d="${BODY}" fill="url(#${id}s)"/>
      <ellipse cx="140" cy="62" rx="100" ry="24" fill="${m.body}"/>
      <ellipse cx="140" cy="62" rx="100" ry="24" fill="url(#${id}s)"/>
      <ellipse cx="140" cy="64" rx="91" ry="19" fill="${m.inner}"/>
      <ellipse cx="140" cy="64" rx="91" ry="19" fill="url(#${id}i)"/>
      <path d="${BODY}" fill="none" stroke="${PLUM}" stroke-opacity=".12" stroke-width="1.5"/>
    </svg>`;
  }

  const t = (txt, y, size, fill, o = {}) =>
    `<text x="${o.x || 0}" y="${y}" text-anchor="middle" font-family="${o.font || FONTS.fun}" font-weight="${o.w || 800}" font-size="${size}" fill="${fill}" letter-spacing="${o.ls || 0}"${o.rot ? ` transform="rotate(${o.rot})"` : ""}>${esc(txt)}</text>`;
  const heart = (x, y, s, c) => `<path transform="translate(${x} ${y}) scale(${s})" d="M0 6C-6-4-18 0-14 10-11 17 0 24 0 24S11 17 14 10C18 0 6-4 0 6Z" fill="${c}"/>`;
  const star = (x, y, s, c) => `<path transform="translate(${x} ${y}) scale(${s})" d="M0-12C1.5-3 3-1.5 12 0 3 1.5 1.5 3 0 12-1.5 3-3 1.5-12 0-3-1.5-1.5-3 0-12Z" fill="${c}"/>`;
  const paw = (x, y, s, c) => `<g transform="translate(${x} ${y}) scale(${s})" fill="${c}"><ellipse cx="0" cy="8" rx="11" ry="9"/><circle cx="-12" cy="-6" r="5"/><circle cx="-4" cy="-13" r="5"/><circle cx="5" cy="-13" r="5"/><circle cx="13" cy="-6" r="5"/></g>`;
  const lights = (y) => {
    const cols = [CORAL, YELLOW, "#4BB37A", CORAL, YELLOW, "#4BB37A", CORAL];
    let s = `<path d="M-100 ${y}Q-70 ${y + 14} -40 ${y}T20 ${y}T80 ${y}T140 ${y}" fill="none" stroke="${PLUM}" stroke-width="2"/>`;
    cols.forEach((c, i) => { const x = -90 + i * 28; s += `<ellipse cx="${x}" cy="${y + 13 + (i % 2 ? -4 : 2)}" rx="5" ry="8" fill="${c}"/>`; });
    return s;
  };

  const ARTS = {
    cafe: () => t("café", -6, 60, PLUM, { rot: -6 }) + t("primeiro,", 28, 21, PLUM, { w: 700, rot: -6 }) + t("gente depois", 54, 21, CORAL, { w: 700, rot: -6 }),
    amor: () => t("você", -20, 42, PLUM, { rot: -5 }) + heart(0, 2, 1.2, CORAL) + t("eu", 72, 42, PLUM, { rot: -5 }),
    pet: () => paw(0, -34, 1.5, CORAL) + t("pai de", 14, 26, PLUM, { w: 700 }) + t("pet", 58, 50, PLUM),
    reuniao: () => `<rect x="-22" y="-64" width="44" height="30" rx="4" fill="none" stroke="${CORAL}" stroke-width="4"/><path d="M-20-60 0-46 20-60" fill="none" stroke="${CORAL}" stroke-width="4" stroke-linejoin="round"/>` +
      t("essa reunião", -4, 22, PLUM, { w: 700 }) + t("podia ser", 24, 22, PLUM, { w: 700 }) + t("um e-mail", 60, 34, CORAL),
    mae: () => t("mãe", 0, 66, PLUM, { rot: -6 }) + t("nota 1000", 42, 27, CORAL, { rot: -6 }) + star(64, -48, 1, CORAL),
    bomdia: () => `<path d="M-34-26A34 34 0 0 1 34-26Z" fill="${YELLOW}"/>` + [-60, -30, 0, 30, 60].map((a) => `<rect x="-2" y="-76" width="4" height="12" rx="2" fill="${CORAL}" transform="rotate(${a} 0 -26)"/>`).join("") +
      t("bom dia", 10, 38, PLUM) + t("só depois das 10", 38, 17, PLUM, { font: FONTS.classic, w: 600 }),
    gato: () => `<path d="M-26-32-28-62-10-46H10L28-62 26-32C26-16 14-8 0-8S-26-16-26-32Z" fill="${PLUM}"/><circle cx="-9" cy="-32" r="3.5" fill="#fff"/><circle cx="9" cy="-32" r="3.5" fill="#fff"/>` +
      t("mãe de", 20, 24, PLUM, { w: 700 }) + t("gato", 62, 46, CORAL),
    patas: () => paw(-44, -46, 0.9, CORAL) + paw(44, -46, 0.9, CORAL) + t("meu filho", -2, 26, PLUM, { w: 700 }) + t("tem 4", 34, 34, PLUM) + t("patas", 68, 34, CORAL),
    coragem: () => t("café,", -30, 30, PLUM, { w: 700 }) + t("coragem", 12, 46, PLUM) + t("e boletos", 46, 26, CORAL, { font: FONTS.hand, w: 700 }),
    "natal-ho": () => star(0, -58, 1, CORAL) + t("ho ho", -12, 52, PLUM, { rot: -5 }) + t("hoje não", 30, 30, CORAL, { rot: -5 }),
    "amigo-secreto": () => t("tirei você no", -34, 20, PLUM, { w: 700 }) + t("amigo", 4, 42, PLUM) + t("secreto", 42, 42, PLUM) + t("e gostei", 70, 24, CORAL, { font: FONTS.hand, w: 700 }),
    "natal-pisca": () => lights(-70) + t("eu vou pelo", -4, 24, PLUM, { w: 700 }) + t("panetone", 38, 44, CORAL),
    magica: () => star(-58, -44, 0.9, YELLOW) + t("te amo", -2, 46, YELLOW, { font: FONTS.hand, w: 700 }) + t("mais que café", 32, 22, "#fff", { w: 700 }) + heart(0, 46, 0.8, CORAL),
    "magica-dinda": () => t("quer ser", -18, 40, YELLOW, { font: FONTS.hand, w: 700 }) + t("minha dinda?", 18, 28, "#fff") + heart(-14, 36, 0.7, CORAL) + heart(14, 36, 0.7, CORAL),
    "magica-papai": () => star(56, -40, 1, YELLOW) + t("você vai ser", -16, 22, "#fff", { w: 700 }) + t("papai!", 34, 60, YELLOW, { font: FONTS.hand, w: 700 }),
    home: () => t("home", -18, 44, PLUM) + t("office", 22, 44, PLUM) + t("pijama oficial", 52, 17, CORAL, { font: FONTS.classic, w: 700 }),
    // Versos de exemplo (somem quando houver fotoVerso)
    verso: () => heart(0, -50, 1.3, CORAL) + t("feita com", 8, 24, PLUM, { font: FONTS.hand, w: 700, rot: -4 }) + t("carinho", 40, 40, PLUM, { rot: -4 }) + star(70, -30, .8, CORAL),
    "verso-shh": () => t("shhh!", -4, 58, CORAL, { rot: -6 }) + t("não conta", 30, 22, PLUM, { w: 700, rot: -6 }) + t("pra ninguém", 56, 22, PLUM, { w: 700, rot: -6 }),
    "verso-cafe": () => `<path d="M-22-60c-6-8 6-12 0-20M0-60c-6-8 6-12 0-20M22-60c-6-8 6-12 0-20" fill="none" stroke="${CORAL}" stroke-width="4" stroke-linecap="round"/>` +
      t("depois do", -10, 24, PLUM, { w: 700 }) + t("café a gente", 18, 24, PLUM, { w: 700 }) + t("conversa", 56, 38, CORAL),
    "verso-amor": () => heart(-46, -40, .9, CORAL) + heart(46, -40, .9, CORAL) + t("pra", -6, 26, PLUM, { w: 700 }) + t("sempre", 36, 46, CORAL, { rot: -4 })
  };

  window.BILLIE_MUG = { mugSVG, ARTS, MUGS, FONTS, t, star, heart, esc };
})();
