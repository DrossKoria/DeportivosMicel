        </main>
        <footer class="flex-shrink-0 py-4 text-center text-xs text-on-surface-variant border-t border-surface-variant bg-surface">
            © Deportivos MICEL 2026 · Bogotá, Colombia
        </footer>
    </div>
</div>

<script src="js/esqueleto.js?v=1"></script>
<script src="js/validacion.js?v=8"></script>
<script>
// --- Modales simples (reemplazan los modales de Bootstrap) ---
function abrirModal(id) {
    document.getElementById(id).classList.remove('hidden');
}
function cerrarModal(id) {
    document.getElementById(id).classList.add('hidden');
}

// RF: el estampado (personalizacion con logo/diseño) solo aplica a la
// categoria "Ropa" -- un balon, un par de guayos o unos guantes no se
// estampan. Esta funcion muestra u oculta el checkbox segun la categoria
// elegida en el formulario de crear/editar producto.
function actualizarBloqueEstampado(idSelectCategoria, idBloque) {
    var select = document.getElementById(idSelectCategoria);
    var bloque = document.getElementById(idBloque);
    var nota = document.getElementById(idBloque.replace('bloqueEstampado', 'notaEstampado'));
    if (!select || !bloque) return;
    var opcion = select.options[select.selectedIndex];
    var nombreCategoria = (opcion ? (opcion.dataset.nombre || opcion.textContent) : '').trim().toLowerCase();
    var esRopa = nombreCategoria === 'ropa';
    bloque.classList.toggle('hidden', !esRopa);
    bloque.classList.toggle('flex', esRopa);
    if (nota) { nota.classList.toggle('hidden', esRopa); }
    if (!esRopa) {
        var chk = bloque.querySelector('input[type="checkbox"]');
        if (chk) { chk.checked = false; }
    }
}

// --- Interacciones basicas (sidebar, dropdowns) sin depender de Bootstrap/jQuery ---
var sidebar = document.getElementById('sidebar');
var collapseBtn = document.getElementById('sidebarCollapseBtn');
var collapseIcon = document.getElementById('sidebarCollapseIcon');
collapseBtn.addEventListener('click', function() {
    var contraido = sidebar.classList.toggle('collapsed');
    collapseIcon.textContent = contraido ? 'chevron_right' : 'chevron_left';
    // El lector de pantalla anuncia la accion y el estado (antes decia "chevron_left").
    collapseBtn.setAttribute('aria-label', contraido ? 'Expandir menú' : 'Contraer menú');
    collapseBtn.setAttribute('aria-expanded', String(!contraido));
});

var mobileMenuBtn = document.getElementById('mobileMenuBtn');
var mobileOverlay = document.getElementById('mobileOverlay');
function cerrarMenuMovil() {
    sidebar.classList.remove('mobile-open');
    mobileOverlay.classList.add('hidden');
    mobileMenuBtn.setAttribute('aria-expanded', 'false');
}
mobileMenuBtn.addEventListener('click', function() {
    sidebar.classList.add('mobile-open');
    mobileOverlay.classList.remove('hidden');
    mobileMenuBtn.setAttribute('aria-expanded', 'true');
});
mobileOverlay.addEventListener('click', cerrarMenuMovil);

function toggleDropdown(btnId, panelId) {
    var btn = document.getElementById(btnId);
    var panel = document.getElementById(panelId);
    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        var estabaAbierto = !panel.classList.contains('hidden');
        document.querySelectorAll('.dropdown-panel-open').forEach(function(p) { p.classList.add('hidden'); p.classList.remove('dropdown-panel-open'); });
        if (!estabaAbierto) {
            panel.classList.remove('hidden');
            panel.classList.add('dropdown-panel-open');
        }
    });
}
toggleDropdown('alertsDropdown', 'alertsPanel');
toggleDropdown('userDropdown', 'userMenuPanel');
document.addEventListener('click', function() {
    document.querySelectorAll('.dropdown-panel-open').forEach(function(p) { p.classList.add('hidden'); p.classList.remove('dropdown-panel-open'); });
});
document.getElementById('alertsPanel').addEventListener('click', function(e){ e.stopPropagation(); });
document.getElementById('userMenuPanel').addEventListener('click', function(e){ e.stopPropagation(); });

document.getElementById('logoutLink').addEventListener('click', function(e) {
    if (!confirm('¿Listo para salir? Se cerrará tu sesión actual.')) {
        e.preventDefault();
    }
});

