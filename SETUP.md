**Introduction**

以下では、Laravel マルチテナントプロジェクトのローカル環境構築から起動、リリース準備、そしてルートに適用すべきミドルウェアの名称と機能まで、より詳細かつ分かりやすく解説します。

---

## セットアップ

### 1. ライブラリのインストール

| 実行場所             | コマンド                       | 目的                                              | 効果                                        |
| ---------------- | -------------------------- | ----------------------------------------------- | ----------------------------------------- |
| プロジェクトのルートディレクトリ  ./src| `composer install`         | PHP パッケージ（Laravel 本体や依存パッケージ）を取得                | `vendor/` ディレクトリに必要なパッケージがインストールされる       |
| プロジェクトのルートディレクトリ ./src| `npm install`              | JavaScript や CSS のビルドツール群（Vite, Alpine.js 等）を取得 | `node_modules/` にフロントエンド依存ライブラリがインストールされる |
| プロジェクトのルートディレクトリ ./src| `composer update`          | PHP パッケージを最新版に更新                                | `composer.json` の制約内で最新バージョンにアップデート       |
| プロジェクトのルートディレクトリ ./src| `php artisan key:generate` | アプリケーション用の暗号化キーを生成                              | `.env.local` に `APP_KEY=base64:…` が書き込まれる |

> **備考**
>
> * Node.js v23 以上を推奨。インストール後、`npm update` で最新版にアップグレード可能です。
> * `composer update` はパッケージの大幅アップデート時や Laravel バージョンアップ後に実行してください。

---

### 2. DB の作成

| 実行場所             | 操作内容                            | 目的                 | 効果                         |
| ---------------- | ------------------------------- | ------------------ | -------------------------- |
| PostgreSQL コンソール | `CREATE DATABASE f_order_db;` | テナント共通スキーマ用 DB を作成 | Laravel が接続可能なデータベースが準備される |
| プロジェクトのルートディレクトリ | `.env.local` 内の DB 設定を編集        | アプリケーションと DB の接続設定 | 環境変数により DB への接続情報が反映される    |

```dotenv
DB_CONNECTION=pgsql
DB_HOST=localhost
DB_PORT=5432
DB_DATABASE=f_order_db
DB_USERNAME=f_order
DB_PASSWORD=f_order
```
**Introduction**

`.env` ファイルはアプリケーションの環境設定を保持する重要なファイルです。リポジトリに含まれているサンプルファイル（`.env.example`）をコピーして `.env` を作成し、各種キーや接続情報を記述する手順を詳しく解説します。

---

## 環境ファイルの作成

| 実行場所             | コマンド（Unix 系）           | コマンド（Windows CMD）        | 目的                             | 効果                                         |
| ---------------- | ---------------------- | ------------------------ | ------------------------------ | ------------------------------------------ |
| プロジェクトのルートディレクトリ | `cp .env.example .env` | `copy .env.example .env` | サンプルの環境設定ファイルをコピーして `.env` を作成 | `.env` ファイルが生成され、アプリケーションが読み込む設定ファイルが準備される |

### 手順

1. **プロジェクトのルートへ移動**

   ```bash
   cd /path/to/your/project
   ```
2. **サンプルファイルをコピー**

   * **Unix/Linux/macOS**:

     ```bash
     cp .env.example .env
     ```
   * **Windows (CMD)**:

     ```cmd
     copy .env.example .env
     ```
3. **`.env` の確認**
   エディタで開き、以下のようなセクションを自分の環境に合わせて編集します。

   ```dotenv
   APP_NAME=Laravel
   APP_ENV=local
   APP_KEY=          # 後で生成
   APP_DEBUG=true
   APP_URL=http://127.0.0.1:8000

   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=your_db_name
   DB_USERNAME=your_username
   DB_PASSWORD=your_password

   ADMIN_USERNAME=admin
   ADMIN_PASSWORD=secret
   ```
