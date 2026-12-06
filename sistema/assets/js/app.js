// Interatividade do layout (sidebar, menu do usuario, modais) sem dependencias externas.
document.addEventListener('DOMContentLoaded', function () {
  var toggleBtn = document.getElementById('btn-toggle-sidebar');
  var mobile = window.matchMedia('(max-width: 768px)');
  var KEY = 'finSidebarCollapsed';

  function aplicarEstadoSalvo() {
    var colapsado = false;
    try { colapsado = localStorage.getItem(KEY) === '1'; } catch (e) {}
    document.body.classList.toggle('sidebar-collapsed', colapsado && !mobile.matches);
    document.documentElement.classList.remove('sidebar-collapsed-initial');
  }
  aplicarEstadoSalvo();

  if (toggleBtn) {
    toggleBtn.addEventListener('click', function () {
      if (mobile.matches) {
        document.body.classList.toggle('sidebar-open');
        return;
      }
      var c = document.body.classList.toggle('sidebar-collapsed');
      try { localStorage.setItem(KEY, c ? '1' : '0'); } catch (e) {}
    });
  }
  document.addEventListener('click', function (e) {
    if (mobile.matches && document.body.classList.contains('sidebar-open') && !e.target.closest('.main-sidebar') && !e.target.closest('#btn-toggle-sidebar')) {
      document.body.classList.remove('sidebar-open');
    }
  });

  var ub = document.getElementById('btn-user-dropdown');
  var um = document.getElementById('user-dropdown-menu');
  if (ub && um) {
    ub.addEventListener('click', function (e) { e.preventDefault(); um.classList.toggle('show'); });
    document.addEventListener('click', function (e) {
      if (!ub.contains(e.target) && !um.contains(e.target)) { um.classList.remove('show'); }
    });
  }

  // Modais: [data-modal="id"] abre; [data-fechar] ou clique no fundo fecha.
  document.addEventListener('click', function (e) {
    var abrir = e.target.closest('[data-modal]');
    if (abrir) {
      e.preventDefault();
      var m = document.getElementById(abrir.getAttribute('data-modal'));
      if (m) {
        if (abrir.dataset.preencher) { try { preencherModal(m, JSON.parse(abrir.dataset.preencher)); } catch (err) {} }
        else if (abrir.hasAttribute('data-novo')) { limparModal(m); }
        m.classList.add('show');
        var primeiro = m.querySelector('input:not([type=hidden]), select');
        if (primeiro) { setTimeout(function () { primeiro.focus(); }, 50); }
      }
      return;
    }
    if (e.target.closest('[data-fechar]') || (e.target.classList && e.target.classList.contains('modal'))) {
      var alvo = e.target.closest('.modal');
      if (alvo) { alvo.classList.remove('show'); }
    }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      // Se um dialogo ERP.confirm/ERP.alert estiver aberto acima, nao fecha o .fin-modal de fundo
      if (document.querySelector('.modal.erp-modal.in, .modal.erp-modal.show')) { return; }
      var abertosEsc = document.querySelectorAll('.modal.show');
      if (abertosEsc.length) { abertosEsc[abertosEsc.length - 1].classList.remove('show'); }
    }
    // Tab fica preso no modal aberto mais recente (inclui dialogos ERP .in ou .show)
    if (e.key === 'Tab') {
      var abertos = document.querySelectorAll('.modal.erp-modal.in, .modal.erp-modal.show');
      if (!abertos.length) { abertos = document.querySelectorAll('.modal.show'); }
      var m = abertos[abertos.length - 1];
      if (!m) { return; }
      var foco = Array.prototype.filter.call(
        m.querySelectorAll('a[href], button:not([disabled]), input:not([type=hidden]):not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'),
        function (el) { return el.offsetParent !== null; }
      );
      if (!foco.length) { return; }
      var primeiro = foco[0], ultimo = foco[foco.length - 1];
      if (!m.contains(document.activeElement)) { e.preventDefault(); primeiro.focus(); }
      else if (e.shiftKey && document.activeElement === primeiro) { e.preventDefault(); ultimo.focus(); }
      else if (!e.shiftKey && document.activeElement === ultimo) { e.preventDefault(); primeiro.focus(); }
    }
  });

  // Acessibilidade: modais como dialogos (nome, aria-modal, foco devolvido ao fechar) e acoes so com icone com nome
  document.querySelectorAll('.modal').forEach(function (m) {
    m.setAttribute('role', 'dialog');
    m.setAttribute('aria-modal', 'true');
    m.setAttribute('aria-hidden', m.classList.contains('show') ? 'false' : 'true');
    var t = m.querySelector('.modal-title');
    if (t) { if (!t.id) { t.id = (m.id || 'modal') + '-titulo'; } m.setAttribute('aria-labelledby', t.id); }
    var anterior = null;
    new MutationObserver(function () {
      var aberto = m.classList.contains('show');
      m.setAttribute('aria-hidden', aberto ? 'false' : 'true');
      if (aberto) { anterior = document.activeElement; }
      else if (anterior && document.contains(anterior)) { try { anterior.focus(); } catch (err) {} anterior = null; }
    }).observe(m, { attributes: true, attributeFilter: ['class'] });
  });
  document.querySelectorAll('.cli-btn-acao[title], .erp-btn-acao[title], .btn-icone[title], a[title][data-modal]').forEach(function (el) {
    if (!el.getAttribute('aria-label') && !el.textContent.trim()) { el.setAttribute('aria-label', el.getAttribute('title')); }
  });
  document.querySelectorAll('.modal .close').forEach(function (b) { if (!b.getAttribute('aria-label')) { b.setAttribute('aria-label', 'Fechar'); } });
  document.querySelectorAll('a[href="#"]').forEach(function (a) { if (!a.getAttribute('role')) { a.setAttribute('role', 'button'); } });
  document.querySelectorAll('canvas').forEach(function (c) {
    if (!c.getAttribute('role')) { c.setAttribute('role', 'img'); }
    if (!c.getAttribute('aria-label')) {
      var h = c.closest('.painel') && c.closest('.painel').querySelector('h4');
      c.setAttribute('aria-label', h ? 'Gráfico: ' + h.textContent.trim().replace(/\s+/g, ' ') : 'Gráfico');
    }
  });

  // Confirmacao em acoes destrutivas (dialogo padrao do ERP): <form data-confirmar="texto">
  // + protecao global anti-duplo clique em formularios POST
  function travarFormularioPost(f, submitter) {
    f.dataset.enviando = '1';
    var btn = submitter || f.querySelector('button[type="submit"], button:not([type]), input[type="submit"]');
    if (btn) {
      f._btnTravado = btn;
      // Adia disabled/ERP.btnLoading para apos o navegador serializar name=value do submitter no POST
      setTimeout(function () {
        if (f.dataset.enviando !== '1') { return; }
        var soIcone = btn.classList.contains('cli-btn-acao') || btn.classList.contains('btn-icone') || btn.textContent.trim() === '';
        if (!soIcone && btn.tagName === 'BUTTON' && window.ERP && ERP.btnLoading) {
          ERP.btnLoading(btn, true, 'Enviando...');
        } else {
          btn.disabled = true;
        }
      }, 0);
    }
  }
  window.addEventListener('pageshow', function () {
    document.querySelectorAll('[data-confirmar-click][data-confirmado="1"]').forEach(function (b) {
      delete b.dataset.confirmado;
    });
    document.querySelectorAll('form[data-enviando="1"]').forEach(function (f) {
      delete f.dataset.enviando;
      delete f.dataset.confirmado;
      if (f._btnTravado) {
        if (f._btnTravado.tagName === 'BUTTON' && window.ERP && ERP.btnLoading && f._btnTravado.dataset.erpOriginalHtml) {
          ERP.btnLoading(f._btnTravado, false);
        } else {
          f._btnTravado.disabled = false;
        }
        f._btnTravado = null;
      }
    });
  });
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f || f.tagName !== 'FORM' || e.defaultPrevented) { return; }
    var metodo = String(f.getAttribute('method') || 'get').toLowerCase();
    var msg = f.getAttribute && f.getAttribute('data-confirmar');
    if (msg && f.dataset.confirmado !== '1') {
      e.preventDefault();
      var submitter = e.submitter || null;
      var enviar = function () {
        if (f.dataset.enviando === '1') { return; }
        f.dataset.confirmado = '1';
        if (submitter && typeof f.requestSubmit === 'function') {
          f.requestSubmit(submitter);
          return;
        }
        if (submitter && submitter.name) {
          var h = document.createElement('input');
          h.type = 'hidden'; h.name = submitter.name; h.value = submitter.value || '';
          f.appendChild(h);
        }
        if (metodo === 'post') { travarFormularioPost(f, submitter); }
        f.submit();
      };
      if (window.ERP && ERP.confirm) { ERP.confirm(msg, enviar, 'Confirmar ação'); } else if (window.confirm(msg)) { enviar(); }
      return;
    }
    if (metodo !== 'post') { return; }
    if (f.dataset.enviando === '1') { e.preventDefault(); return; }
    travarFormularioPost(f, e.submitter);
  });
});

