/**
 * Christmas snow (Admin > Settings). Loaded only while the snow is switched on.
 * Three depths of flakes (small and soft far away, bigger six-armed crystals close up) drift down
 * a full-screen canvas that never takes clicks, with a gentle changing wind.
 * Stops while the tab is hidden, and does nothing for visitors who prefer less motion.
 */
(function () {
  'use strict';

  const canvas = document.getElementById('festiveSnow');
  if (!canvas || !canvas.getContext) return;
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    canvas.remove();
    return;
  }

  const ctx = canvas.getContext('2d');
  const ratio = Math.min(window.devicePixelRatio || 1, 2);

  // ---- Flake pictures, drawn once and reused (fast) ----
  // White with a soft blue-grey edge, so they show on the cream pages as well as on photos.
  function sprite(size, drawFn) {
    const c = document.createElement('canvas');
    const px = Math.ceil(size * ratio);
    c.width = c.height = px;
    const g = c.getContext('2d');
    g.scale(ratio, ratio);
    g.translate(size / 2, size / 2);
    drawFn(g, size / 2);
    return c;
  }
  const softDot = (blur) => sprite(24, (g, r) => {
    const grad = g.createRadialGradient(0, 0, 0, 0, 0, r);
    grad.addColorStop(0, 'rgba(255,255,255,1)');
    grad.addColorStop(blur ? 0.35 : 0.55, 'rgba(255,255,255,0.95)');
    grad.addColorStop(blur ? 0.75 : 0.72, 'rgba(200,214,230,0.55)');
    grad.addColorStop(1, 'rgba(200,214,230,0)');
    g.fillStyle = grad;
    g.beginPath(); g.arc(0, 0, r, 0, Math.PI * 2); g.fill();
  });
  const crystal = sprite(40, (g, r) => {
    const arm = r * 0.82;
    const drawArms = (stroke, width) => {
      g.strokeStyle = stroke; g.lineWidth = width; g.lineCap = 'round';
      for (let k = 0; k < 6; k++) {
        g.save(); g.rotate((Math.PI / 3) * k);
        g.beginPath();
        g.moveTo(0, 0); g.lineTo(0, -arm);
        g.moveTo(0, -arm * 0.45); g.lineTo(-arm * 0.22, -arm * 0.62);
        g.moveTo(0, -arm * 0.45); g.lineTo(arm * 0.22, -arm * 0.62);
        g.moveTo(0, -arm * 0.72); g.lineTo(-arm * 0.14, -arm * 0.84);
        g.moveTo(0, -arm * 0.72); g.lineTo(arm * 0.14, -arm * 0.84);
        g.stroke(); g.restore();
      }
    };
    drawArms('rgba(130,155,185,0.55)', 3.2); // soft edge
    drawArms('rgba(255,255,255,1)', 1.7);
    g.fillStyle = '#fff'; g.beginPath(); g.arc(0, 0, 2.2, 0, Math.PI * 2); g.fill();
  });
  const SPRITES = { far: softDot(true), mid: softDot(false), crystal: crystal };

  // depth: 0 = far (small, slow, faint) ... 2 = near (big crystals, faster)
  const LAYERS = [
    { share: 0.45, size: [3, 5],   speed: [14, 24], alpha: [0.45, 0.7], img: 'far' },
    { share: 0.38, size: [5, 8],   speed: [24, 40], alpha: [0.7, 0.95], img: 'mid' },
    { share: 0.17, size: [12, 20], speed: [36, 58], alpha: [0.85, 1],   img: 'crystal' },
  ];
  const rand = (a, b) => a + Math.random() * (b - a);

  let width = 0;
  let height = 0;
  let flakes = [];
  let frame = null;
  let last = 0;
  let windNow = 0;
  let windGoal = 0;
  let windTimer = 0;

  function makeFlake(layer, anywhere) {
    const L = LAYERS[layer];
    return {
      layer,
      img: SPRITES[L.img],
      size: rand(L.size[0], L.size[1]),
      x: Math.random() * width,
      y: anywhere ? Math.random() * height : -20,
      speed: rand(L.speed[0], L.speed[1]),
      sway: rand(8, 26),
      phase: Math.random() * Math.PI * 2,
      spin: L.img === 'crystal' ? rand(-0.6, 0.6) : 0,
      angle: Math.random() * Math.PI,
      alpha: rand(L.alpha[0], L.alpha[1]),
    };
  }

  function resize() {
    width = window.innerWidth;
    height = window.innerHeight;
    canvas.width = Math.round(width * ratio);
    canvas.height = Math.round(height * ratio);
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    // About one flake per 9,000 square pixels, at most 170 (gentle, and light on phones)
    const total = Math.min(170, Math.round((width * height) / 9000));
    flakes = [];
    LAYERS.forEach((L, i) => {
      for (let n = 0; n < Math.round(total * L.share); n++) flakes.push(makeFlake(i, true));
    });
  }

  function draw(now) {
    const dt = last ? Math.min((now - last) / 1000, 0.05) : 0;
    last = now;

    // The wind changes direction slowly every few seconds
    windTimer -= dt;
    if (windTimer <= 0) { windGoal = rand(-18, 18); windTimer = rand(4, 9); }
    windNow += (windGoal - windNow) * Math.min(1, dt * 0.4);

    ctx.clearRect(0, 0, width, height);
    for (const f of flakes) {
      f.y += f.speed * dt;
      f.phase += dt * 0.8;
      f.angle += f.spin * dt;
      f.x += windNow * (0.5 + f.layer * 0.35) * dt;
      if (f.x < -30) f.x += width + 60;
      if (f.x > width + 30) f.x -= width + 60;
      if (f.y - f.size > height) Object.assign(f, makeFlake(f.layer, false));

      const x = f.x + Math.sin(f.phase) * f.sway;
      ctx.globalAlpha = f.alpha;
      if (f.spin) {
        ctx.save();
        ctx.translate(x, f.y);
        ctx.rotate(f.angle);
        ctx.drawImage(f.img, -f.size / 2, -f.size / 2, f.size, f.size);
        ctx.restore();
      } else {
        ctx.drawImage(f.img, x - f.size / 2, f.y - f.size / 2, f.size, f.size);
      }
    }
    ctx.globalAlpha = 1;
    frame = requestAnimationFrame(draw);
  }

  function start() {
    if (frame === null) { last = 0; frame = requestAnimationFrame(draw); }
  }
  function stop() {
    if (frame !== null) { cancelAnimationFrame(frame); frame = null; }
  }

  resize();
  let resizeTimer = null;
  window.addEventListener('resize', () => { clearTimeout(resizeTimer); resizeTimer = setTimeout(resize, 150); });
  document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
  start();
})();
