(() => {
'use strict';
const $ = (s, e = document) => e.querySelector(s), $$ = (s, e = document) => [...e.querySelectorAll(s)];
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));

// menus
$('.hamb')?.addEventListener('click', e => { const a = $('.menu').classList.toggle('aberto'); e.currentTarget.setAttribute('aria-expanded', a); });
const fecha = menos => $$('.menu .abre').forEach(b => { if (b !== menos) { b.setAttribute('aria-expanded', 'false'); b.nextElementSibling.classList.remove('aberto'); } });
$$('.menu .abre').forEach(b => b.addEventListener('click', () => { fecha(b); const a = b.nextElementSibling.classList.toggle('aberto'); b.setAttribute('aria-expanded', a); }));
document.addEventListener('click', e => { if (!e.target.closest('.menu')) fecha(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') fecha(); });

// confirmações e envio automático
document.addEventListener('submit', e => { const m = e.target.dataset.confirma; if (m && !confirm(m)) e.preventDefault(); });
document.addEventListener('change', e => { if (e.target.matches('[data-envia]')) e.target.form.submit(); });

// autocompletar: <div class="ac"><input data-sug="url"></div>; data-ir navega, senão dispara "escolha"
$$('input[data-sug]').forEach((inp, n) => {
  const ul = document.createElement('ul'); ul.className = 'sug'; ul.hidden = true; ul.id = 'sug' + n; ul.setAttribute('role', 'listbox');
  inp.parentElement.append(ul); inp.autocomplete = 'off';
  for (const [k, v] of [['role', 'combobox'], ['aria-autocomplete', 'list'], ['aria-controls', ul.id], ['aria-expanded', 'false']]) inp.setAttribute(k, v);
  let t, itens = [], i = -1, pedido = 0;
  const mostra = v => { ul.hidden = !v; inp.setAttribute('aria-expanded', v); if (!v) i = -1; };
  const marca = () => $$('li', ul).forEach((li, k) => { li.setAttribute('aria-selected', k === i); if (k === i) { li.scrollIntoView({block: 'nearest'}); inp.setAttribute('aria-activedescendant', li.id); } });
  const escolhe = k => { const x = itens[k]; if (!x) return; mostra(false); if ('ir' in inp.dataset) location = x.url; else { inp.value = x.texto; inp.dispatchEvent(new CustomEvent('escolha', {detail: x, bubbles: true})); } };
  inp.addEventListener('input', () => { clearTimeout(t); const q = inp.value.trim(); if (!q || /[*?]/.test(q)) return mostra(false);
    t = setTimeout(async () => { const p = ++pedido; try { const r = await fetch(inp.dataset.sug + '?q=' + encodeURIComponent(q), {headers: {Accept: 'application/json'}}); if (!r.ok || p !== pedido) return;
      itens = await r.json(); i = -1; ul.innerHTML = itens.map((x, k) => `<li role="option" id="${ul.id}-${k}" aria-selected="false"><b>${esc(x.texto)}</b><span>${esc(x.info)}</span></li>`).join(''); mostra(itens.length > 0 && document.activeElement === inp); } catch {} }, 160); });
  inp.addEventListener('keydown', e => { if (ul.hidden) return; if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); i = (i + (e.key === 'ArrowDown' ? 1 : -1) + itens.length) % itens.length; marca(); } else if (e.key === 'Enter' && i >= 0) { e.preventDefault(); escolhe(i); } else if (e.key === 'Escape') mostra(false); });
  ul.addEventListener('mousedown', e => { e.preventDefault(); const li = e.target.closest('li'); if (li) escolhe([...ul.children].indexOf(li)); });
  inp.addEventListener('blur', () => mostra(false));
});

// teclado de caracteres especiais
$$('.tec').forEach(t => t.addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return; const a = $(t.dataset.alvo); a.setRangeText(b.textContent, a.selectionStart, a.selectionEnd, 'end'); a.focus(); }));
$$('[data-copia]').forEach(b => b.addEventListener('click', async () => { await navigator.clipboard.writeText($(b.dataset.copia).innerText.trim()); const x = b.textContent; b.textContent = 'Copiado'; setTimeout(() => b.textContent = x, 1500); }));

