Param(
  [string]$ImageName = "local/act-rocky9-node25:latest",
  [string]$DockerfilePath = ".github/act/Dockerfile.centos"
)

$ErrorActionPreference = "Stop"

Write-Host "Building act image: $ImageName"
docker build -t $ImageName -f $DockerfilePath .
if ($LASTEXITCODE -ne 0) {
  throw "Docker build failed (exit code: $LASTEXITCODE)"
}

Write-Host "Done. act will now use $ImageName via .actrc"
