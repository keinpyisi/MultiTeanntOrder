# 1. Add port proxy (forward WSL2 1080 to Windows 1080)
netsh interface portproxy add v4tov4 listenport=1080 listenaddress=0.0.0.0 connectport=1080 connectaddress=172.26.67.100

# 2. Verify it's added
netsh interface portproxy show all

# Docker Desktop proxy
No proxy

# Containers proxy
No proxy

docker build -f .github/act/Dockerfile.centos -t f-order-act:centos .

act workflow_dispatch -W .github/workflows/develop_deploy.yml -j deploy_stage -P ubuntu-latest=f-order-act:centos --secret-file .github/workflows/.secrets --input use_proxy=true --input ref=develop

act workflow_dispatch -W .github/workflows/deploy.yml -j deploy_main -P ubuntu-latest=f-order-act:centos --secret-file .github/workflows/.secrets.prod --input use_proxy=true --input ref=main

docker compose --profile sync run --rm  app-code-sync