// gráficos: <div class="graf" data-g='{"tipo":"linha|coluna","x":[…],"series":[{"nome","v":[…],"abs":[…]}],"un":"…"}'>
const CORES = ['--s1', '--s2', '--s3', '--s4', '--s5', '--s6'].map(v => getComputedStyle(document.documentElement).getPropertyValue(v).trim());
const fmt = n => n.toLocaleString('pt-BR', {maximumFractionDigits: n < 10 ? 2 : 0});
const passo = m => { const p = 10 ** Math.floor(Math.log10(m / 4 || 1)); return [1, 2, 2.5, 5, 10].map(k => k * p).find(s => m / s <= 5); };
$$('.graf[data-g]').forEach(el => {
  const g = JSON.parse(el.dataset.g), W = Math.max(320, el.clientWidth), H = g.alt || 260, me = 48, md = 14, mt = 10, mb = 30, n = g.x.length;
  const max = Math.max(...g.series.flatMap(s => s.v), 0) || 1, st = passo(max), topo = Math.ceil(max / st) * st;
  const lw = (W - me - md) / n, X = i => me + lw * (i + .5), Y = v => mt + (H - mt - mb) * (1 - v / topo);
  let s = `<svg viewBox="0 0 ${W} ${H}" role="img" aria-label="${esc(g.titulo || 'Gráfico')}">`;
  for (let v = 0; v <= topo + 1e-9; v += st) s += `<line class="gr" x1="${me}" x2="${W - md}" y1="${Y(v)}" y2="${Y(v)}"/><text x="${me - 8}" y="${Y(v) + 4}" text-anchor="end">${fmt(v)}</text>`;
  const cada = Math.ceil(46 / lw);
  g.x.forEach((x, i) => { if (i % cada === 0) s += `<text x="${X(i)}" y="${H - 8}" text-anchor="middle">${esc(x)}</text>`; });
  if (g.tipo === 'coluna') { const w = Math.min(46, lw - 2); g.series[0].v.forEach((v, i) => { if (!v) return; const y = Y(v), h = Y(0) - y, r = Math.min(4, h); s += `<path class="ba" d="M${X(i) - w / 2} ${Y(0)}v${-(h - r)}q0 ${-r} ${r} ${-r}h${w - 2 * r}q${r} 0 ${r} ${r}v${h - r}z"/>`; }); }
  else g.series.forEach((se, k) => { s += `<polyline fill="none" stroke="${CORES[k]}" stroke-width="2" stroke-linejoin="round" points="${se.v.map((v, i) => X(i) + ',' + Y(v)).join(' ')}"/>` + se.v.map((v, i) => `<circle cx="${X(i)}" cy="${Y(v)}" r="4" fill="${CORES[k]}" stroke="#fff" stroke-width="2"/>`).join(''); });
  s += `<line class="cr" y1="${mt}" y2="${H - mb}" stroke="#9db3c8" visibility="hidden"/></svg>`;
  el.innerHTML = (g.series.length > 1 ? `<ul class="leg">${g.series.map((x, k) => `<li><i style="background:${CORES[k]}"></i>${esc(x.nome)}</li>`).join('')}</ul>` : '') + s + '<div class="balao"></div>';
  const svg = $('svg', el), b = $('.balao', el), cr = $('.cr', el);
  const ver = e => { const r = svg.getBoundingClientRect(), i = Math.floor(((e.clientX - r.left) * W / r.width - me) / lw); if (i < 0 || i >= n) return sai();
    b.innerHTML = `<b>${esc((g.rot || g.x)[i])}</b>` + g.series.map((x, k) => `<br>${g.series.length > 1 ? `<i style="display:inline-block;width:8px;height:8px;border-radius:50%;background:${CORES[k]};margin-right:6px"></i>${esc(x.nome)}: ` : ''}${fmt(x.v[i])} ${esc(g.un || '')}${x.abs ? ` (${fmt(x.abs[i])} ocorr.)` : ''}`).join('');
    const px = X(i) * r.width / W; b.style.top = (svg.offsetTop + 4) + 'px'; b.style.left = Math.min(Math.max(0, px + 12), el.clientWidth - b.offsetWidth) + 'px'; if (px + 12 + b.offsetWidth > el.clientWidth) b.style.left = Math.max(0, px - b.offsetWidth - 12) + 'px'; b.classList.add('on');
    if (g.tipo !== 'coluna') { cr.setAttribute('x1', X(i)); cr.setAttribute('x2', X(i)); cr.setAttribute('visibility', 'visible'); } };
  const sai = () => { b.classList.remove('on'); cr.setAttribute('visibility', 'hidden'); };
  svg.addEventListener('pointermove', ver); svg.addEventListener('pointerdown', ver); svg.addEventListener('pointerleave', sai);
});
window.DELPO = {$, $$, esc};
})();
