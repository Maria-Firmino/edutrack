param(
    [Parameter(Mandatory=$true)][string]$PhpDirectory,
    [Parameter(Mandatory=$true)][string]$MySqlDirectory,
    [Parameter(Mandatory=$true)][string]$ApacheDirectory,
    [Parameter(Mandatory=$true)][string]$RuntimeDirectory,
    [int]$DatabasePort = 3307,
    [int]$HttpPort = 8080
)
$ErrorActionPreference = 'Stop'
$projectDirectory = Split-Path -Parent $PSScriptRoot
$runtimePath = [IO.Path]::GetFullPath($RuntimeDirectory)
$tempRoot = [IO.Path]::GetFullPath([IO.Path]::GetTempPath()).TrimEnd('\') + '\'
if (!$runtimePath.StartsWith($tempRoot,[StringComparison]::OrdinalIgnoreCase)) { throw 'RuntimeDirectory deve estar dentro do TEMP.' }
if (Test-Path -LiteralPath $runtimePath) { throw 'Use um RuntimeDirectory novo. Este script não altera bancos existentes.' }
if (Test-Path -LiteralPath (Join-Path $projectDirectory 'config/local.php')) { throw 'Já existe config/local.php. Preserve sua configuração e consulte o README para iniciar manualmente.' }
New-Item -ItemType Directory -Path $runtimePath | Out-Null
Set-Content -LiteralPath (Join-Path $runtimePath 'edutrack-runtime.marker') -Value $projectDirectory
$phpPath = (Resolve-Path -LiteralPath $PhpDirectory).Path -replace '\\','/'
$mysqlPath = (Resolve-Path -LiteralPath $MySqlDirectory).Path -replace '\\','/'
$apachePath = (Resolve-Path -LiteralPath $ApacheDirectory).Path -replace '\\','/'
$runtime = $runtimePath -replace '\\','/'
$public = (Join-Path $projectDirectory 'public') -replace '\\','/'
New-Item -ItemType Directory -Path (Join-Path $runtimePath 'sessions') | Out-Null
@(
    "extension_dir=`"$phpPath/ext`"",
    'extension=pdo_mysql', 'extension=openssl', 'extension=mbstring',
    'date.timezone=America/Sao_Paulo', 'display_errors=Off', 'log_errors=On',
    "session.save_path=`"$runtime/sessions`"", "error_log=`"$runtime/php-error.log`""
) | Set-Content -Encoding ASCII -LiteralPath (Join-Path $runtimePath 'php.ini')
@(
    '[mysqld]', "basedir=$mysqlPath", "datadir=$runtime/data", 'bind-address=127.0.0.1',
    "port=$DatabasePort", 'mysqlx=0', 'innodb_buffer_pool_size=64M', 'max_connections=15',
    'performance_schema=OFF', "log-error=$runtime/mysql-error.log", "pid-file=$runtime/mysql.pid"
) | Set-Content -Encoding ASCII -LiteralPath (Join-Path $runtimePath 'mysql.ini')
& "$mysqlPath/bin/mysqld.exe" "--defaults-file=$runtime/mysql.ini" --initialize-insecure
if ($LASTEXITCODE -ne 0) { throw 'Falha ao inicializar o MySQL. Consulte os logs no runtime.' }
$mysqlProcess = Start-Process -FilePath "$mysqlPath/bin/mysqld.exe" -ArgumentList "--defaults-file=`"$runtime/mysql.ini`"" -WindowStyle Hidden -PassThru
Set-Content -LiteralPath (Join-Path $runtimePath 'mysql-process.id') -Value $mysqlProcess.Id
$ready = $false
for ($attempt=0; $attempt -lt 40; $attempt++) {
    $connection = New-Object Net.Sockets.TcpClient
    try { $connection.Connect('127.0.0.1',$DatabasePort); $ready=$true; break } catch { Start-Sleep -Milliseconds 500 } finally { $connection.Dispose() }
}
if (!$ready) { throw 'MySQL não respondeu no prazo. Consulte o runtime.' }
& "$phpPath/php.exe" -c "$runtime/php.ini" (Join-Path $PSScriptRoot 'configure-dev.php') --temporary $DatabasePort $runtimePath $HttpPort
if ($LASTEXITCODE -ne 0) { throw 'Falha na configuração do banco.' }
& "$phpPath/php.exe" -c "$runtime/php.ini" (Join-Path $PSScriptRoot 'init.php') --demo
if ($LASTEXITCODE -ne 0) { throw 'Falha na criação dos dados fictícios.' }
@(
    "ServerRoot `"$apachePath`"", "Listen 127.0.0.1:$HttpPort", "ServerName 127.0.0.1:$HttpPort",
    'LoadModule authz_core_module modules/mod_authz_core.so',
    'LoadModule authz_host_module modules/mod_authz_host.so',
    'LoadModule dir_module modules/mod_dir.so',
    'LoadModule mime_module modules/mod_mime.so',
    "LoadModule php_module `"$phpPath/php8apache2_4.dll`"", "PHPIniDir `"$runtime`"",
    "DocumentRoot `"$public`"", "<Directory `"$public`">", 'Require local', 'AllowOverride None', 'Options -Indexes', 'DirectoryIndex index.php', '</Directory>',
    '<FilesMatch "\.php$">', 'SetHandler application/x-httpd-php', '</FilesMatch>',
    "TypesConfig `"$apachePath/conf/mime.types`"", "ErrorLog `"$runtime/apache-error.log`"", "PidFile `"$runtime/apache.pid`"", 'ThreadsPerChild 16'
) | Set-Content -Encoding ASCII -LiteralPath (Join-Path $runtimePath 'httpd.conf')
& "$apachePath/bin/httpd.exe" -f "$runtime/httpd.conf" -t
if ($LASTEXITCODE -ne 0) { throw 'Configuração Apache inválida.' }
$apacheProcess = Start-Process -FilePath "$apachePath/bin/httpd.exe" -ArgumentList "-f `"$runtime/httpd.conf`"" -WindowStyle Hidden -PassThru
Set-Content -LiteralPath (Join-Path $runtimePath 'apache-process.id') -Value $apacheProcess.Id
Write-Output "Ambiente iniciado em http://127.0.0.1:$HttpPort. Runtime: $runtimePath"
Write-Output 'Pare pelo script stop-portable.ps1. Não exclua o runtime com processos ativos.'
