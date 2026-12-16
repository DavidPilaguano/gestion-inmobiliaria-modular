param(
    [string]$BaseUrl = 'http://localhost:8080',
    [System.Management.Automation.PSCredential]$Credential
)
$ErrorActionPreference = 'Stop'
$BaseUrl = $BaseUrl.TrimEnd('/')
$session = [Microsoft.PowerShell.Commands.WebRequestSession]::new()
function Check([string]$Path, [int]$Expected) {
    $response = Invoke-WebRequest "$BaseUrl$Path" -WebSession $session -SkipHttpErrorCheck
    if ([int]$response.StatusCode -ne $Expected) {
        throw "$Path : HTTP $($response.StatusCode), esperado $Expected"
    }
    Write-Host "OK $Path ($Expected)"
    return $response
}
$null = Check '/' 200
$null = Check '/health' 200
foreach ($path in @('/.env', '/server/config/database.php', '/server/storage/data/usuarios.json', '/server/utils/crear_administrador.php')) {
    $null = Check $path 404
}
$first = (Check '/server/auth/verificar_sesion.php' 200).Content | ConvertFrom-Json
$second = (Check '/server/auth/verificar_sesion.php' 200).Content | ConvertFrom-Json
if (!$first.data.csrf_token -or $first.data.csrf_token -ne $second.data.csrf_token) {
    throw 'La sesi�n an�nima o su token CSRF no persisten.'
}
$expected = 401
if ($Credential) {
    $body = @{email=$Credential.UserName; password=$Credential.GetNetworkCredential().Password} | ConvertTo-Json -Compress
    $login = Invoke-RestMethod "$BaseUrl/server/auth/login.php" -Method Post -WebSession $session -ContentType 'application/json' -Headers @{'X-CSRF-Token'=$second.data.csrf_token} -Body $body
    if (!$login.success) { throw 'No se pudo iniciar sesi�n.' }
    $expected = 200
}
foreach ($module in @('propiedades','contratos','inventario','movimientos','dashboard')) {
    # These controllers require propiedad_id after validating the session.
    $moduleExpected = $expected
    if ($Credential -and $module -in @('inventario', 'movimientos')) { $moduleExpected = 400 }
    $response = Check "/server/api/$module.php" $moduleExpected
    if ($response.Headers['Content-Type'] -notmatch 'application/json') { throw "Respuesta no JSON: $module" }
    $payload = $response.Content | ConvertFrom-Json
    if ($Credential -and $moduleExpected -eq 200 -and !$payload.success) { throw "Error de aplicaci�n: $module" }
}
if ($Credential) {
    $null = Invoke-RestMethod "$BaseUrl/server/auth/logout.php" -Method Post -WebSession $session -Headers @{'X-CSRF-Token'=$login.data.csrf_token}
    $null = Check '/server/api/dashboard.php' 401
}
Write-Host 'Verificaci�n terminada.'
