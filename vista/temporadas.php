<?php
/**
 * Variables que llegan desde temporadas.php.
 * @var string $modo
 * @var string $tema_manual
 * @var array|null $actual
 * @var array $mensajes
 * @var array $rangos
 * @var array $fotos
 * @var array|null $flash
 */
require_once "layout_top.php";
$MESES = [1 => 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
$fecha_corta = fn(DateTimeImmutable $d) => (int)$d->format('j') . ' ' . $MESES[(int)$d->format('n')] . ' ' . $d->format('Y');
?>
    <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
        <h1 class="text-2xl font-extrabold text-on-surface">Diseño de temporada</h1>
        <a href="ofertas.php" class="flex items-center gap-1 text-sm font-bold text-primary hover:underline">
            <span class="material-symbols-outlined text-lg">percent</span> Ofertas
        </a>
    </div>
    <p class="text-sm text-on-surface-variant mb-4 max-w-3xl">Cambia los colores de la tienda, el banner de inicio y pone una barra con un mensaje arriba de todas las páginas. El panel no cambia. Los descuentos se ponen aparte, en <a href="ofertas.php" class="text-primary font-bold hover:underline">Ofertas</a>.</p>

    <?php if (!empty($flash)):
        $icono = strpos($flash['clase'], 'bg-error-container') !== false ? 'error' : (strpos($flash['clase'], 'bg-secondary-container') !== false ? 'warning' : 'check_circle'); ?>
        <div id="avisoControlador" role="status" class="max-w-xl mb-6 <?php echo $flash['clase']; ?> rounded-xl shadow-sm px-4 py-3 text-sm flex items-center gap-2">
            <span class="material-symbols-outlined text-lg"><?php echo $icono; ?></span>
            <?php echo htmlspecialchars($flash['texto']); ?>
        </div>
    <?php endif; ?>

    <div class="mb-6 inline-flex items-center gap-2 rounded-xl border border-surface-variant bg-surface-container-lowest px-4 py-3 text-sm">
        <span class="material-symbols-outlined text-primary"><?php echo $actual ? $actual['icono'] : 'storefront'; ?></span>
        <span>Hoy la tienda se ve con <b><?php echo $actual ? htmlspecialchars($actual['nombre']) : 'el diseño normal'; ?></b>.</span>
        <a href="#" data-tienda="cliente/inicio.php" class="abrir-tienda text-primary font-bold hover:underline">Abrir la tienda</a>
    </div>
    <?php if (!empty($temporada_sin_ofertas)): ?>
    <div role="status" class="mb-6 flex items-start gap-3 rounded-xl border border-secondary/40 bg-secondary-container/40 px-4 py-3 text-sm text-on-surface max-w-3xl">
        <span class="material-symbols-outlined text-secondary" aria-hidden="true">sell</span>
        <p><b><?php echo htmlspecialchars($actual['nombre']); ?> sin ofertas:</b> hoy no hay ningún producto con descuento, así que la tienda muestra
           el diseño sin prometer rebajas (sin el letrero de OFERTAS). Crea las ofertas en <a href="ofertas.php" class="text-primary font-bold hover:underline">Ofertas y envío</a>.
           <?php if (!empty($actual['mensaje_propio'])): ?>Revisa también el mensaje de la barra que escribiste: se muestra tal cual.<?php endif; ?></p>
    </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="flex flex-col gap-6">
        <?php echo csrf_campo(); ?>
        <fieldset class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm p-5">
            <legend class="sr-only">Cómo se activa</legend>
            <h2 class="font-bold text-on-surface mb-3">¿Cuándo se activa?</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <?php foreach ([
                    'auto' => ['Automático por fecha', 'Cada temporada se activa sola en sus fechas (abajo) y se apaga al terminar.', 'event'],
                    'manual' => ['Siempre la que elija', 'La tienda muestra la temporada marcada abajo hasta que la cambie.', 'touch_app'],
                    'apagado' => ['Apagado', 'Diseño normal de la tienda todo el año.', 'block'],
                ] as $valor => [$titulo, $desc, $ic]): ?>
                    <label class="opcion-modo flex gap-3 items-start rounded-lg border-2 border-surface-variant p-3 cursor-pointer has-[:checked]:border-primary has-[:checked]:bg-primary/5">
                        <input type="radio" name="modo" value="<?php echo $valor; ?>" <?php echo $modo === $valor ? 'checked' : ''; ?> class="mt-1 text-primary focus:ring-primary">
                        <span>
                            <span class="flex items-center gap-1 font-bold text-on-surface text-sm"><span class="material-symbols-outlined text-lg"><?php echo $ic; ?></span><?php echo $titulo; ?></span>
                            <span class="block text-xs text-on-surface-variant mt-1"><?php echo $desc; ?></span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4" id="tarjetasTemporada">
            <?php foreach (TEMPORADAS as $clave => $t): [$ini, $fin] = $rangos[$clave]; $es_actual = $actual && $actual['clave'] === $clave; ?>
                <div class="tarjeta-temporada bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm overflow-hidden flex flex-col">
                    <!-- Muestra del diseño: mismos colores que css/temporadas.css -->
                    <div class="muestra-temporada" data-muestra="<?php echo $clave; ?>" aria-hidden="true"<?php echo $fotos[$clave] ? ' style="--m-velo:linear-gradient(135deg,rgba(0,0,0,.6),rgba(0,0,0,.2));--m-foto:url(\'' . htmlspecialchars($fotos[$clave]) . '\')"' : ''; ?>>
                        <div class="muestra-barra"><?php echo htmlspecialchars($t['nombre']); ?></div>
                        <div class="muestra-hero">
                            <?php $escena = __DIR__ . '/../cliente/includes/escenas/' . $clave . '.svg';
                            if (!$fotos[$clave] && is_file($escena)) echo file_get_contents($escena); // la misma ilustracion de la tienda ?>
                            <span class="muestra-etiqueta"><?php echo htmlspecialchars($t['nombre']); ?></span>
                            <b><?php echo htmlspecialchars($t['titulo'][0]); ?><br><i><?php echo htmlspecialchars($t['titulo'][1]); ?></i></b>
                            <span class="muestra-boton">Ver ofertas</span>
                        </div>
                    </div>
                    <div class="p-4 flex flex-col gap-3 flex-grow">
                        <div class="flex items-start justify-between gap-2">
                            <label class="flex items-center gap-2 font-bold text-on-surface cursor-pointer">
                                <input type="radio" name="tema" value="<?php echo $clave; ?>" <?php echo $tema_manual === $clave ? 'checked' : ''; ?> class="text-primary focus:ring-primary"
                                       aria-describedby="fechas_<?php echo $clave; ?>">
                                <span class="material-symbols-outlined text-lg"><?php echo $t['icono']; ?></span><?php echo htmlspecialchars($t['nombre']); ?>
                            </label>
                            <?php if ($es_actual): ?><span class="bg-tertiary-container text-on-tertiary-container text-xs font-bold px-2 py-1 rounded-full whitespace-nowrap">Activa hoy</span><?php endif; ?>
                        </div>
                        <p id="fechas_<?php echo $clave; ?>" class="text-xs text-on-surface-variant">
                            <span class="material-symbols-outlined text-sm align-[-3px]">event</span>
                            <?php echo htmlspecialchars($t['fechas']); ?> · próxima: <b><?php echo $fecha_corta($ini); ?> – <?php echo $fecha_corta($fin); ?></b>
                        </p>
                        <div>
                            <label for="mensaje_<?php echo $clave; ?>" class="block text-xs font-medium text-on-surface-variant mb-1">Mensaje de la barra (opcional)</label>
                            <input type="text" id="mensaje_<?php echo $clave; ?>" name="mensaje[<?php echo $clave; ?>]" maxlength="120"
                                   value="<?php echo htmlspecialchars($mensajes[$clave]); ?>" placeholder="<?php echo htmlspecialchars($t['mensaje']); ?>"
                                   data-regla="texto" data-min-texto="10" data-letras="2" data-etiqueta="El mensaje de <?php echo htmlspecialchars($t['nombre']); ?>"
                                   class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        </div>
                        <div>
                            <label for="foto_<?php echo $clave; ?>" class="block text-xs font-medium text-on-surface-variant mb-1">Foto del banner (opcional)</label>
                            <input type="file" id="foto_<?php echo $clave; ?>" name="foto[<?php echo $clave; ?>]" accept="image/jpeg,image/png,image/webp"
                                   data-etiqueta="La foto de <?php echo htmlspecialchars($t['nombre']); ?>"
                                   class="block w-full text-xs text-on-surface-variant file:mr-2 file:rounded-lg file:border-0 file:bg-primary-container file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-on-primary-container hover:file:opacity-90">
                            <p class="text-[11px] text-on-surface-variant mt-1">JPG, PNG o WebP horizontal, mínimo 800 × 400 px, hasta 5 MB. Si no hay foto, el banner usa la ilustración de la temporada.</p>
                            <?php if ($fotos[$clave]): ?>
                            <label class="mt-1 inline-flex items-center gap-2 text-xs text-on-surface-variant cursor-pointer">
                                <input type="checkbox" name="quitar_foto[<?php echo $clave; ?>]" value="1" class="rounded border-outline text-primary focus:ring-primary"> Quitar la foto actual
                            </label>
                            <?php endif; ?>
                        </div>
                        <a href="#" data-tienda="cliente/inicio.php?temporada=<?php echo $clave; ?>"
                           class="abrir-tienda mt-auto self-start inline-flex items-center gap-1 text-sm font-bold text-primary hover:underline">
                            <span class="material-symbols-outlined text-lg">visibility</span> Vista previa en la tienda
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="text-xs text-on-surface-variant -mt-2">La vista previa abre la tienda con ese diseño solo en esa pestaña; no cambia lo que ven los clientes. Para usarlo, elija el modo y pulse <b>Guardar</b>.</p>

        <button type="submit" name="btnguardar_temporada" value="1" class="self-start flex items-center gap-1 bg-primary text-on-primary px-5 py-2.5 rounded-lg text-sm font-bold hover:bg-surface-tint transition-colors">
            <span class="material-symbols-outlined text-lg">save</span> Guardar
        </button>
    </form>
<script>
// La tienda se abre en otra pestaña como la ve un visitante: sin el "s=" de la sesion del panel (que el sistema agrega
// a los enlaces normales; sin "noreferrer" la tienda lo tomaria de la pagina de origen y devolveria al personal al panel).
document.querySelectorAll('.abrir-tienda').forEach(function (a) {
    a.addEventListener('click', function (e) { e.preventDefault(); window.open(a.getAttribute('data-tienda'), '_blank', 'noopener,noreferrer'); });
});
</script>
<?php require_once "layout_bottom.php"; ?>
