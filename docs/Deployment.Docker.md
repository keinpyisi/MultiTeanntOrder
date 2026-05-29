# Docker Environment Installation for Laravel Application
# Laravel アプリケーションの Docker 環境構築ガイド

This guide will help you set up and manage your Laravel application using Docker.
このガイドでは、Docker を使用して Laravel アプリケーションをセットアップおよび管理する方法を説明します。

---

## 💻 Local/Development Environment
## 💻 ローカル/開発環境

### 1. Build and Start the Containers
### 1. 開発環境の構築と起動

```bash
docker compose -f f_order_docker/docker-compose.yml up -d --build
```

### 2. Access the Application Container
### 2. アプリケーションコンテナへのアクセス

```bash
docker exec -it f_order_app bash
```

### 3. Stop and Remove Containers (and Volumes)
### 3. コンテナの停止と削除（ボリュームも含む）

```bash
# Stop and remove containers / コンテナの停止と削除
docker compose -f f_order_docker/docker-compose.yml down

# Remove volumes as well / ボリュームも削除する場合
docker compose -f f_order_docker/docker-compose.yml down -v
```

---

## ⚙️ Project Specific Configuration
## ⚙️ プロジェクト固有の設定

### Container Names / コンテナ名
- **App**: `f_order_app` (Port 8069, 8070)
- **DB**: `f_order_db` (Postgres 17, Port 5432)
- **Redis**: `f_order_redis`
- **pgAdmin**: `f_order_pgadmin` (Port 8068)

### Ports / ポート
- **HTTP**: [http://localhost:8069](http://localhost:8069)
- **HTTPS**: [https://localhost:8070](https://localhost:8070)
- **pgAdmin**: [http://localhost:8068](http://localhost:8068)
  - **Email**: `admin@ascon.co.jp`
  - **Password**: `asconascon`

---

## 🛠 Troubleshooting
## 🛠 トラブルシューティング

### If the application doesn't start correctly / アプリケーションが正しく起動しない場合
Check the logs of the app container:
アプリケーションコンテナのログを確認します：

```bash
docker logs f_order_app
```

### Rebuild without cache / キャッシュなしで再構成
If you've made changes to the Dockerfile:
Dockerfile を変更した場合はキャッシュなしで再起動します：

```bash
docker compose -f f_order_docker/docker-compose.yml build --no-cache
docker compose -f f_order_docker/docker-compose.yml up -d
```
