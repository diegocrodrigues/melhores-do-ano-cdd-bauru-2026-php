const WHITE = ['#fff', '#fff', '#e0e0e0', '#a8a8a8', '#6e6e6e'];
const GOLD = ['#ffd700', '#f5c518', '#e6b422', '#d4af37', '#fff3b0', '#e8e8e8', '#c0c0c0', '#a9a9a9'];

export const prefersReducedMotion = () => matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Confete no canvas. Devolve uma função que cancela a animação. */
export function burst(canvas: HTMLCanvasElement, gold: boolean): () => void {
  const ctx = canvas.getContext('2d');
  if (!ctx || prefersReducedMotion()) return () => undefined;
  const dpr = window.devicePixelRatio || 1;
  const { innerWidth: w, innerHeight: h } = window;
  canvas.width = w * dpr;
  canvas.height = h * dpr;
  ctx.scale(dpr, dpr);
  const shades = gold ? GOLD : WHITE;
  const ps = Array.from({ length: 150 }, () => ({
    x: w / 2, y: h * 0.45,
    vx: (Math.random() - 0.5) * 16, vy: -Math.random() * 15 - 4,
    w: 5 + Math.random() * 7, h: 3 + Math.random() * 5, r: Math.random() * 6, vr: (Math.random() - 0.5) * 0.4,
    c: shades[Math.floor(Math.random() * shades.length)] ?? '#fff',
  }));
  const t0 = performance.now();
  let raf = 0;
  const tick = (now: number) => {
    const t = now - t0;
    ctx.clearRect(0, 0, w, h);
    for (const p of ps) {
      p.vy += 0.32; p.vx *= 0.99; p.x += p.vx; p.y += p.vy; p.r += p.vr;
      ctx.save();
      ctx.globalAlpha = Math.max(0, 1 - t / 3400);
      ctx.translate(p.x, p.y); ctx.rotate(p.r); ctx.fillStyle = p.c; ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
      ctx.restore();
    }
    if (t < 3400) raf = requestAnimationFrame(tick); else ctx.clearRect(0, 0, w, h);
  };
  raf = requestAnimationFrame(tick);
  return () => cancelAnimationFrame(raf);
}
