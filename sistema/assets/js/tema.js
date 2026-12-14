/* Seletor de tema (Automatico, Claro, Escuro). Contrato: EXPERIENCE.md#component-patterns e #state-patterns.
 * data-tema-pref = escolha; data-tema = tema efetivo (claro|escuro). Autenticado: grava em api_tema.php (data-tema-api);
 * telas publicas: so localStorage ("finTema"). */
(function () {
  'use strict';
  var KEY = 'finTema';
  var NOMES = { auto: 'Automático', claro: 'Claro', escuro: 'Escuro' };
  var TOAST = { auto: 'Tema automático ativado.', claro: 'Tema claro ativado.', escuro: 'Tema escuro ativado.' };
  var raiz = document.documentElement;
  var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
  var seletores = Array.prototype.slice.call(document.querySelectorAll('.tema-seletor'));
  if (!seletores.length) { return; }
  var pref = raiz.getAttribute('data-tema-pref') || 'auto';
  if (!NOMES[pref]) { pref = 'auto'; }

  function efetivo(p) { return p === 'auto' ? (mq && mq.matches ? 'escuro' : 'claro') : p; }

  var temporizadorTransicao = null;
  // Troca de tema escolhida pelo usuario: anima so fundo e cor por ~150ms (a folha desliga com movimento reduzido)
  function animarTroca() {
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
    raiz.classList.add('tema-transicao');
    clearTimeout(temporizadorTransicao);
    temporizadorTransicao = setTimeout(function () { raiz.classList.remove('tema-transicao'); }, 200);
  }

  function pintar() {
    var anterior = raiz.getAttribute('data-tema');
    raiz.setAttribute('data-tema-pref', pref);
    raiz.setAttribute('data-tema', efetivo(pref));
    seletores.forEach(function (s) {
      var btn = s.querySelector('.tema-btn');
      btn.setAttribute('aria-label', 'Tema: ' + NOMES[pref]);
      btn.setAttribute('title', 'Tema: ' + NOMES[pref]);
      Array.prototype.forEach.call(s.querySelectorAll('[data-tema-op]'), function (o) {
        o.setAttribute('aria-checked', o.getAttribute('data-tema-op') === pref ? 'true' : 'false');
      });
    });
    // graficos e cores de categoria (tema_cores.js) se redesenham ao ouvir este evento; so quando o tema efetivo muda
    if (anterior !== raiz.getAttribute('data-tema')) {
      var ev;
      try { ev = new CustomEvent('fin:tema-alterado', { detail: { tema: raiz.getAttribute('data-tema') } }); }
      catch (e) { ev = document.createEvent('CustomEvent'); ev.initCustomEvent('fin:tema-alterado', false, false, null); }
      document.dispatchEvent(ev);
    }
  }

  function toast(msg, tipo) {
    if (window.ERP && ERP.toast && ERP.toast.show) { ERP.toast.show(msg, tipo); }
  }

  function gravar(s, p) {
    try { localStorage.setItem(KEY, p); } catch (e) {}
    var api = s.getAttribute('data-tema-api');
    if (!api) { return; } // tela publica: nunca chama a API
    var corpo = new URLSearchParams();
    corpo.set('tema', p);
    corpo.set('csrf', window.CSRF || '');
    fetch(api, { method: 'POST', body: corpo, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { if (!r.ok) { throw new Error('http ' + r.status); } return r.json(); })
      .then(function (j) { if (!j || !j.ok) { throw new Error('resposta'); } })
      .catch(function () { toast('Não foi possível salvar o tema na sua conta.', 'warning'); });
  }

  function fechar(s, devolverFoco) {
    var menu = s.querySelector('.tema-menu'), btn = s.querySelector('.tema-btn');
    menu.hidden = true;
    btn.setAttribute('aria-expanded', 'false');
    if (devolverFoco) { btn.focus(); }
  }

  function abrir(s, foco) {
    seletores.forEach(function (o) { if (o !== s) { fechar(o, false); } });
    var menu = s.querySelector('.tema-menu'), btn = s.querySelector('.tema-btn');
    menu.hidden = false;
    btn.setAttribute('aria-expanded', 'true');
    var itens = menu.querySelectorAll('[data-tema-op]');
    var alvo = menu.querySelector('[aria-checked="true"]') || itens[0];
    if (foco !== false && alvo) { alvo.focus(); }
  }

  function escolher(s, p) {
    pref = p;
    animarTroca();
    pintar();
    fechar(s, true);
    gravar(s, p);
    toast(TOAST[p], 'success');
  }

  seletores.forEach(function (s) {
    var btn = s.querySelector('.tema-btn'), menu = s.querySelector('.tema-menu');
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      if (menu.hidden) { abrir(s); } else { fechar(s, false); }
    });
    btn.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); abrir(s); }
    });
    menu.addEventListener('click', function (e) {
      var o = e.target.closest('[data-tema-op]');
      if (o) { e.stopPropagation(); escolher(s, o.getAttribute('data-tema-op')); }
    });
    menu.addEventListener('keydown', function (e) {
      var itens = Array.prototype.slice.call(menu.querySelectorAll('[data-tema-op]'));
      var i = itens.indexOf(document.activeElement);
      if (e.key === 'ArrowDown') { e.preventDefault(); itens[(i + 1) % itens.length].focus(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); itens[(i - 1 + itens.length) % itens.length].focus(); }
      else if (e.key === 'Home') { e.preventDefault(); itens[0].focus(); }
      else if (e.key === 'End') { e.preventDefault(); itens[itens.length - 1].focus(); }
      else if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); fechar(s, true); }
      else if (e.key === 'Tab') { fechar(s, false); }
    });
  });

  document.addEventListener('click', function (e) {
    seletores.forEach(function (s) { if (!s.contains(e.target)) { fechar(s, false); } });
  });
  if (mq) {
    var aoMudarSistema = function () { if (pref === 'auto') { pintar(); } };
    if (mq.addEventListener) { mq.addEventListener('change', aoMudarSistema); } else if (mq.addListener) { mq.addListener(aoMudarSistema); }
  }
  pintar();
})();
