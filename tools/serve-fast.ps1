param([int]$Port = 8000, [string]$Php = '')
$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
if (-not $Php) { $Php = (Get-Command php.exe -ErrorAction Stop).Source }
$phpPath = (Resolve-Path -LiteralPath $Php).Path
$phpFolder = Split-Path -Parent $phpPath
$opcacheDll = Join-Path $phpFolder 'ext/php_opcache.dll'
$arguments = @('-d', 'variables_order=EGPCS')
$alreadyLoaded = & $phpPath -r "echo extension_loaded('Zend OPcache') ? 1 : 0;"
if ($alreadyLoaded -ne '1' -and (Test-Path -LiteralPath $opcacheDll)) {
    $arguments += @('-d', "zend_extension=$opcacheDll")
}
$arguments += @('-d', 'opcache.enable_cli=1', '-d', 'opcache.validate_timestamps=1', '-d', 'opcache.revalidate_freq=0', '-d', 'opcache.memory_consumption=128')
$arguments += @('-S', "127.0.0.1:$Port", '-t', (Join-Path $projectRoot 'public'), (Join-Path $projectRoot 'server.php'))
Push-Location -LiteralPath $projectRoot
try { & $phpPath @arguments } finally { Pop-Location }
