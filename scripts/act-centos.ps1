Param(
  [Parameter(ValueFromRemainingArguments = $true)]
  [string[]]$ActArgs
)

$ErrorActionPreference = "Stop"
$ImageName = "local/act-rocky9-node25:latest"

docker image inspect $ImageName *> $null
if ($LASTEXITCODE -ne 0) {
  Write-Host "Image $ImageName not found. Building it first..."
  & "$PSScriptRoot/setup-act-centos.ps1"
}

Write-Host "Running act with CentOS image mapping from .actrc"
act @ActArgs
if ($LASTEXITCODE -ne 0) {
  throw "act failed (exit code: $LASTEXITCODE)"
}
