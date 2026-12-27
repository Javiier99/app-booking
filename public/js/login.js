(function () {
  var boton = document.getElementById('toggle-password');
  var input = document.getElementById('password');
  if (!boton || !input) return;
  boton.addEventListener('click', function () {
    var mostrar = input.type === 'password';
    input.type = mostrar ? 'text' : 'password';
    boton.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
    boton.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
  });
}());