4. **アプリキーの生成**
   環境変数 `APP_KEY` にランダム文字列を設定します：

   ```bash
   php artisan key:generate
   ```

   成功すると `.env` 内の `APP_KEY` に値が自動反映されます。

---

**Conclusion**

この手順で `.env` を作成・編集し、アプリケーションに必要な環境設定を行うことができます。以降のマイグレーションやサーバ起動コマンドは、この `.env` の設定をもとに動作します。必ずプロジェクトのルートディレクトリで実行してください。

---
**Introduction**
以下では、Laravel マルチテナント環境で使用する 2 つのカスタム Artisan コマンド――`tenant:create-base-schema` と `setup:base-client`――の動作を詳細に解説します。各コマンドが何を行うのか、オプションの意味、内部でどの処理が走るのかを理解することで、トラブルシュートや応用実装が容易になります。

---

## 1. `tenant:create-base-schema` コマンド

### 概要

* **シグネチャ**: `php artisan tenant:create-base-schema {--fresh} {--seed} {--force}`
* **目的**:

  1. PostgreSQL 上に「共通管理用」スキーマ（デフォルト名：`common`）を作成
  2. `database/migrations/base` 配下のマイグレーションを実行
  3. 必要に応じてシーダーを走らせ、初期データを登録

### オプション

| オプション     | 意味                                        |
| --------- | ----------------------------------------- |
| `--fresh` | 既存のテーブルを全てドロップしてからマイグレーションを再実行            |
| `--seed`  | マイグレーション後に `BaseTenantDatabaseSeeder` を実行 |
| `--force` | 本番環境でも確認プロンプトなしで強制実行                      |

### 実行フロー

1. **環境チェック**

   * 本番環境 (`App::isProduction()`) かつ `--force` 未指定なら警告して終了
2. **スキーマの存在確認・作成**

   * `information_schema.schemata` をクエリし、`common` スキーマの有無をチェック
   * 存在しなければ `CREATE SCHEMA "common"`
3. **検索パス（search\_path）の設定**

   ```sql
   SET search_path TO "common", common;
   ```

   → 以降のマイグレーション／シーディングはこのスキーマ配下で実行
4. **マイグレーション実行**

   * `--fresh` 付き: `migrate:fresh --path=database/migrations/base`
   * それ以外: `migrate --path=database/migrations/base`
5. **シーディング**（`--seed` 指定時）

   * `db:seed --class=BaseTenantDatabaseSeeder`

---

## 2. `setup:base-client` コマンド

### 概要

* **シグネチャ**: `php artisan setup:base-client {--fresh} {--seed} {--force}`
* **目的**:

  1. 各テナントのビジネスロジック用スキーマ（デフォルト名：`base_client`）を作成
  2. `database/migrations/tenant` 配下のマイグレーションを実行
  3. 必要に応じてシーダーを走らせ、テナント初期データを登録

### オプション

| オプション     | 意味                                        |
| --------- | ----------------------------------------- |
| `--fresh` | 既存のテーブルを全てドロップしてからマイグレーションを再実行            |
| `--seed`  | マイグレーション後に `BaseClientDatabaseSeeder` を実行 |
| `--force` | 本番環境でも確認プロンプトなしで強制実行                      |

### 実行フロー

1. **環境チェック**

   * 本番環境かつ `--force` 未指定なら警告して終了
2. **スキーマの存在確認・作成**

   * `information_schema.schemata` をクエリし、`base_client` スキーマの有無をチェック
   * 存在しなければ `CREATE SCHEMA "base_client"`
3. **検索パス（search\_path）の設定**

   ```sql
   SET search_path TO "base_client", common;
   ```
4. **マイグレーション実行**

   * `--fresh` 付き: `migrate:fresh --path=database/migrations/tenant`
   * それ以外: `migrate --path=database/migrations/tenant`
5. **シーディング**（`--seed` 指定時）

   * `db:seed --class=BaseClientDatabaseSeeder`

---

## 3. 実行例