function preencherModal(modal, dados) {
  limparModal(modal);
  if (!dados || typeof dados !== 'object') { return; }
  Object.keys(dados).forEach(function (k) {
    var el = modal.querySelector('[name="' + k + '"]');
    if (!el || el.type === 'file') { return; }
    if (el.type === 'checkbox') { el.checked = !!Number(dados[k]); }
    else {
      if (el.tagName === 'SELECT' && dados[k] !== null && dados[k] !== '' && !Array.prototype.some.call(el.options, function (o) { return o.value === String(dados[k]); })) {
        el.add(new Option(dados[k], dados[k]));
      }
      el.value = dados[k] === null ? '' : dados[k];
    }
  });
  var pgt = modal.querySelector('#pg-total');
  if (pgt && dados.total_txt) { pgt.textContent = dados.total_txt; }
  modal.querySelectorAll('select').forEach(function (s) { s.dispatchEvent(new Event('change')); });
}

function limparModal(modal) {
  var f = modal.querySelector('form');
  if (!f) { return; }
  f.reset();
  f.querySelectorAll('input[type=hidden]:not([name=csrf]):not([name=acao]):not([name=volta])').forEach(function (h) { h.value = ''; });
  f.querySelectorAll('select').forEach(function (s) { s.dispatchEvent(new Event('change')); });
}