// --- Notificaciones reales (RF: stock bajo, pagos aprobados, pedidos en preparacion) ---
function actualizarNotificaciones() {
    fetch('ajax_panel.php?accion=notificaciones').then(r => r.json()).then(d => {
        if (d.error) return;
        var badge = document.getElementById('alertsBadge');
        var lista = document.getElementById('alertsList');
        if (d.total > 0) {
            badge.classList.remove('hidden');
            badge.classList.add('flex');
            badge.textContent = d.total;
        } else {
            badge.classList.add('hidden');
        }
        document.getElementById('alertsDropdown').setAttribute('aria-label', d.total > 0 ? 'Notificaciones: ' + d.total + (d.total === 1 ? ' nueva' : ' nuevas') : 'Notificaciones');
        lista.setAttribute('aria-busy', 'false');
        if (d.notificaciones.length === 0) {
            lista.innerHTML = '<div class="px-4 py-3 text-center text-xs text-on-surface-variant">Sin novedades por ahora</div>';
            return;
        }
        lista.innerHTML = d.notificaciones.map(function(n) {
            return '<a href="' + esc(n.link) + '" class="flex items-start gap-3 px-4 py-3 hover:bg-surface-container-high transition-colors">'
                + '<span class="material-symbols-outlined text-primary text-lg mt-0.5">' + esc(n.icono || 'notifications') + '</span>'
                + '<div><div class="text-xs text-on-surface-variant">' + esc(n.titulo) + '</div><div class="text-sm text-on-surface">' + esc(n.texto) + '</div></div></a>';
        }).join('');
    }).catch(function() {
        // Si la primera carga falla, el esqueleto no se queda para siempre (las siguientes se reintentan solas cada 20 s).
        var lista = document.getElementById('alertsList');
        if (lista.getAttribute('aria-busy') === 'true') {
            lista.setAttribute('aria-busy', 'false');
            lista.innerHTML = '<div class="px-4 py-3 text-center text-xs text-on-surface-variant">No se pudieron cargar las notificaciones. Se reintentará en unos segundos.</div>';
        }
    });
}

// --- Buscador global en vivo ---
var searchInput = document.getElementById('panelSearchInput');
var searchResults = document.getElementById('panelSearchResults');
var searchTimer = null;
var busquedaActual = 0; // si se escribe rapido, solo se pinta la respuesta de la ultima busqueda
searchInput.addEventListener('input', function() {
    var q = searchInput.value.trim();
    clearTimeout(searchTimer);
    if (q.length < 2) { searchResults.classList.add('hidden'); return; }
    // Esqueleto de inmediato: se ve que algo esta pasando mientras se espera la pausa al escribir y la respuesta.
    searchResults.innerHTML = '<span class="sr-only">Buscando</span>' + MicelEsqueleto.filas(3, false);
    searchResults.setAttribute('aria-busy', 'true');
    searchResults.classList.remove('hidden');
    var numero = ++busquedaActual;
    searchTimer = setTimeout(function() {
        fetch('ajax_panel.php?accion=buscar&q=' + encodeURIComponent(q)).then(r => r.json()).then(d => {
            if (numero !== busquedaActual) return;
            searchResults.setAttribute('aria-busy', 'false');
            if (!d.resultados || d.resultados.length === 0) {
                searchResults.innerHTML = '<div class="px-4 py-3 text-sm text-on-surface-variant">Sin resultados</div>';
            } else {
                searchResults.innerHTML = d.resultados.map(function(r) {
                    return '<a href="' + esc(r.link) + '" class="block px-4 py-2 text-sm text-on-surface hover:bg-surface-container-high"><strong>' + esc(r.tipo) + ':</strong> ' + esc(r.texto) + '</a>';
                }).join('');
            }
            searchResults.classList.remove('hidden');
        }).catch(function() {
            if (numero !== busquedaActual) return;
            searchResults.setAttribute('aria-busy', 'false');
            searchResults.innerHTML = '<div class="px-4 py-3 text-sm text-on-surface-variant">No se pudo buscar. Revisa tu conexión e inténtalo de nuevo.</div>';
        });
    }, 300);
});
document.addEventListener('click', function(e) {
    if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
        searchResults.classList.add('hidden');
    }
});

actualizarNotificaciones();
setInterval(actualizarNotificaciones, 20000);
</script>
</body>
</html>
