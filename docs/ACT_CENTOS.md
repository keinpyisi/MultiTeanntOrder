# Run `act` with local CentOS image

This project includes automatic mapping in `.actrc`:

- `ubuntu-latest` -> `local/act-rocky9-node25:latest`

## First-time setup

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\setup-act-centos.ps1
```

## Run workflow with auto-build fallback

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\act-centos.ps1 -j deploy_stage --secret-file .github/workflows/.secrets --input use_proxy=true --input ref=develop


powershell -ExecutionPolicy Bypass -File .\scripts\act-centos.ps1 -j deploy_main --secret-file .github/workflows/.secrets --input use_proxy=true --input ref=main
```

You can also run `act ...` directly after setup, because `.actrc` already maps the image.
