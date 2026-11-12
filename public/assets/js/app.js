// Asistente por pasos: mejora progresiva. Sin JavaScript el formulario se muestra completo
// y la validación la hace el servidor (RF-02 a RF-04).
(function () {
  'use strict';
  document.documentElement.classList.add('js');

  var form = document.getElementById('form-evaluacion');
  if (!form) { return; }

  var pasos = Array.prototype.slice.call(form.querySelectorAll('.paso'));
  var progreso = document.getElementById('progreso');
  var mensaje = document.getElementById('mensaje-paso');
  var actual = 0;

  // Si el servidor devolvió errores, se abre el primer paso que los contiene.
  pasos.forEach(function (p, i) {
    if (actual === 0 && p.querySelector('.con-error')) { actual = i; }
  });

  function mostrar(i) {
    actual = i;
    pasos.forEach(function (p, k) { p.classList.toggle('activo', k === i); });
    Array.prototype.forEach.call(form.querySelectorAll('[data-accion]'), function (b) { b.hidden = false; });
    progreso.hidden = false;
    progreso.textContent = 'Paso ' + (i + 1) + ' de ' + pasos.length + ': ' + pasos[i].getAttribute('data-titulo');
    mensaje.hidden = true;
    var h = pasos[i].querySelector('h2');
    if (h) { h.setAttribute('tabindex', '-1'); h.focus(); }
  }

  function sinResponder(paso) {
    var faltan = [];
    Array.prototype.forEach.call(paso.querySelectorAll('fieldset[data-grupo]'), function (fs) {
      var name = fs.getAttribute('data-grupo');
      if (!form.querySelector('input[name="' + name + '"]:checked')) { faltan.push(fs); }
    });
    return faltan;
  }

  form.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-accion]');
    if (!b) { return; }
    if (b.getAttribute('data-accion') === 'atras') { mostrar(Math.max(0, actual - 1)); return; }
    var faltan = sinResponder(pasos[actual]);
    pasos[actual].querySelectorAll('fieldset').forEach(function (f) { f.classList.remove('con-error'); });
    if (faltan.length) {
      faltan.forEach(function (f) { f.classList.add('con-error'); });
      mensaje.textContent = 'Responda todas las preguntas de este paso para continuar.';
      mensaje.hidden = false;
      var i = faltan[0].querySelector('input');
      if (i) { i.focus(); }
      return;
    }
    mostrar(Math.min(pasos.length - 1, actual + 1));
  });

  form.addEventListener('submit', function (ev) {
    for (var i = 0; i < pasos.length; i++) {
      if (sinResponder(pasos[i]).length) {
        ev.preventDefault();
        mostrar(i);
        mensaje.textContent = 'Faltan respuestas en este paso.';
        mensaje.hidden = false;
        return;
      }
    }
  });

  mostrar(actual);
})();
