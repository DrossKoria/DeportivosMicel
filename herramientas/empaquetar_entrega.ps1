# herramientas/empaquetar_entrega.ps1
# Crea un .zip del proyecto LISTO PARA ENTREGAR o compartir, SIN los archivos privados de esta instalacion:
#   .env (clave del correo y llaves de pago), storage/facturas (facturas de clientes), storage/logs,
#   storage/respaldos (copias completas de la base de datos) y la marca del cron.
# Uso (PowerShell, desde la carpeta del proyecto):
#   powershell -ExecutionPolicy Bypass -File herramientas\empaquetar_entrega.ps1
# Deja el zip en el Escritorio: DeportivosMicel_entrega_AAAA-MM-DD.zip

$ErrorActionPreference = 'Stop'
$raiz = Split-Path -Parent $PSScriptRoot
$nombre = 'DeportivosMicel'
$destino = Join-Path ([Environment]::GetFolderPath('Desktop')) ("DeportivosMicel_entrega_" + (Get-Date -Format 'yyyy-MM-dd') + '.zip')
$temporal = Join-Path $env:TEMP ("micel_entrega_" + [guid]::NewGuid().ToString('N'))
$copia = Join-Path $temporal $nombre

# Copia todo menos lo privado (robocopy: /XD carpetas, /XF archivos).
robocopy $raiz $copia /E /NFL /NDL /NJH /NJS /NP `
    /XD (Join-Path $raiz '.git') (Join-Path $raiz 'node_modules') `
    /XF '.env' '.ultima_verificacion_pagos_vencidos' | Out-Null

# Vacia las carpetas privadas pero deja su .htaccess / .gitkeep (el sistema las necesita).
foreach ($c in 'storage\facturas', 'storage\logs', 'storage\respaldos') {
    Get-ChildItem (Join-Path $copia $c) -File -Force -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -notin '.htaccess', '.gitkeep' } | Remove-Item -Force
}

if (Test-Path $destino) { Remove-Item $destino -Force }
Compress-Archive -Path $copia -DestinationPath $destino
Remove-Item $temporal -Recurse -Force
Write-Host "Listo: $destino"
Write-Host "Revisado: sin .env, sin facturas, sin registros y sin respaldos de la base de datos."
