// js/esqueleto.js -- esqueletos de carga (ver css/esqueleto.css).
//  - Fotos con data-esqueleto: su recuadro muestra el esqueleto hasta que la foto termina de cargar (o falla).
//  - MicelEsqueleto.filas(n): HTML de n filas grises para listas que llegan por fetch (notificaciones, buscador).
(function () {
  function vigilar(img) {
    var caja = img && img.parentElement;
    if (!caja || !img.getAttribute('src')) return;
    if (!img.__esqueleto) {
      img.__esqueleto = true;
      var fin = function () { caja.classList.remove('foto-cargando'); };
      img.addEventListener('load', fin);
      img.addEventListener('error', fin); // si la foto falla no se queda "cargando" para siempre
    }
    if (!(img.complete && img.naturalWidth)) caja.classList.add('foto-cargando');
  }

  // Filas con la forma de un resultado: icono redondo opcional + titulo corto + texto mas largo.
  function filas(n, conIcono) {
    var html = '';
    for (var i = 0; i < n; i++) {
      html += '<div class="flex items-start gap-3 px-4 py-3" aria-hidden="true">'
        + (conIcono ? '<span class="esqueleto esqueleto-circulo" style="width:1.25rem;height:1.25rem"></span>' : '')
        + '<span class="flex-1 flex flex-col gap-2"><span class="esqueleto esqueleto-linea" style="width:35%"></span>'
        + '<span class="esqueleto esqueleto-linea" style="width:' + (85 - i * 12) + '%"></span></span></div>';
    }
    return html;
  }

  window.MicelEsqueleto = { vigilar: vigilar, filas: filas };
  Array.prototype.forEach.call(document.querySelectorAll('img[data-esqueleto]'), vigilar);
})();
