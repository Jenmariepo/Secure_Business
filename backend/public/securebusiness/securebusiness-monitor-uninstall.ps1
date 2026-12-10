param([int]$AssetId = 0)

$ErrorActionPreference = 'Stop'
if ($AssetId -le 0 -and $PSCommandPath -match 'uninstall-(\d+)\.ps1$') {
    $AssetId = [int]$Matches[1]
}
if ($AssetId -le 0) {
    $AssetId = [int](Read-Host 'Escribe el ID del activo que quieres desinstalar')
}
if ($AssetId -le 0) { throw 'El ID del activo no es válido.' }

$answer = Read-Host "¿Apruebas detener y quitar el agente del activo $AssetId? Escribe S para continuar"
if ($answer -notmatch '^(?i:s|si|sí|y|yes)$') { Write-Host 'Desinstalación cancelada.'; exit 0 }

$taskName = "SecureBusiness Monitor - $AssetId"
Stop-ScheduledTask -TaskName $taskName -ErrorAction SilentlyContinue
Unregister-ScheduledTask -TaskName $taskName -Confirm:$false -ErrorAction SilentlyContinue
$installRoot = Join-Path $env:LOCALAPPDATA "SecureBusiness\Monitor\$AssetId"
if (Test-Path -LiteralPath $installRoot) { Remove-Item -LiteralPath $installRoot -Recurse -Force }
Write-Host "Agente $AssetId desinstalado del usuario actual."
