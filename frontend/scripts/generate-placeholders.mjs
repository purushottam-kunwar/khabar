import { mkdirSync, writeFileSync, readdirSync, unlinkSync } from "node:fs";

// Placeholder artwork for the demo content. The original site's photography was
// hosted on a third-party mirror that no longer serves it, so each article gets
// an abstract gradient tinted to its section. Deliberately not fake photography.

const FAMILIES = {
  national: ["#7f1d1d", "#b91c1c", "#dc2626"],
  information: ["#7c2d12", "#c2410c", "#f97316"],
  "focus": ["#3b0764", "#7e22ce", "#a855f7"],
  entertainment: ["#500724", "#be185d", "#ec4899"],
  opinion: ["#1e293b", "#334155", "#475569"],
  automobiles: ["#134e4a", "#0f766e", "#14b8a6"],
  business: ["#1e3a8a", "#1d4ed8", "#3b82f6"],
  "share-market": ["#14532d", "#15803d", "#22c55e"],
  sports: ["#164e63", "#0e7490", "#06b6d4"],
};

const VARIANTS = 6;

function article(id, from, to, seed) {
  const r1 = 70 + (seed * 23) % 90;
  const r2 = 40 + (seed * 37) % 70;
  const cx1 = 140 + (seed * 61) % 520;
  const cy1 = 130 + (seed * 47) % 240;
  const cx2 = 620 - (seed * 53) % 400;
  const cy2 = 390 - (seed * 29) % 250;
  const fold = 320 + (seed * 19) % 120;
  const angle = seed % 2 ? { x1: 0, y1: 0, x2: 1, y2: 1 } : { x1: 1, y1: 0, x2: 0, y2: 1 };

  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 500" width="800" height="500" role="img" aria-label="Placeholder image">
  <defs>
    <linearGradient id="${id}" x1="${angle.x1}" y1="${angle.y1}" x2="${angle.x2}" y2="${angle.y2}">
      <stop offset="0" stop-color="${from}"/>
      <stop offset="1" stop-color="${to}"/>
    </linearGradient>
  </defs>
  <rect width="800" height="500" fill="url(#${id})"/>
  <g fill="#ffffff" opacity="0.10">
    <circle cx="${cx1}" cy="${cy1}" r="${r1}"/>
    <circle cx="${cx2}" cy="${cy2}" r="${r2}"/>
  </g>
  <path d="M0 500 L800 ${fold} L800 500 Z" fill="#000000" opacity="0.18"/>
  <text x="740" y="78" text-anchor="end" font-family="system-ui, sans-serif" font-size="18" font-weight="600"
        fill="#ffffff" opacity="0.5" letter-spacing="3">KHABAR</text>
</svg>
`;
}

mkdirSync("public/images", { recursive: true });
for (const f of readdirSync("public/images")) {
  if (f.endsWith(".svg") && f !== "logo.svg") unlinkSync(`public/images/${f}`);
}

let count = 0;
for (const [category, shades] of Object.entries(FAMILIES)) {
  for (let v = 1; v <= VARIANTS; v++) {
    const from = shades[(v - 1) % shades.length];
    const to = shades[(v + 1) % shades.length];
    const id = `${category}-${v}`.replace(/[^a-z0-9-]/g, "");
    writeFileSync(`public/images/${category}-${v}.svg`, article(id, from, to, v * 7 + category.length));
    count++;
  }
}

writeFileSync("public/images/logo.svg", `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 140 140" width="140" height="140" role="img" aria-label="Khabar logo">
  <rect width="140" height="140" rx="16" fill="#d01812"/>
  <text x="70" y="66" text-anchor="middle" font-family="system-ui, sans-serif"
        font-size="25" font-weight="700" fill="#ffffff" letter-spacing="1">KHABAR</text>
  <line x1="30" y1="82" x2="110" y2="82" stroke="#ffffff" stroke-width="3" opacity="0.65"/>
  <text x="70" y="108" text-anchor="middle" font-family="system-ui, sans-serif"
        font-size="15" fill="#ffffff" opacity="0.85">NEPAL</text>
</svg>
`);

console.log(`generated ${count} article placeholders + logo`);
