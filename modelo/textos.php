<?php
// modelo/textos.php
// Textos para mostrar valores internos de la base en palabras correctas (con tildes).

/** "Preparacion" (asi se guarda el estado del envio) -> "Preparación". El resto de estados se muestra igual. */
function texto_estado(?string $estado): string {
    return ['Preparacion' => 'Preparación'][(string)$estado] ?? (string)$estado;
}
