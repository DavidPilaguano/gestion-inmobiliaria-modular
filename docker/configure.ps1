$ErrorActionPreference = 'Stop'
$root = Split-Path $PSScriptRoot -Parent
$directory = Join-Path $root '.secrets'
New-Item -ItemType Directory -Path $directory -Force | Out-Null
foreach ($name in @('auth','propiedades','contratos','inventario','movimientos','dashboard','finanzas','internal_token')) {
    $path = Join-Path $directory "$name.txt"
    if (!(Test-Path -LiteralPath $path)) {
        $bytes = [System.Security.Cryptography.RandomNumberGenerator]::GetBytes(32)
        [System.IO.File]::WriteAllText($path, [Convert]::ToHexString($bytes).ToLowerInvariant())
    }
}
Write-Host 'Secretos locales listos. Los existentes se han conservado.'
