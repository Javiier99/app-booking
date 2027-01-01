(function () {
  'use strict';

  var MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
  var DIAS = ['L', 'M', 'X', 'J', 'V', 'S', 'D'];

  function pad(n) { return n < 10 ? '0' + n : '' + n; }

  function hoyISO() {
    var d = new Date();
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
  }

  function parseISO(iso) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(iso)) return null;
    var p = iso.split('-');
    var y = +p[0], m = +p[1], d = +p[2];
    var dt = new Date(y, m - 1, d);
    if (dt.getFullYear() !== y || dt.getMonth() !== m - 1 || dt.getDate() !== d) return null;
    return { y: y, m: m, d: d };
  }

  function parseDMY(texto) {
    var t = texto.trim();
    var m = t.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
    if (!m) return null;
    var d = +m[1], mo = +m[2], y = +m[3];
    var dt = new Date(y, mo - 1, d);
    if (dt.getFullYear() !== y || dt.getMonth() !== mo - 1 || dt.getDate() !== d) return null;
    return { y: y, m: mo, d: d };
  }

  function aDMY(obj) { return pad(obj.d) + '/' + pad(obj.m) + '/' + obj.y; }
  function aISO(obj) { return obj.y + '-' + pad(obj.m) + '-' + pad(obj.d); }
  function cmpISO(a, b) { if (a === b) return 0; return a < b ? -1 : 1; }
  function diasEnMes(y, m) { return new Date(y, m, 0).getDate(); }
  function primerDiaSemana(y, m) { var js = new Date(y, m - 1, 1).getDay(); return (js + 6) % 7; }

  function resolverMin(input) {
    var min = input.getAttribute('data-min-date') || '';
    if (min === 'today') return hoyISO();
    var refSel = input.getAttribute('data-min-ref');
    if (refSel) {
      var ref = document.querySelector(refSel);
      if (ref) {
        var v = parseDMY(ref.value || '');
        if (v) return aISO(v);
        var refMin = ref.getAttribute('data-min-date');
        if (refMin === 'today') return hoyISO();
      }
    }
    return '';
  }

  function resolverMesApertura(input, minISO) {
    var actual = parseDMY(input.value || '');
    if (actual) return { y: actual.y, m: actual.m };
    var refSel = input.getAttribute('data-min-ref');
    if (refSel) {
      var ref = document.querySelector(refSel);
      if (ref) {
        var rv = parseDMY(ref.value || '');
        if (rv) return { y: rv.y, m: rv.m };
      }
    }
    if (minISO) {
      var p = parseISO(minISO);
      if (p) return { y: p.y, m: p.m };
    }
    var h = new Date();
    return { y: h.getFullYear(), m: h.getMonth() + 1 };
  }

  function cerrarTodos() {
    document.querySelectorAll('.calendario-panel.calendario-panel--abierto').forEach(function (c) { c.classList.remove('calendario-panel--abierto'); c.hidden = true; });
    document.querySelectorAll('[data-calendario].calendario-input--abierto').forEach(function (i) { i.classList.remove('calendario-input--abierto'); i.setAttribute('aria-expanded', 'false'); });
  }

  function construir(input) {
    if (input._calendario) return input._calendario;
    var wrap = input.closest('.calendario-wrap');
    if (!wrap) {
      wrap = document.createElement('div');
      wrap.className = 'calendario-wrap';
      input.parentNode.insertBefore(wrap, input);
      wrap.appendChild(input);
    }

    var cal = document.createElement('div');
    cal.className = 'calendario-panel';
    cal.setAttribute('role', 'dialog');
    cal.setAttribute('aria-label', 'Calendario');
    cal.hidden = true;

    cal.innerHTML =
      '<div class="calendario-panel__cabecera">' +
        '<button type="button" class="calendario-panel__nav" data-cal-prev aria-label="Mes anterior">&#8249;</button>' +
        '<span class="calendario-panel__mes"></span>' +
        '<button type="button" class="calendario-panel__nav" data-cal-next aria-label="Mes siguiente">&#8250;</button>' +
      '</div>' +
      '<div class="calendario-panel__semana"></div>' +
      '<div class="calendario-panel__dias"></div>';

    var semana = cal.querySelector('.calendario-panel__semana');
    DIAS.forEach(function (d) {
      var s = document.createElement('span');
      s.className = 'calendario-panel__sem';
      s.textContent = d;
      semana.appendChild(s);
    });

    wrap.appendChild(cal);
    var state = { y: 0, m: 0, input: input, cal: cal };

    function render() {
      var minISO = resolverMin(input);
      var hoy = hoyISO();
      cal.querySelector('.calendario-panel__mes').textContent = MESES[state.m - 1] + ' ' + state.y;
      var dias = cal.querySelector('.calendario-panel__dias');
      dias.innerHTML = '';
      var total = diasEnMes(state.y, state.m);
      var offset = primerDiaSemana(state.y, state.m);
      for (var i = 0; i < offset; i++) {
        var vacio = document.createElement('span');
        vacio.className = 'calendario-panel__dia calendario-panel__dia--vacio';
        dias.appendChild(vacio);
      }
      var seleccionado = parseDMY(input.value || '');
      var seleccionadoISO = seleccionado ? aISO(seleccionado) : '';
      for (var dia = 1; dia <= total; dia++) {
        var iso = state.y + '-' + pad(state.m) + '-' + pad(dia);
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'calendario-panel__dia';
        btn.textContent = String(dia);
        btn.setAttribute('data-fecha', iso);
        var deshabilitado = (minISO && cmpISO(iso, minISO) < 0);
        if (deshabilitado) {
          btn.classList.add('calendario-panel__dia--deshabilitado');
          btn.disabled = true;
          btn.tabIndex = -1;
        }
        if (iso === hoy) btn.classList.add('calendario-panel__dia--hoy');
        if (seleccionadoISO && iso === seleccionadoISO) btn.classList.add('calendario-panel__dia--seleccionado');
        var refSel = input.getAttribute('data-min-ref');
        if (refSel) {
          var ref = document.querySelector(refSel);
          if (ref) {
            var rv = parseDMY(ref.value || '');
            if (rv && iso === aISO(rv)) btn.classList.add('calendario-panel__dia--inicio-rango');
          }
        }
        dias.appendChild(btn);
      }
    }

    function abrir() {
      cerrarTodos();
      var minISO = resolverMin(input);
      var ap = resolverMesApertura(input, minISO);
      state.y = ap.y;
      state.m = ap.m;
      render();
      cal.hidden = false;
      cal.classList.add('calendario-panel--abierto');
      input.classList.add('calendario-input--abierto');
      input.setAttribute('aria-expanded', 'true');
    }

    function cerrar() {
      cal.hidden = true;
      cal.classList.remove('calendario-panel--abierto');
      input.classList.remove('calendario-input--abierto');
      input.setAttribute('aria-expanded', 'false');
    }

    cal.addEventListener('click', function (e) {
      var prev = e.target.closest('[data-cal-prev]');
      var next = e.target.closest('[data-cal-next]');
      if (prev) {
        e.preventDefault();
        state.m--; if (state.m < 1) { state.m = 12; state.y--; }
        render();
        return;
      }
      if (next) {
        e.preventDefault();
        state.m++; if (state.m > 12) { state.m = 1; state.y++; }
        render();
        return;
      }
      var diaBtn = e.target.closest('.calendario-panel__dia[data-fecha]');
      if (diaBtn && !diaBtn.disabled) {
        e.preventDefault();
        var p = parseISO(diaBtn.getAttribute('data-fecha'));
        if (p) {
          input.value = aDMY(p);
          input.dispatchEvent(new Event('input', { bubbles: true }));
          input.dispatchEvent(new Event('change', { bubbles: true }));
          cerrar();
          input.focus();
        }
      }
    });

    input.addEventListener('click', function (e) {
      e.preventDefault();
      if (cal.classList.contains('calendario-panel--abierto')) { cerrar(); } else { abrir(); }
    });

    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        if (cal.classList.contains('calendario-panel--abierto')) { cerrar(); } else { abrir(); }
      } else if (e.key === 'ArrowDown') {
        if (!cal.classList.contains('calendario-panel--abierto')) { e.preventDefault(); abrir(); }
      }
    });

    state.abrir = abrir;
    state.cerrar = cerrar;
    state.render = render;
    input._calendario = state;
    return state;
  }

  document.addEventListener('click', function (e) {
    var abierto = document.querySelector('.calendario-panel.calendario-panel--abierto');
    if (!abierto) return;
    var wrap = abierto.closest('.calendario-wrap');
    if (wrap && wrap.contains(e.target)) return;
    cerrarTodos();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      var abierto = document.querySelector('.calendario-panel.calendario-panel--abierto');
      if (abierto) {
        var wrap = abierto.closest('.calendario-wrap');
        var input = wrap ? wrap.querySelector('[data-calendario]') : null;
        cerrarTodos();
        if (input) input.focus();
      }
    }
  });

  function init() {
    document.querySelectorAll('[data-calendario]').forEach(function (input) {
      input.setAttribute('autocomplete', 'off');
      input.setAttribute('inputmode', 'numeric');
      input.setAttribute('maxlength', '10');
      input.setAttribute('placeholder', 'dd/mm/aaaa');
      input.setAttribute('aria-haspopup', 'dialog');
      input.setAttribute('aria-expanded', 'false');
      construir(input);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
