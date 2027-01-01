(function () {
  'use strict';

  var form = document.getElementById('form-reserva');
  if (!form) return;

  var franjaMax = parseInt(form.getAttribute('data-franja-max') || '0', 10) || 0;
  var whatsappEmpresa = (form.getAttribute('data-whatsapp') || '').trim();
  var fechaMin = (form.getAttribute('data-fecha-min') || '').trim();
  var fechaMax = (form.getAttribute('data-fecha-max') || '').trim();

  var inputFecha = document.getElementById('reserva-fecha');
  var inputHora = document.getElementById('reserva-hora');
  var listaServicios = document.getElementById('lista-servicios');
  var btnVerServicios = document.getElementById('btn-ver-servicios');
  var avisoElegir = document.getElementById('aviso-elegir-servicios');
  var bloqueCalHoras = document.getElementById('bloque-calendario-horas');
  var calLabel = document.getElementById('cal-mes-label');
  var calRejilla = document.getElementById('cal-rejilla');
  var calPrev = document.getElementById('cal-mes-anterior');
  var calNext = document.getElementById('cal-mes-siguiente');
  var calLeyenda = document.getElementById('cal-leyenda');
  var horasFechaLabel = document.getElementById('horas-fecha-label');
  var horasVacio = document.getElementById('horas-vacio');
  var horasLista = document.getElementById('horas-lista');
  var resumenFechaHora = document.getElementById('resumen-fecha-hora');
  var resumenServiciosVacio = document.getElementById('resumen-servicios-vacio');
  var resumenServiciosLista = document.getElementById('resumen-servicios-lista');
  var resumenDuracion = document.getElementById('resumen-duracion');
  var resumenTotal = document.getElementById('resumen-total');
  var errorServicios = document.getElementById('error-servicios');
  var errorFechaHora = document.getElementById('error-fecha-hora');
  var errorPrivacidad = document.getElementById('error-privacidad');
  var checkFicha = document.getElementById('permite_fotos_ficha');
  var checkWeb = document.getElementById('permite_fotos_web');

  var avisoNoCabeServicios = document.getElementById('aviso-no-cabe-servicios');
  var avisoNoCabeServiciosTexto = document.getElementById('aviso-no-cabe-servicios-texto');
  var avisoNoCabeServiciosWa = document.getElementById('aviso-no-cabe-servicios-wa');
  var avisoNoCabeHoras = document.getElementById('aviso-no-cabe-horas');
  var avisoNoCabeHorasTexto = document.getElementById('aviso-no-cabe-horas-texto');
  var avisoNoCabeHorasWa = document.getElementById('aviso-no-cabe-horas-wa');

  var MESES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
  var DIAS_SEMANA = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];

  var estado = {
    mesActual: fechaMin ? fechaMin.slice(0, 7) : '',
    diasDisponibles: {},
    fechaSeleccionada: '',
    horaSeleccionada: '',
    horas: [],
    cargandoDias: false,
    cargandoHoras: false,
    ultimaSolicitudDias: 0,
    ultimaSolicitudHoras: 0
  };

  function qsa(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

  function serviciosSeleccionados() {
    return qsa('.servicio-opcion__check:checked', listaServicios || document).map(function (el) {
      return {
        id: el.value,
        nombre: el.getAttribute('data-nombre') || '',
        precio: parseFloat(el.getAttribute('data-precio') || '0') || 0,
        duracion: parseInt(el.getAttribute('data-duracion') || '0', 10) || 0
      };
    });
  }

  function idsServicios() {
    return serviciosSeleccionados().map(function (s) { return s.id; });
  }

  function duracionTotalMin() {
    var total = 0;
    serviciosSeleccionados().forEach(function (s) { total += s.duracion; });
    return total;
  }

  function precioTotal() {
    var total = 0;
    serviciosSeleccionados().forEach(function (s) { total += s.precio; });
    return total;
  }

  function formatearDuracion(minutos) {
    if (!minutos || minutos <= 0) return '—';
    var h = Math.floor(minutos / 60);
    var m = minutos % 60;
    if (h === 0) return m + ' min';
    if (m === 0) return h + ' h';
    return h + ' h ' + m + ' min';
  }

  function formatearPrecio(n) {
    return n.toFixed(2).replace('.', ',') + ' €';
  }

  function formatearFechaLarga(ymd) {
    var p = ymd.split('-');
    if (p.length !== 3) return ymd;
    var d = parseInt(p[2], 10);
    var m = parseInt(p[1], 10) - 1;
    var y = parseInt(p[0], 10);
    var dt = new Date(y, m, d);
    var diaSemana = DIAS_SEMANA[dt.getDay()];
    return diaSemana.charAt(0).toUpperCase() + diaSemana.slice(1) + ' ' + d + ' de ' + MESES[m].toLowerCase() + ' de ' + y;
  }

  function formatearMes(ym) {
    var p = ym.split('-');
    if (p.length !== 2) return ym;
    var m = parseInt(p[1], 10) - 1;
    return MESES[m] + ' ' + p[0];
  }

  function ymd(d) {
    var mm = String(d.getMonth() + 1).padStart(2, '0');
    var dd = String(d.getDate()).padStart(2, '0');
    return d.getFullYear() + '-' + mm + '-' + dd;
  }

  function parseYmd(s) {
    var p = (s || '').split('-');
    if (p.length !== 3) return null;
    return new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
  }

  function cmpMes(a, b) { return a < b ? -1 : (a > b ? 1 : 0); }

  function clampMes(mes) {
    var minMes = fechaMin ? fechaMin.slice(0, 7) : mes;
    var maxMes = fechaMax ? fechaMax.slice(0, 7) : mes;
    if (cmpMes(mes, minMes) < 0) return minMes;
    if (cmpMes(mes, maxMes) > 0) return maxMes;
    return mes;
  }

  function setAvisoNoCabe(duracion) {
    var texto = 'Los servicios elegidos suman ' + formatearDuracion(duracion) + ' y no caben en una sola cita. Llámanos o escríbenos por WhatsApp y lo miramos contigo.';
    if (avisoNoCabeServiciosTexto) avisoNoCabeServiciosTexto.textContent = texto;
    if (avisoNoCabeHorasTexto) avisoNoCabeHorasTexto.textContent = texto;
    var url = whatsappEmpresa ? ('https://wa.me/' + whatsappEmpresa) : '';
    [avisoNoCabeServiciosWa, avisoNoCabeHorasWa].forEach(function (a) {
      if (!a) return;
      if (url) {
        a.href = url;
        a.classList.remove('reserva-aviso__boton--oculto');
      } else {
        a.removeAttribute('href');
        a.classList.add('reserva-aviso__boton--oculto');
      }
    });
    if (avisoNoCabeServicios) avisoNoCabeServicios.classList.remove('reserva-aviso--oculto');
    if (avisoNoCabeHoras) avisoNoCabeHoras.classList.remove('reserva-aviso--oculto');
  }

  function ocultarAvisoNoCabe() {
    if (avisoNoCabeServicios) avisoNoCabeServicios.classList.add('reserva-aviso--oculto');
    if (avisoNoCabeHoras) avisoNoCabeHoras.classList.add('reserva-aviso--oculto');
  }

  function actualizarResumen() {
    var sel = serviciosSeleccionados();
    var dur = duracionTotalMin();
    var total = precioTotal();

    if (resumenServiciosLista) {
      resumenServiciosLista.innerHTML = '';
      sel.forEach(function (s) {
        var li = document.createElement('li');
        li.className = 'reserva-resumen__item';
        var nom = document.createElement('span');
        nom.className = 'reserva-resumen__item-nombre';
        nom.textContent = s.nombre;
        var pr = document.createElement('span');
        pr.className = 'reserva-resumen__item-precio';
        pr.textContent = formatearPrecio(s.precio);
        li.appendChild(nom);
        li.appendChild(pr);
        resumenServiciosLista.appendChild(li);
      });
    }
    if (resumenServiciosVacio) {
      resumenServiciosVacio.style.display = sel.length === 0 ? '' : 'none';
    }
    if (resumenDuracion) {
      resumenDuracion.textContent = sel.length > 0 ? formatearDuracion(dur) : '—';
    }
    if (resumenTotal) {
      resumenTotal.textContent = formatearPrecio(total);
    }
    actualizarResumenFechaHora();
  }

  function actualizarResumenFechaHora() {
    if (!resumenFechaHora) return;
    if (estado.fechaSeleccionada && estado.horaSeleccionada) {
      var horaTexto = estado.horaSeleccionada;
      var h = estado.horas.find(function (x) { return x.inicio === estado.horaSeleccionada; });
      if (h && h.texto) horaTexto = h.texto;
      resumenFechaHora.textContent = formatearFechaLarga(estado.fechaSeleccionada) + ' · ' + horaTexto;
      resumenFechaHora.classList.remove('reserva-resumen__valor--pendiente');
    } else {
      resumenFechaHora.textContent = 'Por elegir';
      resumenFechaHora.classList.add('reserva-resumen__valor--pendiente');
    }
  }

  function limpiarHora(mensaje) {
    estado.horaSeleccionada = '';
    estado.horas = [];
    if (inputHora) inputHora.value = '';
    renderHoras();
    actualizarResumenFechaHora();
    if (mensaje && errorFechaHora) {
      errorFechaHora.textContent = mensaje;
    }
  }

  function limpiarFechaYHora() {
    estado.fechaSeleccionada = '';
    if (inputFecha) inputFecha.value = '';
    limpiarHora('');
    if (horasFechaLabel) horasFechaLabel.textContent = '';
    if (horasVacio) horasVacio.textContent = 'Elige un día para ver las horas disponibles.';
  }

  function mostrarEstadoCalendario() {
    var sel = idsServicios();
    var dur = duracionTotalMin();
    var noCabe = sel.length > 0 && franjaMax > 0 && dur > franjaMax;

    if (sel.length === 0) {
      ocultarAvisoNoCabe();
      if (avisoElegir) { avisoElegir.style.display = ''; avisoElegir.textContent = 'Elige primero los servicios para ver los días y horas disponibles.'; }
      if (bloqueCalHoras) bloqueCalHoras.style.display = 'none';
      limpiarFechaYHora();
      estado.diasDisponibles = {};
      renderCalendario();
      return;
    }

    if (noCabe) {
      setAvisoNoCabe(dur);
      if (avisoElegir) { avisoElegir.style.display = 'none'; }
      if (bloqueCalHoras) bloqueCalHoras.style.display = 'none';
      limpiarFechaYHora();
      estado.diasDisponibles = {};
      renderCalendario();
      return;
    }

    ocultarAvisoNoCabe();
    if (avisoElegir) { avisoElegir.style.display = 'none'; }
    if (bloqueCalHoras) bloqueCalHoras.style.display = '';
    cargarDiasMes(estado.mesActual);
  }

  function actualizarServiciosUI() {
    if (errorServicios) errorServicios.textContent = '';
    actualizarResumen();
    mostrarEstadoCalendario();
  }

  function toggleVerServicios() {
    if (!btnVerServicios) return;
    var expandido = btnVerServicios.getAttribute('data-expandido') === '1';
    var extras = qsa('.servicio-opcion--extra', listaServicios || document);
    extras.forEach(function (el) {
      if (expandido) el.classList.add('servicio-opcion--oculto');
      else el.classList.remove('servicio-opcion--oculto');
    });
    btnVerServicios.setAttribute('data-expandido', expandido ? '0' : '1');
    var total = btnVerServicios.getAttribute('data-total') || '';
    btnVerServicios.textContent = expandido ? ('Ver todos los servicios (' + total + ')') : 'Ver menos servicios';
  }

  function urlDisponibilidadDias(mes, ids) {
    var params = new URLSearchParams();
    params.set('mes', mes);
    ids.forEach(function (id) { params.append('servicios[]', id); });
    return '/disponibilidad/dias?' + params.toString();
  }

  function urlDisponibilidadHoras(fecha, ids) {
    var params = new URLSearchParams();
    params.set('fecha', fecha);
    ids.forEach(function (id) { params.append('servicios[]', id); });
    return '/disponibilidad/horas?' + params.toString();
  }

  function cargarDiasMes(mes) {
    var ids = idsServicios();
    if (ids.length === 0) return;
    mes = clampMes(mes);
    estado.mesActual = mes;
    var ticket = ++estado.ultimaSolicitudDias;
    estado.cargandoDias = true;
    if (calLeyenda) calLeyenda.textContent = 'Cargando disponibilidad…';
    renderCalendario();

    fetch(urlDisponibilidadDias(mes, ids), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (ticket !== estado.ultimaSolicitudDias) return;
        estado.cargandoDias = false;
        var mapa = {};
        if (data && data.ok && Array.isArray(data.dias)) {
          data.dias.forEach(function (f) { if (typeof f === 'string') mapa[f] = true; });
        }
        // si no_cabe vino del server
        if (data && data.no_cabe) {
          var dur = parseInt(data.duracion_minutos || duracionTotalMin(), 10) || duracionTotalMin();
          setAvisoNoCabe(dur);
          if (avisoElegir) avisoElegir.style.display = 'none';
          if (bloqueCalHoras) bloqueCalHoras.style.display = 'none';
          limpiarFechaYHora();
          estado.diasDisponibles = {};
          renderCalendario();
          return;
        }
        estado.diasDisponibles = mapa;
        if (calLeyenda) calLeyenda.textContent = 'Los días marcados tienen horas disponibles.';
        renderCalendario();

        // Si había día seleccionado y ya no está disponible, limpiarlo.
        if (estado.fechaSeleccionada && !estado.diasDisponibles[estado.fechaSeleccionada]) {
          var eraMesActual = estado.fechaSeleccionada.slice(0, 7) === mes;
          if (eraMesActual) {
            limpiarFechaYHora();
            if (errorFechaHora) errorFechaHora.textContent = 'La hora elegida ya no está disponible con los servicios seleccionados. Elige otro día u otra hora.';
          }
        } else if (estado.fechaSeleccionada && estado.fechaSeleccionada.slice(0, 7) === mes) {
          // Revalidar hora seleccionada
          cargarHoras(estado.fechaSeleccionada, true);
        }
      })
      .catch(function () {
        if (ticket !== estado.ultimaSolicitudDias) return;
        estado.cargandoDias = false;
        estado.diasDisponibles = {};
        if (calLeyenda) calLeyenda.textContent = 'No se ha podido cargar la disponibilidad. Inténtalo de nuevo.';
        renderCalendario();
      });
  }

  function cargarHoras(fecha, esRevalidacion) {
    var ids = idsServicios();
    if (ids.length === 0) return;
    var ticket = ++estado.ultimaSolicitudHoras;
    estado.cargandoHoras = true;
    if (!esRevalidacion) {
      estado.horaSeleccionada = '';
      if (inputHora) inputHora.value = '';
      actualizarResumenFechaHora();
    }
    if (horasVacio) horasVacio.textContent = 'Cargando horas…';
    if (horasLista) horasLista.innerHTML = '';

    fetch(urlDisponibilidadHoras(fecha, ids), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (ticket !== estado.ultimaSolicitudHoras) return;
        estado.cargandoHoras = false;
        var horas = (data && data.ok && Array.isArray(data.horas)) ? data.horas : [];
        estado.horas = horas;

        if (data && data.no_cabe) {
          var dur = parseInt(data.duracion_minutos || duracionTotalMin(), 10) || duracionTotalMin();
          setAvisoNoCabe(dur);
          if (bloqueCalHoras) bloqueCalHoras.style.display = 'none';
          if (avisoElegir) avisoElegir.style.display = 'none';
          limpiarFechaYHora();
          renderCalendario();
          return;
        }

        // Si revalidando y la hora seleccionada ya no existe, limpiar y avisar
        if (esRevalidacion && estado.horaSeleccionada) {
          var sigue = horas.some(function (h) { return h.inicio === estado.horaSeleccionada; });
          if (!sigue) {
            estado.horaSeleccionada = '';
            if (inputHora) inputHora.value = '';
            if (errorFechaHora) errorFechaHora.textContent = 'La hora elegida ya no está disponible con los servicios seleccionados. Elige otra hora.';
            actualizarResumenFechaHora();
          }
        }

        if (horas.length === 0 && estado.fechaSeleccionada === fecha) {
          // día ya no tiene hueco
          if (estado.fechaSeleccionada) {
            if (errorFechaHora && !esRevalidacion) errorFechaHora.textContent = 'Este día ya no tiene horas disponibles para los servicios elegidos. Elige otro día.';
          }
        }

        renderHoras();
      })
      .catch(function () {
        if (ticket !== estado.ultimaSolicitudHoras) return;
        estado.cargandoHoras = false;
        estado.horas = [];
        if (horasVacio) horasVacio.textContent = 'No se han podido cargar las horas. Inténtalo de nuevo.';
        renderHoras();
      });
  }

  function renderHoras() {
    if (!horasLista || !horasVacio) return;
    horasLista.innerHTML = '';
    if (!estado.fechaSeleccionada) {
      horasVacio.style.display = '';
      horasVacio.textContent = 'Elige un día para ver las horas disponibles.';
      if (horasFechaLabel) horasFechaLabel.textContent = '';
      return;
    }
    if (horasFechaLabel) horasFechaLabel.textContent = formatearFechaLarga(estado.fechaSeleccionada);
    if (estado.cargandoHoras) {
      horasVacio.style.display = '';
      horasVacio.textContent = 'Cargando horas…';
      return;
    }
    if (!estado.horas || estado.horas.length === 0) {
      horasVacio.style.display = '';
      horasVacio.textContent = 'No hay horas disponibles para este día con los servicios elegidos.';
      return;
    }
    horasVacio.style.display = 'none';
    estado.horas.forEach(function (h) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'hora-disponible' + (estado.horaSeleccionada === h.inicio ? ' hora-disponible--seleccionada' : '');
      btn.setAttribute('data-hora', h.inicio);
      btn.setAttribute('role', 'radio');
      btn.setAttribute('aria-checked', estado.horaSeleccionada === h.inicio ? 'true' : 'false');
      btn.textContent = h.texto || (h.inicio + ' – ' + h.fin);
      btn.addEventListener('click', function () {
        estado.horaSeleccionada = h.inicio;
        if (inputHora) inputHora.value = h.inicio;
        if (errorFechaHora) errorFechaHora.textContent = '';
        renderHoras();
        actualizarResumenFechaHora();
      });
      horasLista.appendChild(btn);
    });
  }

  function renderCalendario() {
    if (!calRejilla || !calLabel) return;
    var mes = estado.mesActual || (fechaMin ? fechaMin.slice(0, 7) : '');
    if (!mes) return;
    calLabel.textContent = formatearMes(mes);

    var minMes = fechaMin ? fechaMin.slice(0, 7) : mes;
    var maxMes = fechaMax ? fechaMax.slice(0, 7) : mes;
    if (calPrev) calPrev.disabled = cmpMes(mes, minMes) <= 0;
    if (calNext) calNext.disabled = cmpMes(mes, maxMes) >= 0;

    calRejilla.innerHTML = '';
    var partes = mes.split('-');
    var y = parseInt(partes[0], 10);
    var m = parseInt(partes[1], 10) - 1;
    var primerDia = new Date(y, m, 1);
    var ultimoDia = new Date(y, m + 1, 0);
    // offset lunes=0
    var offset = (primerDia.getDay() + 6) % 7;

    for (var i = 0; i < offset; i++) {
      var vacio = document.createElement('span');
      vacio.className = 'calendario-publico__celda calendario-publico__celda--vacia';
      vacio.setAttribute('aria-hidden', 'true');
      calRejilla.appendChild(vacio);
    }

    var hoy = new Date();
    var hoyYmd = ymd(hoy);

    for (var dia = 1; dia <= ultimoDia.getDate(); dia++) {
      var fecha = ymd(new Date(y, m, dia));
      var fueraRango = (fechaMin && fecha < fechaMin) || (fechaMax && fecha > fechaMax);
      var disponible = !!estado.diasDisponibles[fecha] && !fueraRango;
      var seleccionado = estado.fechaSeleccionada === fecha;
      var esHoy = fecha === hoyYmd;

      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'calendario-publico__dia';
      if (disponible) btn.className += ' calendario-publico__dia--disponible';
      if (seleccionado) btn.className += ' calendario-publico__dia--seleccionado';
      if (esHoy) btn.className += ' calendario-publico__dia--hoy';
      if (fueraRango) btn.className += ' calendario-publico__dia--fuera-rango';
      if (!disponible) btn.className += ' calendario-publico__dia--no-disponible';
      btn.textContent = String(dia);
      btn.setAttribute('data-fecha', fecha);
      btn.setAttribute('aria-label', formatearFechaLarga(fecha));

      if (!disponible) {
        btn.disabled = true;
        btn.setAttribute('aria-disabled', 'true');
      } else {
        btn.addEventListener('click', function (ev) {
          var f = ev.currentTarget.getAttribute('data-fecha');
          if (!f) return;
          estado.fechaSeleccionada = f;
          if (inputFecha) inputFecha.value = f;
          if (errorFechaHora) errorFechaHora.textContent = '';
          renderCalendario();
          cargarHoras(f, false);
          actualizarResumenFechaHora();
        });
      }

      calRejilla.appendChild(btn);
    }
  }

  function cambiarMes(delta) {
    var mes = estado.mesActual;
    var p = mes.split('-');
    var y = parseInt(p[0], 10);
    var m = parseInt(p[1], 10) - 1 + delta;
    var nuevo = new Date(y, m, 1);
    var nuevoMes = nuevo.getFullYear() + '-' + String(nuevo.getMonth() + 1).padStart(2, '0');
    nuevoMes = clampMes(nuevoMes);
    if (nuevoMes === estado.mesActual) return;
    estado.mesActual = nuevoMes;
    cargarDiasMes(nuevoMes);
  }

  function onServiciosChange() {
    if (errorServicios) errorServicios.textContent = '';
    actualizarResumen();

    var ids = idsServicios();
    var dur = duracionTotalMin();
    var noCabe = ids.length > 0 && franjaMax > 0 && dur > franjaMax;

    if (ids.length === 0) {
      ocultarAvisoNoCabe();
      if (avisoElegir) { avisoElegir.style.display = ''; avisoElegir.textContent = 'Elige primero los servicios para ver los días y horas disponibles.'; }
      if (bloqueCalHoras) bloqueCalHoras.style.display = 'none';
      limpiarFechaYHora();
      estado.diasDisponibles = {};
      renderCalendario();
      return;
    }

    if (noCabe) {
      setAvisoNoCabe(dur);
      if (avisoElegir) avisoElegir.style.display = 'none';
      if (bloqueCalHoras) bloqueCalHoras.style.display = 'none';
      limpiarFechaYHora();
      estado.diasDisponibles = {};
      renderCalendario();
      return;
    }

    ocultarAvisoNoCabe();
    if (avisoElegir) avisoElegir.style.display = 'none';
    if (bloqueCalHoras) bloqueCalHoras.style.display = '';

    // recargar días (y revalidar hora si hay)
    cargarDiasMes(estado.mesActual);
  }

  function validarAntesDeEnviar(ev) {
    var ok = true;
    if (errorServicios) errorServicios.textContent = '';
    if (errorFechaHora) errorFechaHora.textContent = '';
    if (errorPrivacidad) errorPrivacidad.textContent = '';

    // validar campos básicos (nombre/apellido/email/telefono) con la lógica mínima
    var nombre = document.getElementById('nombre');
    var apellido = document.getElementById('apellido');
    var email = document.getElementById('email');
    var telefono = document.getElementById('telefono');

    function marcar(campo, msg) {
      if (!campo) return;
      var cont = campo.closest('.campo') || campo.parentElement;
      var prev = cont ? cont.querySelector('.campo__error[data-js="1"]') : null;
      if (prev) prev.remove();
      campo.classList.remove('campo-texto--error');
      campo.removeAttribute('aria-invalid');
      if (msg) {
        ok = false;
        campo.classList.add('campo-texto--error');
        campo.setAttribute('aria-invalid', 'true');
        var p = document.createElement('p');
        p.className = 'campo__error';
        p.setAttribute('role', 'alert');
        p.setAttribute('data-js', '1');
        p.textContent = msg;
        if (cont) cont.appendChild(p);
      }
    }

    function limpiar(campo) { marcar(campo, ''); }

    if (nombre) {
      var vn = (nombre.value || '').trim();
      if (!vn) { marcar(nombre, 'Nombre es obligatorio.'); }
      else if (vn.length < 3) { marcar(nombre, 'El nombre debe tener al menos 3 caracteres.'); }
      else limpiar(nombre);
    }
    if (apellido) {
      var va = (apellido.value || '').trim();
      if (!va) { marcar(apellido, 'Apellido es obligatorio.'); }
      else if (va.length < 3) { marcar(apellido, 'El apellido debe tener al menos 3 caracteres.'); }
      else limpiar(apellido);
    }
    if (email) {
      var ve = (email.value || '').trim();
      var okE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(ve) && ve.slice(ve.indexOf('@') + 1).indexOf('.') !== -1;
      if (!ve) marcar(email, 'Email es obligatorio.');
      else if (!okE) marcar(email, 'Introduce un email válido (debe tener @ y un punto después de la @).');
      else limpiar(email);
    }
    if (telefono) {
      var vt = (telefono.value || '').trim();
      var nt = vt.replace(/[\s\-\.()]/g, '').toUpperCase();
      if (nt.indexOf('+34') === 0) nt = nt.slice(3);
      else if (nt.indexOf('0034') === 0) nt = nt.slice(4);
      var okT = /^[6789]\d{8}$/.test(nt);
      if (!vt) marcar(telefono, 'Teléfono es obligatorio.');
      else if (!okT) marcar(telefono, 'Introduce un teléfono español válido de 9 dígitos (+34 opcional).');
      else limpiar(telefono);
    }

    var ids = idsServicios();
    if (ids.length === 0) {
      ok = false;
      if (errorServicios) errorServicios.textContent = 'Elige al menos un servicio para continuar.';
    }

    var dur = duracionTotalMin();
    if (ids.length > 0 && franjaMax > 0 && dur > franjaMax) {
      ok = false;
      if (errorFechaHora) errorFechaHora.textContent = 'Los servicios elegidos no caben en una sola cita. Ajusta los servicios o contáctanos por WhatsApp.';
    } else {
      if (!estado.fechaSeleccionada || !estado.horaSeleccionada) {
        ok = false;
        if (errorFechaHora) errorFechaHora.textContent = 'Elige un día y una hora disponibles para tu cita.';
      }
    }

    var privacidad = document.getElementById('privacidad');
    if (privacidad && !privacidad.checked) {
      ok = false;
      if (errorPrivacidad) errorPrivacidad.textContent = 'Debes aceptar la política de privacidad para reservar tu cita.';
    }

    if (!ok) {
      ev.preventDefault();
      var primero = form.querySelector('[aria-invalid="true"]');
      if (!primero && errorServicios && errorServicios.textContent) primero = listaServicios;
      if (!primero && errorFechaHora && errorFechaHora.textContent) primero = document.getElementById('calendario-publico');
      if (primero && typeof primero.focus === 'function') {
        try { primero.focus({ preventScroll: false }); } catch (e) { primero.focus(); }
      }
    }
    return ok;
  }

  function syncFotos() {
    if (!checkFicha || !checkWeb) return;
    if (!checkFicha.checked) {
      checkWeb.checked = false;
      checkWeb.disabled = true;
    } else {
      checkWeb.disabled = false;
    }
  }

  // Init
  if (btnVerServicios) {
    btnVerServicios.addEventListener('click', toggleVerServicios);
  }

  if (listaServicios) {
    listaServicios.addEventListener('change', function (ev) {
      var t = ev.target;
      if (t && t.classList && t.classList.contains('servicio-opcion__check')) {
        onServiciosChange();
      }
    });
  }

  if (calPrev) calPrev.addEventListener('click', function () { cambiarMes(-1); });
  if (calNext) calNext.addEventListener('click', function () { cambiarMes(1); });

  if (checkFicha) {
    checkFicha.addEventListener('change', syncFotos);
    syncFotos();
  }

  form.addEventListener('submit', validarAntesDeEnviar);

  // Estado inicial
  estado.mesActual = clampMes(estado.mesActual || (fechaMin ? fechaMin.slice(0, 7) : ''));
  // Restaurar selección desde servidor (si vuelve con errores)
  var fechaInicial = inputFecha ? (inputFecha.value || '').trim() : '';
  var horaInicial = inputHora ? (inputHora.value || '').trim() : '';
  if (fechaInicial) {
    estado.fechaSeleccionada = fechaInicial;
    estado.mesActual = clampMes(fechaInicial.slice(0, 7));
  }
  if (horaInicial) {
    estado.horaSeleccionada = horaInicial;
  }
  actualizarResumen();
  mostrarEstadoCalendario();
  renderCalendario();
  renderHoras();
  if (estado.fechaSeleccionada && idsServicios().length > 0) {
    // cargar horas reales del día (y conservar hora seleccionada si sigue disponible)
    cargarHoras(estado.fechaSeleccionada, true);
  }
})();
