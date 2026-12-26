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
