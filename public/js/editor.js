// Editor visual das páginas. Sem JavaScript, o campo continua sendo um textarea com HTML.
(() => {
'use strict';
const OK = new Set(['P', 'BR', 'B', 'I', 'EM', 'STRONG', 'U', 'SUB', 'SUP', 'UL', 'OL', 'LI', 'H2', 'H3', 'H4', 'H5', 'A', 'TABLE', 'THEAD', 'TBODY', 'TR', 'TD', 'TH', 'BLOCKQUOTE', 'HR']);
const FORA = new Set(['SCRIPT', 'STYLE', 'META', 'LINK', 'TITLE', 'IFRAME', 'OBJECT', 'SVG', 'IMG', 'BUTTON', 'INPUT', 'TEXTAREA', 'SELECT']);
const BLOCO = /^(P|UL|OL|LI|H[1-6]|TABLE|BLOCKQUOTE|HR|DIV|SECTION|ARTICLE)$/;
const esc = s => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const link = h => { h = (h || '').trim(); if (/^(https?:\/\/|mailto:|\/(?!\/))/i.test(h)) return h; if (/^[^\s@]+@[^\s@]+\.\w+$/.test(h)) return 'mailto:' + h; return /^[\w-]+(\.[\w-]+)+/.test(h) ? 'https://' + h : ''; };

// devolve só as tags aceitas, sem atributos (menos href)
function limpa(no) {
  let s = '';
  for (const f of no.childNodes) {
    if (f.nodeType === 3) { s += esc(f.data); continue; }
    if (f.nodeType !== 1 || FORA.has(f.tagName)) continue;
    let t = f.tagName, d = limpa(f);
    if (t === 'H1') t = 'H2';
    if (t === 'H6') t = 'H5';
    // Word e Google Docs marcam negrito e itálico por estilo
    if (t === 'SPAN') { if (/^(bold|[6-9]00)$/.test(f.style.fontWeight)) d = `<b>${d}</b>`; if (f.style.fontStyle === 'italic') d = `<i>${d}</i>`; }
    if (t === 'B' && /^(normal|400)$/.test(f.style.fontWeight)) { s += d; continue; }
    if (/^(DIV|SECTION|ARTICLE)$/.test(t)) { s += [...f.children].some(x => BLOCO.test(x.tagName)) ? d : `<p>${d || '<br>'}</p>`; continue; }
    if (!OK.has(t)) { s += d; continue; }
    if (t === 'BR' || t === 'HR') { s += `<${t.toLowerCase()}>`; continue; }
    if (t === 'A') { const h = link(f.getAttribute('href')); s += h ? `<a href="${esc(h).replace(/"/g, '&quot;')}">${d}</a>` : d; continue; }
    t = t.toLowerCase(); s += `<${t}>${d}</${t}>` + (BLOCO.test(f.tagName) ? '\n' : '');
  }
  return s;
}
const ler = html => limpa(new DOMParser().parseFromString(html, 'text/html').body).replace(/\s*\n\s*/g, '\n').trim();

const BTS = [['bold', '<b>N</b>', 'Negrito (Ctrl+B)'], ['italic', '<i>I</i>', 'Itálico (Ctrl+I)'], ['insertUnorderedList', '• Lista', 'Lista com marcadores'], ['insertOrderedList', '1. Lista', 'Lista numerada'],
  ['link', 'Link', 'Criar ou mudar link'], ['unlink', 'Tirar link', 'Tirar link'], ['removeFormat', 'Limpar', 'Tirar a formatação do trecho marcado'], ['undo', '↶', 'Desfazer (Ctrl+Z)'], ['redo', '↷', 'Refazer'], ['html', 'HTML', 'Ver o código']];

document.querySelectorAll('textarea[data-editor]').forEach(ta => {
  const cx = document.createElement('div'); cx.className = 'editor';
  cx.innerHTML = `<div class="barra-ed" role="toolbar" aria-label="Formatação"><select aria-label="Tipo de parágrafo"><option value="p">Texto normal</option><option value="h2">Título</option><option value="h3">Subtítulo</option><option value="blockquote">Citação</option></select>${BTS.map(([c, r, t]) => `<button type="button" data-c="${c}" title="${t}" aria-label="${t}">${r}</button>`).join('')}</div><div class="area texto-pag" contenteditable="true" role="textbox" aria-multiline="true"></div>`;
  ta.after(cx); ta.hidden = true;
  const area = cx.querySelector('.area'), sel = cx.querySelector('select'), bt = c => cx.querySelector(`[data-c="${c}"]`);
  area.setAttribute('aria-label', ta.dataset.editor); if (ta.lang) area.lang = ta.lang;
  document.querySelector(`label[for="${ta.id}"]`)?.addEventListener('click', () => area.focus());
  area.innerHTML = ler(ta.value) || '<p><br></p>';
  const faz = (c, v) => { area.focus(); document.execCommand('styleWithCSS', false, false); document.execCommand(c, false, v); };
  const guarda = () => { if (!ta.hidden) return; const h = ler(area.innerHTML); ta.value = area.textContent.trim() || area.querySelector('hr,table') ? h : ''; };
  const onde = () => { const s = getSelection(); let n = s.anchorNode; if (!n || !area.contains(n)) return null; return (n.nodeType === 1 ? n : n.parentElement); };
  document.execCommand('defaultParagraphSeparator', false, 'p');

  area.addEventListener('input', guarda);
  area.addEventListener('paste', e => { e.preventDefault(); const d = e.clipboardData, h = d.getData('text/html');
    document.execCommand('insertHTML', false, h ? ler(h) : d.getData('text/plain').trim().split(/\r?\n\s*\r?\n/).map((p, i, a) => a.length > 1 ? `<p>${esc(p).replace(/\r?\n/g, '<br>')}</p>` : esc(p).replace(/\r?\n/g, '<br>')).join('')); guarda(); });
  area.addEventListener('drop', e => e.preventDefault());
  sel.addEventListener('change', () => { faz('formatBlock', `<${sel.value}>`); guarda(); });
  document.addEventListener('selectionchange', () => { const n = onde(); if (!n) return; const b = n.closest('h2,h3,blockquote'); sel.value = b && area.contains(b) ? b.tagName.toLowerCase() : 'p';
    for (const c of ['bold', 'italic', 'insertUnorderedList', 'insertOrderedList']) bt(c).setAttribute('aria-pressed', document.queryCommandState(c)); });
  cx.querySelector('.barra-ed').addEventListener('mousedown', e => { if (e.target.closest('button')) e.preventDefault(); });
  cx.querySelector('.barra-ed').addEventListener('click', e => {
    const c = e.target.closest('button')?.dataset.c; if (!c) return;
    if (c === 'html') {
      if (ta.hidden) { guarda(); ta.hidden = false; area.hidden = true; } else { area.innerHTML = ler(ta.value) || '<p><br></p>'; ta.hidden = true; area.hidden = false; guarda(); }
      e.target.closest('button').setAttribute('aria-pressed', !ta.hidden); cx.querySelectorAll('button:not([data-c=html]),select').forEach(x => x.disabled = !ta.hidden); return;
    }
    if (c === 'link') {
      const a = onde()?.closest('a'), s = getSelection();
      if (!a && (s.isCollapsed || !onde())) return alert('Marque primeiro o trecho que vai virar link.');
      const v = prompt('Endereço do link (ou e-mail):', a ? a.getAttribute('href') : 'https://'); if (v === null) return;
      const h = link(v); if (!h || h === 'https://') return alert('Endereço inválido. Use algo como https://www.usp.br');
      if (a) a.setAttribute('href', h); else faz('createLink', h);
    } else faz(c);
    guarda();
  });
});

// avisa antes de perder o que foi escrito
const f = document.querySelector('form[data-pagina]'); let mudou = false;
if (f) { f.addEventListener('input', () => mudou = true); f.addEventListener('click', e => { if (e.target.closest('.barra-ed')) mudou = true; }); f.addEventListener('submit', () => mudou = false); addEventListener('beforeunload', e => { if (mudou) e.preventDefault(); }); }
})();