function brl(v) {
  var n = Number(v);
  if (!isFinite(n)) { n = 0; }
  return n.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

function escapeHtml(s) {
  return String(s).replace(/[&<>"']/g, function (c) {
    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
  });
}

// Wrapper centralizado de fetch para APIs JSON: trata sessao expirada (401 / redirect HTML) e CSRF expirado (419)
window.finFetchJson = function (url, opts) {
  var cfg = Object.assign({ credentials: 'same-origin' }, opts || {});
  var retornarStatus = !!cfg.retornarStatus;
  delete cfg.retornarStatus;
  return fetch(url, cfg).then(function (r) {
    if (r.status === 401) {
      if (!window._finRedirecionandoSessao) {
        window._finRedirecionandoSessao = true;
        if (window.ERP && ERP.toast) { ERP.toast.show('Sua sessão expirou. Redirecionando para o login…', 'warning'); }
        setTimeout(function () { window.location.href = 'login.php'; }, 800);
      }
      throw new Error('Sessão expirada.');
    }
    if (r.status === 419) {
      if (!window._finRedirecionandoSessao) {
        window._finRedirecionandoSessao = true;
        if (window.ERP && ERP.toast) { ERP.toast.show('Sessão de segurança expirada. Recarregando a página…', 'warning'); }
        setTimeout(function () { window.location.reload(); }, 1000);
      }
      throw new Error('Token de segurança expirado.');
    }
    var ct = String((r.headers && r.headers.get('content-type')) || '').toLowerCase();
    if (ct.indexOf('application/json') === -1) {
      if (r.redirected && r.url && r.url.indexOf('login.php') !== -1) {
        if (!window._finRedirecionandoSessao) {
          window._finRedirecionandoSessao = true;
          window.location.href = 'login.php';
        }
        throw new Error('Sessão expirada.');
      }
      throw new Error('Resposta inválida do servidor (HTTP ' + r.status + ').');
    }
    return r.json().then(function (j) {
      if (retornarStatus) { return { ok: r.ok, status: r.status, data: j }; }
      if (!r.ok) { throw new Error((j && j.erro) ? j.erro : ('HTTP ' + r.status)); }
      return j;
    });
  });
};

// PWA: service worker restrito a esta origem e pasta /sistema/ (nao interfere em outros servicos do mesmo servidor)
if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1')) {
  window.addEventListener('load', function () {
    var baseSw = location.origin + '/sistema/';
    navigator.serviceWorker.register(baseSw + 'sw.php', { scope: baseSw, updateViaCache: 'none' }).catch(function () {});
  });
}

