param([switch]$Once)

$ErrorActionPreference = 'Stop'
$apiBase = $env:SECUREBUSINESS_API
$token = $env:SECUREBUSINESS_MONITOR_TOKEN
$configPath = Join-Path $PSScriptRoot 'config.json'

if (Test-Path -LiteralPath $configPath) {
    $savedConfig = Get-Content -LiteralPath $configPath -Raw | ConvertFrom-Json
    if ([string]::IsNullOrWhiteSpace($apiBase)) { $apiBase = $savedConfig.ApiBase }
    if ([string]::IsNullOrWhiteSpace($token) -and $savedConfig.ProtectedToken) {
        $protectedToken = ConvertTo-SecureString $savedConfig.ProtectedToken
        $tokenPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($protectedToken)
        try {
            $token = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($tokenPointer)
        } finally {
            [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($tokenPointer)
        }
    }
}
$interval = 30
if ($env:SECUREBUSINESS_MONITOR_INTERVAL) {
    $parsedInterval = 0
    if ([int]::TryParse($env:SECUREBUSINESS_MONITOR_INTERVAL, [ref]$parsedInterval)) {
        $interval = [Math]::Max(15, [Math]::Min(300, $parsedInterval))
    }
}

if ([string]::IsNullOrWhiteSpace($apiBase)) {
    throw 'Define SECUREBUSINESS_API antes de ejecutar el agente.'
}

if ([string]::IsNullOrWhiteSpace($token)) {
    $secureToken = Read-Host 'Pega el token del agente (entrada oculta)' -AsSecureString
    $tokenPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secureToken)
    try {
        $token = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($tokenPointer)
    } finally {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($tokenPointer)
    }
}

if ([string]::IsNullOrWhiteSpace($token)) {
    throw 'Se necesita el token para iniciar la monitorización.'
}

$apiUri = [Uri]$apiBase
if ($apiUri.Scheme -ne 'https' -and $apiUri.Host -notin @('localhost', '127.0.0.1', '::1')) {
    throw 'El agente exige HTTPS fuera del equipo local para proteger el token y las métricas.'
}

$endpoint = $apiBase.TrimEnd('/') + '/monitoring/heartbeat'
$headers = @{ Authorization = "Bearer $token"; Accept = 'application/json' }
$version = '1.0.0'
$logPath = Join-Path $PSScriptRoot 'agent.log'

function Write-MonitorLog([string]$message) {
    $line = "[$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')] $message"
    Add-Content -LiteralPath $logPath -Value $line -Encoding UTF8
    Write-Host $line
}

function Send-MonitorHeartbeat {
    $processors = @(Get-CimInstance Win32_Processor -ErrorAction Stop)
    $cpu = [Math]::Round(($processors | Measure-Object -Property LoadPercentage -Average).Average, 1)
    $os = Get-CimInstance Win32_OperatingSystem -ErrorAction Stop
    $totalMemory = [double]$os.TotalVisibleMemorySize
    $freeMemory = [double]$os.FreePhysicalMemory
    $memory = if ($totalMemory -gt 0) { [Math]::Round((1 - ($freeMemory / $totalMemory)) * 100, 1) } else { 0 }
    $systemDrive = Get-CimInstance Win32_LogicalDisk -Filter "DeviceID='$env:SystemDrive'" -ErrorAction Stop | Select-Object -First 1
    $disk = if ($systemDrive -and [double]$systemDrive.Size -gt 0) { [Math]::Round((1 - ([double]$systemDrive.FreeSpace / [double]$systemDrive.Size)) * 100, 1) } else { 0 }
    $uptime = [int][Math]::Max(0, ((Get-Date) - $os.LastBootUpTime).TotalSeconds)

    $payload = @{
        hostname = $env:COMPUTERNAME
        os = [string]$os.Caption
        cpu_percent = $cpu
        memory_percent = $memory
        disk_percent = $disk
        uptime_seconds = $uptime
        agent_version = $version
    } | ConvertTo-Json -Compress

    Invoke-RestMethod -Uri $endpoint -Method Post -Headers $headers -ContentType 'application/json' -Body $payload -TimeoutSec 15 | Out-Null
    Write-MonitorLog "Enviado: CPU $cpu%, memoria $memory%, disco $disk%."
}

do {
    try {
        Send-MonitorHeartbeat
    } catch {
        Write-MonitorLog "ERROR: No se pudo enviar el estado del equipo: $($_.Exception.Message)"
        if ($_.Exception.Response -and [int]$_.Exception.Response.StatusCode -eq 401) {
            Write-MonitorLog 'Token revocado; el agente se detiene.'
            exit 1
        }
    }
    if (-not $Once) { Start-Sleep -Seconds $interval }
} while (-not $Once)
