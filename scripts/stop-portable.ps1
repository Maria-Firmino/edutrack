param([Parameter(Mandatory=$true)][string]$RuntimeDirectory,[Parameter(Mandatory=$true)][string]$ApacheDirectory,[Parameter(Mandatory=$true)][string]$MySqlDirectory)
$ErrorActionPreference='Stop'
$runtimePath=[IO.Path]::GetFullPath($RuntimeDirectory)
$tempRoot=[IO.Path]::GetFullPath([IO.Path]::GetTempPath()).TrimEnd('\')+'\'
if (!$runtimePath.StartsWith($tempRoot,[StringComparison]::OrdinalIgnoreCase) -or !(Test-Path -LiteralPath (Join-Path $runtimePath 'edutrack-runtime.marker'))) { throw 'Runtime não reconhecido.' }
$apacheExecutable=(Resolve-Path -LiteralPath (Join-Path $ApacheDirectory 'bin/httpd.exe')).Path
$runtimeUnix=$runtimePath -replace '\\','/'
# No modo portátil, não há serviço Apache registrado para receber -k shutdown.
# Confira executável E configuração antes de encerrar pai e filhos desse runtime.
$apacheProcesses=Get-CimInstance Win32_Process -Filter "Name='httpd.exe'" | Where-Object {
    $_.ExecutablePath -eq $apacheExecutable -and (($_.CommandLine -replace '\\','/').Contains($runtimeUnix+'/httpd.conf'))
}
foreach($apacheProcess in $apacheProcesses) { Stop-Process -Id $apacheProcess.ProcessId -ErrorAction SilentlyContinue }
$adminFile=Join-Path $runtimePath 'mysql-admin.ini'
if (Test-Path -LiteralPath $adminFile) {
    & (Join-Path $MySqlDirectory 'bin/mysqladmin.exe') ('--defaults-extra-file=' + $adminFile) shutdown
    if ($LASTEXITCODE -ne 0) { throw 'MySQL não confirmou o encerramento. Preserve o runtime e consulte os logs.' }
} else { throw 'Credencial administrativa temporária ausente. Preserve o runtime e encerre somente o banco criado para esta tarefa.' }
Write-Output 'Solicitado encerramento dos processos. Confira os logs e preserve o runtime se quiser manter os dados.'