// Sino de notificacoes (avisos do dia) + notificacao do navegador quando permitida
(function () {
  var sino = document.getElementById('btn-notif-sino');
  var menu = document.getElementById('notif-menu'), lista = document.getElementById('notif-lista'), badge = document.getElementById('notif-badge');
  if (!sino || !menu || !lista || !badge) { return; }
  var vistas = [];
  try { vistas = JSON.parse(localStorage.getItem('finNotifVistas') || '[]'); } catch (e) {}
  function urlNotificacaoSegura(url) {
    if (!url || url === '#') { return '#'; }
    try {
      var origem = location.origin;
      var u = new URL(String(url), origem + '/sistema/');
      if ((u.protocol === 'https:' || u.protocol === 'http:') && u.origin === origem && u.pathname.indexOf('/sistema/') === 0 && !u.username && !u.password) {
        return u.href;
      }
    } catch (_) {}
    return '#';
  }
  function marcar(id, depois) {
    var fd = new FormData(); fd.append('id', id); fd.append('csrf', window.CSRF);
    window.finFetchJson('api_notificacoes.php', { method: 'POST', body: fd }).then(function (d) {
      var qtd = Number(d.nao_lidas || 0);
      badge.textContent = qtd; badge.classList.toggle('hidden', !qtd);
      if (depois) { depois(); }
    }).catch(function () { if (depois) { depois(); } });
  }
  function avisarNavegador(itens) {
    if (!('Notification' in window) || Notification.permission !== 'granted') { return; }
    var origem = location.origin;
    itens.filter(function (n) { return !n.lida_em && vistas.indexOf(n.chave) < 0; }).slice(0, 3).forEach(function (n) {
      vistas.push(n.chave);
      var destinoHref = urlNotificacaoSegura(n.url || 'index.php');
      if (destinoHref === '#') { destinoHref = origem + '/sistema/index.php'; }
      var titulo = 'Sistema Financeiro · ' + String(n.titulo || 'Novo aviso').replace(/^Financeiro\s*[·:-]\s*/i, '');
      var opts = {body: n.mensagem, icon: origem + '/sistema/assets/icons/icon-192.png', badge: origem + '/sistema/assets/icons/notification-badge.png', tag: 'fin:' + n.chave, data: {url: destinoHref, app: origem}};
      if (navigator.serviceWorker && navigator.serviceWorker.ready) { navigator.serviceWorker.getRegistration(origem + '/sistema/').then(function (reg) { if (reg && reg.scope === origem + '/sistema/') return reg.showNotification(titulo, opts); }).catch(function () {}); }
      else { var aviso = new Notification(titulo, opts); aviso.onclick = function () { window.focus(); window.location.href = destinoHref; }; }
    });
    try { localStorage.setItem('finNotifVistas', JSON.stringify(vistas.slice(-100))); } catch (e) {}
  }
  function carregar() {
    window.finFetchJson('api_notificacoes.php').then(function (d) {
      var qtd = Number(d.nao_lidas || 0);
      var itens = Array.isArray(d.itens) ? d.itens : [];
      badge.textContent = qtd; badge.classList.toggle('hidden', !qtd);
      lista.innerHTML = itens.length ? itens.map(function (n) {
        var hrefSeguro = urlNotificacaoSegura(n.url || '#');
        return '<a class="notif-item' + (n.lida_em ? '' : ' nova') + '" href="' + escapeHtml(hrefSeguro) + '" data-id="' + Number(n.id || 0) + '"><strong>' + escapeHtml(n.titulo || '') + '</strong><span>' + escapeHtml(n.mensagem || '') + '</span><small>' + escapeHtml(String(n.criada_em || '').slice(0, 16).replace('T', ' ')) + '</small></a>';
      }).join('') : '<div class="notif-vazio">Nenhum aviso por enquanto.</div>';
      avisarNavegador(itens);
    }).catch(function () { lista.innerHTML = '<div class="notif-vazio">Não foi possível carregar.</div>'; });
  }
  sino.addEventListener('click', function (e) { e.preventDefault(); menu.classList.toggle('show'); });
  document.addEventListener('click', function (e) { if (!e.target.closest('#notif-menu') && !e.target.closest('#btn-notif-sino')) { menu.classList.remove('show'); } });
  lista.addEventListener('click', function (e) {
    var a = e.target.closest('.notif-item'); if (!a) { return; }
    e.preventDefault(); var href = urlNotificacaoSegura(a.getAttribute('href'));
    marcar(a.dataset.id, function () { if (href !== '#') { window.location.href = href; } });
  });
  var btnLerTodas = document.getElementById('notif-ler-todas');
  if (btnLerTodas) { btnLerTodas.addEventListener('click', function (e) { e.preventDefault(); marcar(0, carregar); }); }
  carregar();

  // Web Push: assina este aparelho (aviso com o aplicativo fechado). O servidor so aceita enderecos dos servicos de push dos navegadores.
  function b64(v) {
    var p = '='.repeat((4 - v.length % 4) % 4), r = atob((v + p).replace(/-/g, '+').replace(/_/g, '/')), o = new Uint8Array(r.length);
    for (var i = 0; i < r.length; i++) { o[i] = r.charCodeAt(i); }
    return o;
  }
  function apiPush(corpo) {
    return window.finFetchJson('api_push.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF }, body: JSON.stringify(corpo) });
  }
  function pushSuportado() { return 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window; }
  function registroSw() { // sem service worker (ex.: HTTP) o "ready" nunca resolve: desiste em 3 s
    if (!pushSuportado()) { return Promise.resolve(null); }
    var escopoSw = location.origin + '/sistema/';
    return Promise.race([navigator.serviceWorker.getRegistration(escopoSw).then(function (reg) { return reg && reg.scope === escopoSw ? reg : null; }), new Promise(function (ok) { setTimeout(function () { ok(null); }, 3000); })]);
  }
  function assinarPush() {
    if (!pushSuportado() || Notification.permission !== 'granted') { return Promise.resolve(false); }
    return window.finFetchJson('api_push.php').then(function (cfg) {
      if (!cfg.disponivel || !cfg.chave) { return false; }
      return registroSw().then(function (reg) {
        if (!reg) { return false; }
        return reg.pushManager.getSubscription().then(function (s) {
          return s || reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64(cfg.chave) });
        }).then(function (s) { return apiPush({ acao: 'assinar', assinatura: s.toJSON() }); }).then(function (d) { return !!d.ok; });
      });
    }).catch(function () { return false; });
  }
  // renova a assinatura deste aparelho no maximo 1x por dia (o navegador pode trocar o endereco sem avisar)
  try {
    if (pushSuportado() && Notification.permission === 'granted' && Date.now() - Number(localStorage.getItem('finPushSync') || 0) > 86400000) {
      assinarPush().then(function (ok) { if (ok) { try { localStorage.setItem('finPushSync', String(Date.now())); } catch (e) {} } });
    }
  } catch (e) {}

  // botoes da tela Meu perfil: ativar, enviar teste e desativar neste aparelho
  var btn = document.getElementById('btn-notif'), est = document.getElementById('notif-estado');
  var btnOff = document.getElementById('btn-notif-off'), btnTeste = document.getElementById('btn-notif-teste');
  if (btn) {
    var atualizar = function () {
      if (!('Notification' in window)) { est.textContent = 'Este navegador não suporta notificações.'; btn.disabled = true; return; }
      var perm = Notification.permission;
      registroSw().then(function (reg) { return reg ? reg.pushManager.getSubscription() : null; }).catch(function () { return null; }).then(function (s) {
        var ativo = perm === 'granted' && !!s;
        est.textContent = ativo ? 'Notificações ativadas neste aparelho, inclusive com o aplicativo fechado.'
          : perm === 'granted' ? 'Permitidas no navegador, mas este aparelho ainda não recebe avisos com o aplicativo fechado.'
          : perm === 'denied' ? 'Bloqueadas no navegador: libere nas configurações do site.' : 'Ainda não ativadas neste aparelho.';
        btn.classList.toggle('hidden', ativo || perm === 'denied');
        btnOff.classList.toggle('hidden', !ativo);
        btnTeste.classList.toggle('hidden', !ativo);
      });
    };
    btn.addEventListener('click', function () {
      btn.disabled = true;
      (Notification.permission === 'default' ? Notification.requestPermission() : Promise.resolve(Notification.permission))
        .then(function (p) { return p === 'granted' ? assinarPush() : false; })
        .catch(function () { return false; })
        .then(function () { btn.disabled = false; atualizar(); carregar(); });
    });
    btnOff.addEventListener('click', function () {
      registroSw().then(function (reg) { return reg ? reg.pushManager.getSubscription() : null; }).then(function (s) {
        if (!s) { return; }
        return apiPush({ acao: 'cancelar', endpoint: s.endpoint }).then(function () { return s.unsubscribe(); });
      }).catch(function () {}).then(atualizar);
    });
    btnTeste.addEventListener('click', function () {
      btnTeste.disabled = true;
      apiPush({ acao: 'teste' }).then(function (d) {
        est.textContent = d.erro ? d.erro : (d.ok ? 'Teste enviado: a notificação deve chegar em instantes.' : 'O servidor não conseguiu entregar o teste a este aparelho.');
      }).catch(function (e) { est.textContent = (e && e.message) ? e.message : 'Não foi possível enviar o teste.'; })
        .then(function () { setTimeout(function () { btnTeste.disabled = false; }, 15000); });
    });
    atualizar();
  }
})();
