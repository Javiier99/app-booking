(function () {
  var abrir = document.getElementById('panel-menu-abrir');
  var cerrar = document.getElementById('panel-menu-cerrar');
  var menu = document.getElementById('panel-menu');
  var overlay = document.getElementById('panel-overlay');

  if (!abrir || !cerrar || !menu || !overlay) {
    return;
  }

  function abrirMenu() {
    menu.classList.add('panel-lateral--abierto');
    overlay.classList.add('panel-overlay--visible');
    abrir.setAttribute('aria-expanded', 'true');
    cerrar.focus();
  }

  function cerrarMenu() {
    menu.classList.remove('panel-lateral--abierto');
    overlay.classList.remove('panel-overlay--visible');
    abrir.setAttribute('aria-expanded', 'false');
    abrir.focus();
  }

  abrir.addEventListener('click', abrirMenu);
  cerrar.addEventListener('click', cerrarMenu);
  overlay.addEventListener('click', cerrarMenu);

  document.addEventListener('keydown', function (evento) {
    if (evento.key === 'Escape' && menu.classList.contains('panel-lateral--abierto')) {
      cerrarMenu();
    }
  });
}());

(function () {
  var btn = document.getElementById('btn-copiar-frase');
  var fuente = document.getElementById('frase-copiar');
  var estado = document.getElementById('estado-copia-frase');
  if (!btn || !fuente) return;
  function mostrar(msg) { if (estado) { estado.textContent = msg; } }
  function copiarFallback(texto) {
    var ta = document.createElement('textarea');
    ta.value = texto;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.left = '-9999px';
    ta.style.top = '0';
    document.body.appendChild(ta);
    ta.focus();
    ta.select();
    ta.setSelectionRange(0, texto.length);
    var ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
    document.body.removeChild(ta);
    return ok;
  }
  btn.addEventListener('click', async function () {
    var texto = fuente.value;
    var ok = false;
    if (navigator.clipboard && window.isSecureContext) {
      try {
        await navigator.clipboard.writeText(texto);
        ok = true;
      } catch (e) {
        ok = copiarFallback(texto);
      }
    } else {
      ok = copiarFallback(texto);
    }
    mostrar(ok ? 'Frase copiada.' : 'No se pudo copiar. Cópiala manualmente.');
  });
}());

(function () {
  var boton = document.getElementById('toggle-frase');
  var campo = document.getElementById('frase_recuperacion');
  if (!boton || !campo) return;
  boton.addEventListener('click', function () {
    var oculto = campo.classList.contains('campo-texto--oculto');
    if (oculto) {
      campo.classList.remove('campo-texto--oculto');
      boton.setAttribute('aria-pressed', 'true');
      boton.setAttribute('aria-label', 'Ocultar frase de recuperación');
      boton.textContent = 'Ocultar';
    } else {
      campo.classList.add('campo-texto--oculto');
      boton.setAttribute('aria-pressed', 'false');
      boton.setAttribute('aria-label', 'Mostrar frase de recuperación');
      boton.textContent = 'Mostrar';
    }
  });
}());

(function () {
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || !form.getAttribute) return;
    var msg = form.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) {
      e.preventDefault();
    }
  });
}());

(function () {
  function actualizarContador(textarea) {
    var id = textarea.getAttribute('data-contador');
    if (!id) return;
    var contador = document.getElementById(id);
    if (!contador) return;
    var max = parseInt(textarea.getAttribute('maxlength') || '300', 10);
    contador.textContent = String(textarea.value.length) + '/' + String(max);
  }

  document.querySelectorAll('textarea[data-contador]').forEach(function (textarea) {
    actualizarContador(textarea);
    textarea.addEventListener('input', function () { actualizarContador(textarea); });
  });

  function abrirPopup(popup) {
    if (!popup) return;
    popup.hidden = false;
    popup.classList.add('popup--abierto');
    popup.setAttribute('aria-hidden', 'false');
    var foco = popup.querySelector('input:not([type="hidden"]):not([disabled]), textarea, button');
    if (foco) foco.focus();
  }

  function cerrarPopup(popup) {
    if (!popup) return;
    popup.hidden = true;
    popup.classList.remove('popup--abierto');
    popup.setAttribute('aria-hidden', 'true');
  }

  document.querySelectorAll('[data-popup-abrir]').forEach(function (boton) {
    boton.addEventListener('click', function () {
      var id = boton.getAttribute('data-popup-abrir');
      var popup = id ? document.getElementById(id) : null;
      abrirPopup(popup);
    });
  });

  document.querySelectorAll('[data-popup-cerrar]').forEach(function (boton) {
    boton.addEventListener('click', function () {
      var popup = boton.closest('.popup');
      cerrarPopup(popup);
    });
  });

  document.addEventListener('keydown', function (evento) {
    if (evento.key === 'Escape') {
      document.querySelectorAll('.popup.popup--abierto').forEach(function (popup) { cerrarPopup(popup); });
    }
  });

  // Mover popups al body para evitar que ancestros afecten a position:fixed.
  document.querySelectorAll('.popup').forEach(function (popup) {
    if (popup.parentElement !== document.body) {
      document.body.appendChild(popup);
    }
  });

  document.querySelectorAll('.popup.popup--abierto').forEach(function (popup) {
    popup.hidden = false;
    popup.setAttribute('aria-hidden', 'false');
  });
}());

