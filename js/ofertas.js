// js/ofertas.js -- cuenta regresiva de las ofertas de la tienda.
// Cada <span data-segundos="N"> muestra cuanto falta para que termine la oferta (N lo calcula el servidor con el reloj de
// la base de datos, asi no importa la hora ni la zona horaria del celular). Al llegar a cero dice "Oferta terminada".
(function () {
  var cajas = Array.prototype.slice.call(document.querySelectorAll('[data-segundos]'));
  if (!cajas.length) return;
  var inicio = Date.now();
  function dos(n) { return (n < 10 ? '0' : '') + n; }
  function pintar() {
    var pasados = Math.floor((Date.now() - inicio) / 1000);
    cajas.forEach(function (c) {
      var r = parseInt(c.getAttribute('data-segundos'), 10) - pasados;
      var caja = c.querySelector('.cuenta-atras-caja') || c;
      if (r <= 0) { caja.textContent = 'Oferta terminada'; return; }
      var d = Math.floor(r / 86400), h = Math.floor(r % 86400 / 3600), m = Math.floor(r % 3600 / 60), s = r % 60;
      caja.textContent = (d > 0 ? d + ' d ' : '') + dos(h) + ':' + dos(m) + ':' + dos(s);
    });
  }
  pintar();
  setInterval(pintar, 1000);
})();
