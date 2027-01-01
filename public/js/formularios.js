(function () {
  function limpiarError(campo) {
    var cont = campo.closest('.campo') || campo.parentElement;
    if (!cont) return;
    var prev = cont.querySelector('.campo__error[data-js-error="1"]');
    if (prev) prev.remove();
    campo.classList.remove('campo-texto--error');
    campo.removeAttribute('aria-invalid');
  }

  function mostrarError(campo, mensaje) {
    var cont = campo.closest('.campo') || campo.parentElement;
    if (!cont) return;
    limpiarError(campo);
    var p = document.createElement('p');
    p.className = 'campo__error';
    p.setAttribute('role', 'alert');
    p.setAttribute('data-js-error', '1');
    p.textContent = mensaje;
    campo.classList.add('campo-texto--error');
    campo.setAttribute('aria-invalid', 'true');
    cont.appendChild(p);
  }

  function valor(campo) {
    return (campo.value || '').trim();
  }

  function normalizarPrecio(v) {
    return v.replace(/\s+/g, '').replace('€', '').replace(',', '.');
  }

  function esEmail(v) {
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return false;
    var pos = v.indexOf('@');
    if (pos === -1) return false;
    return v.slice(pos + 1).indexOf('.') !== -1;
  }

  function esTelefonoEs(v) {
    var n = v.replace(/[\s\-\.()]/g, '').toUpperCase();
    if (n.indexOf('+34') === 0) n = n.slice(3);
    else if (n.indexOf('0034') === 0) n = n.slice(4);
    return /^[6789]\d{8}$/.test(n);
  }

  function validarCampo(campo) {
    limpiarError(campo);
    if (campo.disabled || campo.type === 'hidden' || campo.type === 'submit' || campo.type === 'button') return true;
    var v = valor(campo);
    var nombre = (campo.getAttribute('data-label') || 'Este campo').trim();

    if (campo.hasAttribute('required') && v === '') {
      mostrarError(campo, nombre + ' es obligatorio.');
      return false;
    }
    if (v === '') return true;

    var max = campo.getAttribute('maxlength');
    if (max && v.length > parseInt(max, 10)) {
      mostrarError(campo, nombre + ' es demasiado largo.');
      return false;
    }

    var tipo = campo.getAttribute('data-validacion') || '';
    if (tipo === 'email') {
      if (!esEmail(v)) { mostrarError(campo, 'Introduce un email válido (debe tener @ y un punto después de la @).'); return false; }
    }
    if (tipo === 'telefono') {
      if (!esTelefonoEs(v)) { mostrarError(campo, 'Introduce un teléfono español válido de 9 dígitos (+34 opcional).'); return false; }
    }
    if (tipo === 'whatsapp') {
      if (!esTelefonoEs(v)) { mostrarError(campo, 'Introduce un WhatsApp español válido de 9 dígitos (+34 opcional).'); return false; }
    }
    if (tipo === 'precio') {
      var p = normalizarPrecio(v);
      if (!/^\d+(\.\d{1,2})?$/.test(p)) { mostrarError(campo, 'Introduce un precio válido (0 o mayor).'); return false; }
      if (parseFloat(p) < 0) { mostrarError(campo, 'Introduce un precio válido (0 o mayor).'); return false; }
    }
    if (tipo === 'duracion') {
      if (!/^\d+$/.test(v)) { mostrarError(campo, 'La duración debe ser entre 15 y 240 minutos, en tramos de 15.'); return false; }
      var d = parseInt(v, 10);
      if (isNaN(d) || d < 15 || d > 240 || d % 15 !== 0) { mostrarError(campo, 'La duración debe ser entre 15 y 240 minutos, en tramos de 15.'); return false; }
    }
    if (tipo === 'nif') {
      // validación completa en servidor; aquí solo formato básico no vacío ya se permite
      if (v.length > 20) { mostrarError(campo, 'Introduce un NIF / DNI válido.'); return false; }
    }
    if (tipo === 'password-fuerte') {
      if (v.length < 25) { mostrarError(campo, 'La contraseña debe tener al menos 25 caracteres.'); return false; }
      if (!/[^\p{L}\p{N}\s]/u.test(v)) { mostrarError(campo, 'La contraseña debe incluir al menos un carácter especial (no letra ni número).'); return false; }
    }
    if (tipo === 'confirmacion-password') {
      var origenId = campo.getAttribute('data-match');
      var origen = origenId ? document.getElementById(origenId) : null;
      if (origen && campo.value !== origen.value) { mostrarError(campo, 'Las contraseñas no coinciden.'); return false; }
    }
    if (tipo === 'fecha') {
      var m = v.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
      if (!m) { mostrarError(campo, nombre + ' debe tener el formato dd/mm/aaaa.'); return false; }
      var dd = parseInt(m[1], 10), mm = parseInt(m[2], 10), yy = parseInt(m[3], 10);
      var dt = new Date(yy, mm - 1, dd);
      if (dt.getFullYear() !== yy || dt.getMonth() !== mm - 1 || dt.getDate() !== dd) {
        mostrarError(campo, nombre + ' no es una fecha válida.');
        return false;
      }
    }
    var mayorQue = campo.getAttribute('data-mayor-que');
    if (mayorQue && v !== '') {
      var refHora = document.querySelector(mayorQue);
      if (refHora) {
        var vRef = (refHora.value || '').trim();
        if (vRef !== '' && v <= vRef) {
          mostrarError(campo, nombre + ' debe ser posterior a ' + ((refHora.getAttribute('data-label') || 'la hora de inicio')).toLowerCase() + '.');
          return false;
        }
      }
    }
    return true;
  }

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || !form.getAttribute || !form.hasAttribute('data-validar')) return;
    var campos = form.querySelectorAll('input, textarea, select');
    var ok = true;
    var primero = null;
    campos.forEach(function (campo) {
      if (!validarCampo(campo)) {
        ok = false;
        if (!primero) primero = campo;
      }
    });
    if (!ok) {
      e.preventDefault();
      if (primero) primero.focus();
    }
  });

  document.addEventListener('input', function (e) {
    var campo = e.target;
    if (!campo || !campo.closest) return;
    var form = campo.closest('form[data-validar]');
    if (!form) return;
    if (campo.getAttribute('aria-invalid') === 'true') {
      validarCampo(campo);
    }
  });
}());
