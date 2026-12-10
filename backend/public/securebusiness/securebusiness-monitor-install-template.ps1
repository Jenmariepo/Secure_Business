# Instalador SecureBusiness: el usuario actual aprueba antes de cualquier cambio.
$ApiBase = __API_BASE__
$AgentUrl = __AGENT_URL__
$AssetId = __ASSET_ID__
$PlainToken = __TOKEN__

$ErrorActionPreference = 'Stop'
$apiUri = [Uri]$ApiBase
if ($apiUri.Scheme -ne 'https' -and $apiUri.Host -notin @('localhost', '127.0.0.1', '::1')) {
    throw 'Instalación detenida: se requiere HTTPS fuera de localhost.'
}

$answer = Read-Host "¿Apruebas instalar el monitor para el activo $AssetId y ejecutarlo ahora? Escribe S para continuar"
if ($answer -notmatch '^(?i:s|si|sí|y|yes)$') {
    Write-Host 'Instalación cancelada; no se modificó el equipo.'
    exit 0
}

try {
    $installRoot = Join-Path $env:LOCALAPPDATA "SecureBusiness\Monitor\$AssetId"
    New-Item -ItemType Directory -Path $installRoot -Force | Out-Null
    $agentPath = Join-Path $installRoot 'securebusiness-monitor.ps1'
    $configPath = Join-Path $installRoot 'config.json'

    Invoke-WebRequest -Uri $AgentUrl -OutFile $agentPath -UseBasicParsing -TimeoutSec 30
    $protectedToken = ConvertFrom-SecureString (ConvertTo-SecureString $PlainToken -AsPlainText -Force)
    [PSCustomObject]@{ ApiBase = $ApiBase; ProtectedToken = $protectedToken } |
        ConvertTo-Json | Set-Content -LiteralPath $configPath -Encoding UTF8

    $taskName = "SecureBusiness Monitor - $AssetId"
    $userId = [System.Security.Principal.WindowsIdentity]::GetCurrent().Name
    $powerShellExe = Join-Path $PSHOME 'powershell.exe'
    $arguments = '-NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -File "' + $agentPath + '"'
    $action = New-ScheduledTaskAction -Execute $powerShellExe -Argument $arguments
    $trigger = New-ScheduledTaskTrigger -AtLogOn -User $userId
    $principal = New-ScheduledTaskPrincipal -UserId $userId -LogonType Interactive -RunLevel Limited
    $settings = New-ScheduledTaskSettingsSet -StartWhenAvailable -ExecutionTimeLimit (New-TimeSpan -Days 365)
    Register-ScheduledTask -TaskName $taskName -Action $action -Trigger $trigger -Principal $principal -Settings $settings -Force | Out-Null
    Start-ScheduledTask -TaskName $taskName

    Write-Host "Monitor instalado para el usuario actual. Se iniciará ahora y al volver a iniciar sesión."
    Write-Host "Carpeta: $installRoot"
    Remove-Item -LiteralPath $PSCommandPath -Force -ErrorAction SilentlyContinue
} catch {
    Write-Error "No se pudo completar la instalación: $($_.Exception.Message)"
    Write-Host 'El archivo descargado contiene el token. Si la instalación falló, elimínalo y rota el token en SecureBusiness.'
    exit 1
}