```bash
# 共通管理用スキーマ作成＋マイグレーション＋シーディング
php artisan tenant:create-base-schema --seed

# テナント用スキーマ作成＋マイグレーションのみ（既存テーブルは維持）
php artisan setup:base-client

# 強制リセット（本番含む）
php artisan tenant:create-base-schema --fresh --seed --force
php artisan setup:base-client --fresh --seed --force
```

---

**Conclusion**
上記の 2 つのコマンドは、マルチテナント環境で「共通管理用」スキーマと「テナント用」スキーマを分離し、独立してマイグレーション・シーディングを行う仕組みを提供します。オプションを理解し、実行順序を守ることで、安全かつ再現性のある環境構築が可能です。

---

**References**

* Laravel Artisan コマンド ガイド: [https://laravel.com/docs/artisan](https://laravel.com/docs/artisan)
* Laravel マイグレーション: [https://laravel.com/docs/migrations](https://laravel.com/docs/migrations)

**Introduction**

ここでは、Laravel マルチテナントプロジェクトをローカルで「開発できる状態」にするためのコマンド――`php artisan serve` と `npm run dev`――の詳細を解説します。どのディレクトリで実行すべきか、何をしているのか、実行後に何が起きるのかを明確にします。

---

## プロジェクトの起動

| 実行場所             | コマンド                | 目的                                | 効果                                                                            |
| ---------------- | ------------------- | --------------------------------- | ----------------------------------------------------------------------------- |
| プロジェクトのルートディレクトリ | `php artisan serve` | Laravel 内蔵の開発用サーバーを起動             | - `http://127.0.0.1:8000` でアプリにアクセス可能になる<br>- PHP リクエストを処理し、ルート定義やコントローラを実行する |
| プロジェクトのルートディレクトリ | `npm run dev`       | Vite を用いたフロントエンド資産（JS/CSS）のビルド＆監視 | - `resources/` 内のファイル変更を検知して自動再ビルド<br>- ブラウザのライブリロードが有効化され、即時に反映される           |

### `php artisan serve` の詳細

* **実行ディレクトリ**：プロジェクトのルート（`artisan` ファイルがある場所）
* **内部処理**：

  1. PHP の組み込みサーバー（`php -S`）を起動
  2. リクエストを `public/index.php` にルーティング
  3. Laravel の HTTP カーネルを通じてコントローラを実行
* **動作確認**：ブラウザで `http://127.0.0.1:8000` を開くと、最新のバックエンド実装を確認できる

### `npm run dev` の詳細

* **実行ディレクトリ**：プロジェクトのルート（`package.json` がある場所）
* **スクリプト内容**（`package.json` 内）：

  ```json
  {
    "scripts": {
      "dev": "vite"
    }
  }
  ```
* **内部処理**：

  1. Vite サーバーを立ち上げ（`localhost:5173` など）
  2. `resources/js` や `resources/css` の変更をリアルタイム監視
  3. モジュールバンドルとホットリロードを提供
* **動作確認**：ブラウザで開発用アドレス（デフォルト `http://localhost:5173`）にアクセスすると、最新のフロントエンド画面が表示される

---

**Conclusion**

`php artisan serve` と `npm run dev` を同時に動かすことで、バックエンドとフロントエンドの両面からリアルタイムにアプリを確認・修正できます。これにより開発効率が飛躍的に向上しますので、必ずプロジェクトのルートディレクトリで実行してください。

---

**References**

* Laravel 開発サーバー: [https://laravel.com/docs/10.x/structure#the-public-directory](https://laravel.com/docs/10.x/structure#the-public-directory)
* Vite ドキュメント: [https://vitejs.dev/guide/](https://vitejs.dev/guide/)


---

## Automatic Startup and Monitoring of Queue Workers per Tenant Schema

### Overview

In a Laravel multi-tenant environment, each tenant schema requires its own dedicated queue worker to process jobs independently. To automate and stabilize this, we provide a custom Artisan command:

```bash
php artisan tenant:queue:work:all
```

This command performs the following tasks:

* Starts queue workers for all tenant schemas listed in `queue.json`
* Continuously monitors all running workers and restarts any that stop unexpectedly
* Detects newly added tenants at runtime and launches workers for them automatically
* Performs a rolling restart of all workers every hour to maintain stability and clear memory leaks

### How to Run

Simply execute the command in your project root:

```bash
php artisan tenant:queue:work:all
```

### Key Features Summary

| Feature                     | Description                                                                      |
| --------------------------- | -------------------------------------------------------------------------------- |
| Initial Worker Startup      | Launches queue workers for every tenant domain and schema listed in `queue.json` |
| Failure Detection & Restart | Checks every 5 seconds and restarts any stopped worker immediately               |
| Dynamic Tenant Detection    | Periodically reloads `queue.json` to detect new tenants and starts their workers |
| Periodic Rotation           | Gracefully restarts all workers every hour to ensure stable operation            |

### Brief Code Overview

* The `handle()` method manages the lifecycle of the worker processes and performs the monitoring loop
* `startTenantWorker()` launches an individual tenant worker as a Symfony Process asynchronously
* `buildTenantProcess()` constructs the Artisan queue worker command with the target tenant schema
* Worker PIDs and status are saved to `settings/tenant-worker-pids.json` for operational monitoring


---

### Important Notes

* The `queue.json` file should contain accurate tenant domain and database/schema information and be kept up to date.
* This command runs an infinite loop and should be managed by a process supervisor like Supervisor or systemd for production reliability.
* Ensure your `tenant:queue:work {database}` Artisan command properly switches schemas and processes jobs for the specified tenant.

---
Got it! Here’s a concise **crontab setup** snippet and explanation to run your Laravel multi-tenant queue worker monitor command (`tenant:queue:work:all`) using cron:

---

## Crontab Setup for Laravel Multi-Tenant Queue Worker Monitor

Since the `tenant:queue:work:all` command runs indefinitely to monitor and restart workers, you typically **manage it with a process supervisor** (like Supervisor or systemd). However, if you want to **ensure it restarts automatically after reboot or failure** via cron, you can add a cron entry like this:

```cron
# Run the queue worker monitor at system reboot and every 5 minutes as a fallback
@reboot cd /var/www/html && php artisan tenant:queue:work:all >> storage/logs/tenant-queue-monitor.log 2>&1 &
*/5 * * * * pgrep -f "artisan tenant:queue:work:all" > /dev/null || cd /var/www/html && php artisan tenant:queue:work:all >> storage/logs/tenant-queue-monitor.log 2>&1 &
```

### Explanation

* `@reboot` runs the command once when the server boots
* The 5-minute interval line checks if the command is running (`pgrep`), and if not, starts it again
* Output (stdout and stderr) is appended to `storage/logs/tenant-queue-monitor.log` for troubleshooting
* The `&` runs the command in the background so cron doesn’t block
* Replace `/var/www/html` with your actual Laravel project root

---

### Important

* For production environments, **using Supervisor or systemd is strongly recommended** for robust process management
* Cron fallback like above is a simple safety net but not a replacement for a proper process manager

---

### What does `pgrep -f` do?

* **`pgrep`**: searches for processes by name or other attributes and returns their process IDs (PIDs).
* **`-f` option**: tells `pgrep` to search the **full command line** (not just the executable name).

---

### Why use `pgrep -f "artisan tenant:queue:work:all"`?

Your Laravel queue worker command is run like this:

```bash
php artisan tenant:queue:work:all
```

* Without `-f`, `pgrep artisan` might find any process named exactly `artisan` (or miss the process if the executable is `php`)
* With `-f`, it looks at the **entire command line string**, so it can match the full command including arguments: `artisan tenant:queue:work:all`
* This ensures you detect if your specific Laravel command is already running

---

### Summary

* `pgrep -f "artisan tenant:queue:work:all"` returns the PID(s) of any process running that exact command
* If no such process exists, it returns nothing (exit code != 0), so in the cron script you can detect "not running" and start the command again

---

If you want, I can help you write a safer or more specific process check script too!

