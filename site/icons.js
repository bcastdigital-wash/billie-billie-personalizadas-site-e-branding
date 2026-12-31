/* Ícones das categorias — Billie Billie
   Traço na cor do texto (ameixa) + preenchimento em var(--acc). viewBox 48×48. */
(() => {
  const STAR = (cx, cy, R, r) => {
    let d = "";
    for (let i = 0; i < 10; i++) {
      const a = (Math.PI / 5) * i - Math.PI / 2, k = i % 2 ? r : R;
      d += `${i ? "L" : "M"}${(cx + k * Math.cos(a)).toFixed(2)} ${(cy + k * Math.sin(a)).toFixed(2)}`;
    }
    return d + "Z";
  };
  const PETAL = "M24 23.5c-5.8-3.3-8.4-10-4.6-16.3 1.3 1.9 2.8 2.7 4.6 2.7s3.3-.8 4.6-2.7c3.8 6.3 1.2 13-4.6 16.3z";

  const P = {
    engracadas: `<circle class="f" cx="24" cy="24" r="17"/><path d="M14.8 20.2q2.7-3.6 5.4 0M27.8 20.2q2.7-3.6 5.4 0"/><path class="w" d="M15 26.5h18a9 9 0 0 1-18 0z"/><path d="M19.5 33.6q4.5-2.6 9 0"/>`,
    amor: `<path class="f" d="M22 40S7 31 7 19.8A8 8 0 0 1 22 15.6a8 8 0 0 1 15 4.2C37 31 22 40 22 40z"/><path class="w" d="M36.5 6.5c1 2.4 1.8 3.2 4.2 4.2-2.4 1-3.2 1.8-4.2 4.2-1-2.4-1.8-3.2-4.2-4.2 2.4-1 3.2-1.8 4.2-4.2z"/>`,
    familia: `<path class="w" d="M11.5 20.5v17.5h25V20.5"/><path d="M7 23 24 9l17 14"/><path class="f" d="M24 34.5s-6.5-3.8-6.5-8.1a3.3 3.3 0 0 1 6.5-1.3 3.3 3.3 0 0 1 6.5 1.3c0 4.3-6.5 8.1-6.5 8.1z"/>`,
    amizade: `<circle class="w" cx="31.5" cy="16" r="5.5"/><path class="w" d="M23 38v-3.5a10 10 0 0 1 19 0V38z"/><circle class="f" cx="17" cy="18" r="6"/><path class="f" d="M6 39v-3a11 11 0 0 1 22 0v3z"/>`,
    pet: `<path class="f" d="M24 25.5c-5.5 0-11 5.4-11 10.2 0 3.1 2.6 4.8 5.3 4.8 2.2 0 3.8-1.1 5.7-1.1s3.5 1.1 5.7 1.1c2.7 0 5.3-1.7 5.3-4.8 0-4.8-5.5-10.2-11-10.2z"/><ellipse class="w" cx="11.8" cy="20.5" rx="3.5" ry="4.4" transform="rotate(-18 11.8 20.5)"/><ellipse class="w" cx="19.4" cy="12.6" rx="3.6" ry="4.6"/><ellipse class="w" cx="28.6" cy="12.6" rx="3.6" ry="4.6"/><ellipse class="w" cx="36.2" cy="20.5" rx="3.5" ry="4.4" transform="rotate(18 36.2 20.5)"/>`,
    fe: `<path class="f" d="M20.5 6h7v8.5H35v7h-7.5V41h-7V21.5H13v-7h7.5z"/><path d="M8.5 9.5l3 2.6M39.5 9.5l-3 2.6M6 21.5h3.5M42 21.5h-3.5M9 33l3-1.6M39 33l-3-1.6"/>`,
    profissoes: `<path d="M18 15v-3a3 3 0 0 1 3-3h6a3 3 0 0 1 3 3v3"/><rect class="f" x="6.5" y="15" width="35" height="23.5" rx="4.5"/><path d="M6.5 25.5h35"/><rect class="w" x="20" y="22" width="8" height="7" rx="2"/>`,
    esportes: `<path d="M15 11H9.5v2.5A6.5 6.5 0 0 0 16 20M33 11h5.5v2.5A6.5 6.5 0 0 1 32 20"/><path class="f" d="M15 7.5h18V17a9 9 0 0 1-18 0z"/><path d="M24 26v6.5"/><path class="w" d="M16.5 40.5h15V37a3 3 0 0 0-3-3h-9a3 3 0 0 0-3 3z"/><path class="w" d="M24 11.5l1.2 2.5 2.7.3-2 1.8.6 2.7-2.5-1.4-2.5 1.4.6-2.7-2-1.8 2.7-.3z" stroke-width="1.6"/>`,
    anime: [0, 72, 144, 216, 288].map((a) => `<path class="f" d="${PETAL}" transform="rotate(${a} 24 24)"/>`).join("") + `<circle class="w" cx="24" cy="24.5" r="4"/>`,
    geek: `<path class="f" d="M15 14h18a9 9 0 0 1 8.7 6.7l2.3 9A5 5 0 0 1 35.6 34l-4.1-4.5h-15L12.4 34A5 5 0 0 1 4 29.7l2.3-9A9 9 0 0 1 15 14z"/><path d="M14.5 19.5v6.5M11.25 22.75h6.5"/><circle class="d" cx="32.5" cy="20" r="1.9"/><circle class="d" cx="36" cy="24" r="1.9"/><circle class="d" cx="29" cy="24" r="1.9"/>`,
    infantil: `<circle class="f" cx="12.5" cy="13.5" r="5.5"/><circle class="f" cx="35.5" cy="13.5" r="5.5"/><circle class="w" cx="24" cy="26" r="14"/><ellipse class="f" cx="24" cy="31" rx="6.5" ry="5"/><ellipse class="d" cx="24" cy="29.2" rx="2.3" ry="1.6"/><circle class="d" cx="18.3" cy="22.5" r="1.7"/><circle class="d" cx="29.7" cy="22.5" r="1.7"/><path d="M24 30.8v2.2" stroke-width="2"/>`,
    aniversarios: `<path d="M24 23.5v-7"/><path class="c" d="M24 13.2c-2.1-1.6-2.4-3.8 0-7 2.4 3.2 2.1 5.4 0 7z" stroke-width="2"/><rect class="f" x="8.5" y="23.5" width="31" height="15" rx="3.5"/><path d="M8.5 30.2c2.6 2.2 5.2 2.2 7.8 0s5.2-2.2 7.8 0 5.2 2.2 7.8 0 5.2-2.2 7.6 0"/><path d="M5 40h38"/>`,
    inspiracao: `<path class="f" d="M19.5 6.5c1.2 7.8 4.4 11 12.2 12.2-7.8 1.2-11 4.4-12.2 12.2-1.2-7.8-4.4-11-12.2-12.2 7.8-1.2 11-4.4 12.2-12.2z"/><path class="w" d="M35 26.5c.7 4.4 2.5 6.2 6.9 6.9-4.4.7-6.2 2.5-6.9 6.9-.7-4.4-2.5-6.2-6.9-6.9 4.4-.7 6.2-2.5 6.9-6.9z"/><circle class="d" cx="37.5" cy="10" r="2"/><circle class="d" cx="10" cy="38" r="1.6"/>`,
    sotaque: `<path class="f" d="M12 8.5h24a6 6 0 0 1 6 6v12a6 6 0 0 1-6 6H22.5l-8.5 7v-7h-2a6 6 0 0 1-6-6v-12a6 6 0 0 1 6-6z"/><path class="w" d="M24 14v9"/><circle cx="24" cy="27.6" r="1.4" fill="currentColor" stroke="none"/>`,
    cafe: `<path d="M16 4.5c-2 2.6 2 4.2 0 6.8M23 4.5c-2 2.6 2 4.2 0 6.8"/><path d="M33 20.5h3a5.5 5.5 0 0 1 0 11h-3.6"/><path class="f" d="M8.5 16.5h25V30a10 10 0 0 1-10 10h-5a10 10 0 0 1-10-10z"/><path class="w" d="M16.8 27.8a2.7 2.7 0 0 1 4.2-2.6 2.7 2.7 0 0 1 4.2 2.6c-.6 2.4-4.2 4.4-4.2 4.4s-3.6-2-4.2-4.4z" stroke-width="2"/>`,
    datas: `<rect class="w" x="6.5" y="10" width="35" height="30" rx="5"/><path class="f" d="M6.5 15a5 5 0 0 1 5-5h25a5 5 0 0 1 5 5v4h-35z"/><path d="M16 6v7.5M32 6v7.5"/><path class="f" d="${STAR(24, 29.5, 7, 3)}" stroke-width="2.2"/>`,
    personalizada: `<path class="f" d="M24 6.5C14.2 6.5 6.5 13.9 6.5 23.3c0 9.4 7.4 17.2 16.5 17.2 3.2 0 4.4-2.3 3.2-4.7-1.2-2.6.4-4.8 3.5-4.8H34c4.4 0 7.5-3.2 7.5-7.4C41.5 14.4 33.5 6.5 24 6.5z"/><circle class="w" cx="15" cy="22" r="2.8"/><circle class="c" cx="20.5" cy="14.5" r="2.8"/><circle class="d" cx="29.5" cy="14.5" r="2.8"/><circle class="w" cx="34.5" cy="21.5" r="2.8"/>`
  };

  const svg = (id, cls = "ico") => P[id]
    ? `<svg class="${cls}" viewBox="0 0 48 48" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">${P[id]}</svg>`
    : "";

  window.BILLIE_ICONS = { svg, ids: Object.keys(P) };
})();
