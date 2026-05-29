<?php

use App\Models\Tenant\Back\Cart;
use App\Models\Tenant\Back\CartTenantDefine;
use App\Models\Tenant\Back\Delivery;
use App\Models\Tenant\Back\DeliveryTime;
use App\Models\Tenant\Back\Dept;
use App\Models\Tenant\Back\DynamicForm;
use App\Models\Tenant\Back\DynamicFormMain;
use App\Models\Tenant\Back\NotificationPattern;
use App\Models\Tenant\Back\OrderHasProduct;
use App\Models\Tenant\Back\OrderProductDefine;
use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\Status;
use App\Models\Tenant\Back\Supplier;
use App\Models\Tenant\Back\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        //
        Schema::create('batch_log', function (Blueprint $table) {
            $table->id('log_id')->comment('ログID');
            $table->integer('data_id')->nullable()->comment('対象ログID');
            $table->string('log_type')->nullable()->comment('ログ種類')->index();
            $table->string('message')->nullable()->comment('ログ内容');
            $table->string('target_table')->nullable()->comment('ログ対象テーブル');
            $table->foreignIdFor(User::class)->comment('作成ユーザーID');
            $table->boolean('mark_flag')->default(false)->nullable()->comment('マークフラグ');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE batch_log IS 'マスタ_ログ管理'");

        Schema::table('users', function (Blueprint $table) {
            //
            $table->timestamp('last_login_at')->default(DB::raw('CURRENT_TIMESTAMP'))->comment('最近ログイン日時');
            $table->unsignedTinyInteger('failed_logins')->default(0)->comment('ログイン失敗数');
            $table->timestamp('locked_until')->nullable()->comment('いつまでログインできない');
        });

        Schema::create('tenant_login_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->comment('ログインID'); // Adjust table if needed
            $table->string('ip_address')->nullable()->comment('ログインされたIP');
            $table->string('user_agent')->nullable()->comment('ログインされたユーザーエージェント');
            $table->timestamp('logged_in_at')->default(DB::raw('CURRENT_TIMESTAMP'))->comment('いつログインした');
            $table->timestamps();
        });

        Schema::create('users_has_dept', function (Blueprint $table) {
            $table->id('dept_user_id');
            $table->foreignIdFor(User::class, 'user_id')->nullable()->comment('ユーザーID');
            $table->foreignIdFor(Dept::class, 'dept_id')->nullable()->comment('部門ID');
            $table->timestamps();
        });
        Schema::table('delivery', function (Blueprint $table) {
            //
            $table->string('method')->nullable()->comment('HTTPメソッド');
        });
        Schema::create('products_has_dept', function (Blueprint $table) {
            $table->id('dept_products_id');
            $table->foreignIdFor(Product::class, 'product_id')->nullable()->comment('商品ID');
            $table->foreignIdFor(Dept::class, 'dept_id')->nullable()->comment('部門ID');
            $table->timestamps();
        });
        Schema::table('product', function (Blueprint $table) {
            //
            $table->string('description')->nullable()->comment('商品説明');
        });

        Schema::create('cart_tenant_define', function (Blueprint $table) {
            $table->id('cart_tenant_define_id')->comment('ID');
            $table->foreignIdFor(Cart::class)->comment('カートID');
            for ($count = 1; $count <= CartTenantDefine::total_items; $count++) {
                $table
                    ->string('item_'.$count)
                    ->nullable()
                    ->comment('任意項目'.$count);
            }
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE cart_tenant_define IS '発注テナント固有情報'");

        Schema::table('image', function (Blueprint $table) {
            //
            $table->string('main_img')->nullable()->comment('商品メイン画像');
        });

        Schema::table('order_has_product', function (Blueprint $table) {
            //
            $table->date('delivery_date')->nullable()->comment('納品希望日');
            $table->integer('quantity')->nullable()->comment('納品数');
        });

        Schema::table('order', function (Blueprint $table) {
            //
            $table->text('remarks')->nullable()->comment('備考');
        });

        Schema::table('order_has_approve', function (Blueprint $table) {
            //
            $table->foreignIdFor(Status::class)->nullable()->comment('注文受付状態ID');
        });
        Schema::table('order_has_approve', function (Blueprint $table) {
            //
            $table->foreignIdFor(Supplier::class)->nullable()->comment('業者ID');
        });
        Schema::table('store', function (Blueprint $table) {
            //
            $table->integer('used_monthly_price')->default(0)->comment('月間使った予算');
        });
        Schema::create('recent_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(User::class)->nullable()->comment('作成ユーザーID');
            $table->string('type')->nullable();
            $table->text('message');
            $table->json('meta')->nullable();
            $table->timestamps();
        });
        Schema::table('order_has_approve', function (Blueprint $table) {
            //
            $table->text('remarks')->nullable();
        });
        Schema::table('order_has_product', function (Blueprint $table) {
            //
            $table->boolean('supplier_confirmed')->default(0)->comment('業者承認済');
            $table->foreignIdFor(Status::class)->nullable()->comment('ステータスID');
            $table->date('confirmed_delivery_date')->nullable()->comment('業者納品日');
        });
        Schema::table('order_has_store', function (Blueprint $table) {
            //
            $table->boolean('store_delivery')->default(0)->comment('店舗に納品しますか');
        });
        Schema::create('tenant_notifications', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable()->index(); // null = tenant-wide
            $t->string('type', 50)->nullable(); // info|warning|error|success
            $t->string('title', 255)->nullable();
            $t->text('message');
            $t->json('meta')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();

            $t->index(['user_id', 'id']);
        });

        // Optional: if using Postgres, create a partial index for NULL user rows via DB::statement(...)
        DB::statement('CREATE INDEX tn_user_null_idx ON tenant_notifications (id) WHERE user_id IS NULL');

        Schema::create('tenant_notification_reads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('notification_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamp('read_at')->useCurrent();

            $table->unique(['notification_id', 'user_id'], 'uniq_notification_user');
            $table->index('user_id');

            $table->foreign('notification_id')->references('id')->on('tenant_notifications')->onDelete('cascade');
        });

        Schema::table('users', function (Blueprint $table) {
            //
            $table->integer('update_user_id')->default(0)->comment('更新ユーザーID');
        });

        Schema::table('invoice', function (Blueprint $table) {
            //
            $table->foreignIdFor(Supplier::class)->nullable()->comment('業者ID');
            $table->foreignIdFor(Delivery::class)->nullable()->change()->comment('配送業者ID');
        });
        Schema::create('invoice_tokens', function (Blueprint $t) {
            $t->id();
            $t->string('code', 64)->unique()->comment('バーコード22-char'); // your 22-char barcode (room for future)
            $t->string('token_hash', 64)->index()->comment('sha256(token)'); // sha256(token) for diagnostics
            $t->text('token_encrypted')->comment('Crypt::encryptString($token)'); // Crypt::encryptString($token)
            $t->string('order_no')->index()->comment('発注番号');
            $t->timestamp('used_at')->nullable()->comment('確認されて時');
            $t->timestamps();
        });
        Schema::create('download_cart', function (Blueprint $table) {
            //
            $table->id('download_cart_id')->comment('ダウンロードカートID');
            $table->foreignIdFor(User::class)->comment('ログインユーザーID');
            $table->foreignIdFor(Product::class)->comment('商品ID');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });

        Schema::create('product_has_prices', function (Blueprint $table) {
            $table->foreignIdFor(Product::class)->comment('商品ID');
            $table->integer('price')->default(1)->comment('価格');
            $table->integer('max_day')->default(0)->comment('レンタル期間'); // 0 は　普通

            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE product_has_prices IS '商品価格'");
        //
        Schema::table('category', function (Blueprint $table) {
            //
            $table->string('category_type')->nullable()->comment('カテゴリータイプ');
        });

        Schema::table('order', function (Blueprint $table) {
            //
            $table->integer('estimate_product_cost')->default(0)->comment('商品合計');
            $table->integer('total_product_cost')->default(0)->comment('概算商品');
        });
        Schema::table('order_has_product', function (Blueprint $table) {
            //
            $table->integer('price')->default(1)->comment('商品価格');
        });
        Schema::table('product_has_prices', function (Blueprint $table) {
            //
            $table->id('product_price_id')->comment('商品価格ID');
        });
        Schema::table('order', function (Blueprint $table) {
            //
            $table->integer('total_tax')->default(0)->comment('消費税');
        });
        Schema::table('users', function (Blueprint $table) {
            //
            $table->string('sso_token_hash', 64)->nullable()->unique()->index();
            $table->timestampTz('sso_token_used_at')->nullable()->index();
        });
        Schema::table('tenant_login_histories', function (Blueprint $table) {
            //
            $table->string('system_name')->nullable()->comment('システム名');
            $table->string('sso_accessed_time')->nullable()->comment('SSOからアクセス時間');
        });

        $schema = DB::scalar('select current_schema()');

        // 1) Ensure columns exist and are timestamptz(3) (millisecond precision), nullable.
        //    We use a DO block so it's idempotent and schema-safe.
        DB::unprepared("
        DO $$
        DECLARE sch text := current_schema();
        BEGIN
          -- created_at
          IF NOT EXISTS (
            SELECT 1 FROM information_schema.columns
            WHERE table_schema = sch AND table_name = 'product' AND column_name = 'created_at'
          ) THEN
            EXECUTE format('ALTER TABLE %I.product ADD COLUMN created_at timestamptz(3)', sch);
          ELSE
            EXECUTE format('ALTER TABLE %I.product ALTER COLUMN created_at TYPE timestamptz(3)', sch);
          END IF;
          EXECUTE format('ALTER TABLE %I.product ALTER COLUMN created_at DROP NOT NULL', sch);

          -- updated_at
          IF NOT EXISTS (
            SELECT 1 FROM information_schema.columns
            WHERE table_schema = sch AND table_name = 'product' AND column_name = 'updated_at'
          ) THEN
            EXECUTE format('ALTER TABLE %I.product ADD COLUMN updated_at timestamptz(3)', sch);
          ELSE
            EXECUTE format('ALTER TABLE %I.product ALTER COLUMN updated_at TYPE timestamptz(3)', sch);
          END IF;
          EXECUTE format('ALTER TABLE %I.product ALTER COLUMN updated_at DROP NOT NULL', sch);
        END $$;
        ");

        // 2) Deterministic sequential millisecond offsets (only for whole-second rows, NULL-safe, idempotent)
        DB::statement("
            WITH ordered AS (
                SELECT product_id, ROW_NUMBER() OVER (ORDER BY product_id) AS rn
                FROM \"{$schema}\".product
            )
            UPDATE \"{$schema}\".product p
            SET created_at = CASE
                               WHEN p.created_at IS NOT NULL
                                AND p.created_at = date_trunc('second', p.created_at)
                               THEN p.created_at + (o.rn * interval '1 millisecond')
                               ELSE p.created_at
                             END,
                updated_at = CASE
                               WHEN p.updated_at IS NOT NULL
                                AND p.updated_at = date_trunc('second', p.updated_at)
                               THEN p.updated_at + (o.rn * interval '1 millisecond')
                               ELSE p.updated_at
                             END
            FROM ordered o
            WHERE p.product_id = o.product_id;
        ");

        Schema::table('store', function (Blueprint $table) {
            //
            $table->text('note')->nullable()->comment('備考');
        });
        Schema::table('product', function (Blueprint $table) {
            //
            $table->text('note')->nullable()->comment('備考');
        });
        Schema::table('category', function (Blueprint $table) {
            //
            $table->text('note')->nullable()->comment('備考');
        });

        Schema::table('store_area', function (Blueprint $table) {
            //
            $table->text('note')->nullable()->comment('備考');
        });
        Schema::table('product_status', function (Blueprint $table) {
            //
            $table->text('type')->nullable()->comment('種別');
        });

        if (DB::getDriverName() === 'pgsql') {
            // 1) Add a new JSONB column (nullable for backfill)
            Schema::table('product_status', function (Blueprint $table) {
                $table->jsonb('type_jsonb')->nullable()->comment('商品状態（公開状態・発注可否・DL可否を含む）');
            });

            // 2) Backfill robustly
            DB::statement(
                <<<'SQL'
        UPDATE product_status
        SET type_jsonb = CASE
          -- null/blank -> default flags
          WHEN type IS NULL OR btrim(type::text) = '' THEN
            jsonb_build_object('PUBLIC', true, 'ORDERABLE', true, 'DOWNLOADABLE', true)

          -- already JSON-looking -> parse
          WHEN type::text ~ '^\s*[{[]' THEN
            (type::jsonb)

          -- EN enum names
          WHEN upper(type::text) IN ('PUBLIC','PRIVATE','ORDERABLE','NOT_ORDERABLE','DOWNLOADABLE','NOT_DOWNLOADABLE') THEN
            CASE upper(type::text)
              WHEN 'PUBLIC'           THEN jsonb_build_object('PUBLIC', true,  'ORDERABLE', true,  'DOWNLOADABLE', true)
              WHEN 'PRIVATE'          THEN jsonb_build_object('PUBLIC', false, 'ORDERABLE', true,  'DOWNLOADABLE', true)
              WHEN 'ORDERABLE'        THEN jsonb_build_object('PUBLIC', true,  'ORDERABLE', true,  'DOWNLOADABLE', true)
              WHEN 'NOT_ORDERABLE'    THEN jsonb_build_object('PUBLIC', true,  'ORDERABLE', false, 'DOWNLOADABLE', true)
              WHEN 'DOWNLOADABLE'     THEN jsonb_build_object('PUBLIC', true,  'ORDERABLE', true,  'DOWNLOADABLE', true)
              WHEN 'NOT_DOWNLOADABLE' THEN jsonb_build_object('PUBLIC', true,  'ORDERABLE', true,  'DOWNLOADABLE', false)
            END

          -- Japanese labels
          WHEN type::text IN (E'公開',E'非公開',E'発注可',E'発注不可',E'DL可',E'DL不可') THEN
            CASE type::text
              WHEN E'公開'     THEN jsonb_build_object('PUBLIC', true,  'ORDERABLE', true,  'DOWNLOADABLE', true)
              WHEN E'非公開'   THEN jsonb_build_object('PUBLIC', false, 'ORDERABLE', true,  'DOWNLOADABLE', true)
              WHEN E'発注可'   THEN jsonb_build_object('PUBLIC', true,  'ORDERABLE', true,  'DOWNLOADABLE', true)
              WHEN E'発注不可' THEN jsonb_build_object('PUBLIC', true,  'ORDERABLE', false, 'DOWNLOADABLE', true)
              WHEN E'DL可'     THEN jsonb_build_object('PUBLIC', true,  'ORDERABLE', true,  'DOWNLOADABLE', true)
              WHEN E'DL不可'   THEN jsonb_build_object('PUBLIC', true,  'ORDERABLE', true,  'DOWNLOADABLE', false)
            END

          -- unknown -> default
          ELSE
            jsonb_build_object('PUBLIC', true, 'ORDERABLE', true, 'DOWNLOADABLE', true)
        END
        SQL
                ,
            );

            // 3) Drop old column and swap in new one
            Schema::table('product_status', function (Blueprint $table) {
                $table->dropColumn('type');
            });

            Schema::table('product_status', function (Blueprint $table) {
                $table->renameColumn('type_jsonb', 'type');
            });

            // 4) Set default and keep nullable (adjust if you want NOT NULL)
            DB::statement("
                ALTER TABLE product_status
                ALTER COLUMN type SET DEFAULT jsonb_build_object('PUBLIC', true, 'ORDERABLE', true, 'DOWNLOADABLE', true)
            ");
            // If you want NOT NULL, uncomment after verifying all rows are non-null:
            // DB::statement("UPDATE product_status SET type = jsonb_build_object('PUBLIC', true, 'ORDERABLE', true, 'DOWNLOADABLE', true) WHERE type IS NULL");
            // DB::statement("ALTER TABLE product_status ALTER COLUMN type SET NOT NULL");
        } else {
            // MySQL / others: simple in-place change is fine
            Schema::table('product_status', function (Blueprint $table) {
                $table->json('type')->nullable()->change();
            });
        }

        Schema::create('order_has_product_defined', function (Blueprint $table) {
            $table->id('order_has_product_define_id')->comment('ID');
            $table->foreignIdFor(OrderHasProduct::class)->comment('発注商品');
            for ($count = 1; $count <= OrderProductDefine::total_items; $count++) {
                $table
                    ->string('item_'.$count)
                    ->nullable()
                    ->comment('任意項目'.$count);
            }
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE order_has_product_defined IS '発注商品テナント固有情報'");

        Schema::table('status', function (Blueprint $table) {
            //
            $table->string('status_key')->nullable()->unique()->comment('ステータスキー');
            DB::statement('
      CREATE SEQUENCE IF NOT EXISTS status_key_seq
      START WITH 1
      INCREMENT BY 1
      MINVALUE 1
      NO MAXVALUE
      CACHE 1
    ');
        });

        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            Schema::create('notification_patterns', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('name')->default('')->comment('パターン名称');
                $table->string('store_scope', 16)->default('all')->comment('通知対象範囲（店舗）: assigned | all');
                $table->string('supplier_scope', 16)->default('all')->comment('通知対象範囲（業者）: assigned | all');
                $table->jsonb('kinds')->comment('通知種別の設定（enabled, message）');
                $table->timestamps();

                $table->index(['name']);
            });

            // Table comment
            DB::statement("COMMENT ON TABLE notification_patterns IS '通知パターン'");

            // Constraints for scope values
            DB::statement("
                ALTER TABLE notification_patterns
                ADD CONSTRAINT notification_patterns_store_scope_chk
                CHECK (store_scope IN ('assigned', 'all'))
            ");
            DB::statement("
                ALTER TABLE notification_patterns
                ADD CONSTRAINT notification_patterns_supplier_scope_chk
                CHECK (supplier_scope IN ('assigned', 'all'))
            ");

            // Default JSONB structure for kinds
            DB::statement(
                <<<'SQL'
            ALTER TABLE notification_patterns
            ALTER COLUMN kinds SET DEFAULT jsonb_build_object(
                'order_placed',      jsonb_build_object('enabled', false, 'message', ''),
                'hq_approved',       jsonb_build_object('enabled', false, 'message', ''),
                'hq_rejected',       jsonb_build_object('enabled', false, 'message', ''),
                'supplier_approved', jsonb_build_object('enabled', false, 'message', ''),
                'supplier_rejected', jsonb_build_object('enabled', false, 'message', ''),
                'force_rejected',    jsonb_build_object('enabled', false, 'message', ''),
                'shipped',           jsonb_build_object('enabled', false, 'message', '')
            )
        SQL
                ,
            );
            DB::statement('ALTER TABLE notification_patterns ALTER COLUMN kinds SET NOT NULL');
        } else {
            // MySQL version
            Schema::create('notification_patterns', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('name')->default('')->comment('パターン名称');
                $table
                    ->enum('store_scope', ['assigned', 'all'])
                    ->default('all')
                    ->comment('通知対象範囲（店舗）');
                $table
                    ->enum('supplier_scope', ['assigned', 'all'])
                    ->default('all')
                    ->comment('通知対象範囲（業者）');
                $table->json('kinds')->nullable()->comment('通知種別の設定（enabled, message）');
                $table->timestamps();

                $table->index(['name']);
            });

            // Add table comment
            DB::statement("ALTER TABLE notification_patterns COMMENT '通知パターン'");
        }

        Schema::create('user_notification_api', function (Blueprint $table) {
            $table->id('user_notification_api_id')->comment('ID');
            $table->foreignIdFor(User::class)->comment('ユーザーID');
            $table->text('teams_guid')->default('')->comment('Microsoft TeamsユーザーUUID（Object ID）');
            $table->text('teams_channel_id')->default('')->comment('Microsoft TeamsチャンネルID');
            $table->text('zooms_webhook_url')->default('')->comment('Zoom通知用Webhook URL');
            $table->text('zooms_token_code')->default('')->comment('Zoom APIトークンコード');

            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE user_notification_api IS 'ユーザー通知APIテーブル'");

        Schema::create('user_notification_pattern', function (Blueprint $table) {
            $table->id('user_notification_pattern_id')->comment('ID');
            $table->foreignIdFor(User::class)->comment('ユーザーID');
            $table->foreignIdFor(NotificationPattern::class)->comment('通知パターンID');

            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE user_notification_pattern IS 'ユーザー通知パターンテーブル'");

        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            Schema::table('notification_patterns', function (Blueprint $table) {
                $table
                    ->string('hq_scope', 16)
                    ->default('none')
                    ->comment('通知対象範囲（本部）: assigned | all')
                    ->after('supplier_scope');
            });
            DB::statement(
                'ALTER TABLE notification_patterns DROP CONSTRAINT IF EXISTS notification_patterns_store_scope_chk',
            );
            DB::statement(
                'ALTER TABLE notification_patterns DROP CONSTRAINT IF EXISTS notification_patterns_supplier_scope_chk',
            );
            DB::statement('ALTER TABLE notification_patterns DROP CONSTRAINT IF EXISTS notification_patterns_hq_scope_chk');

            // Add check constraint
            DB::statement("
                ALTER TABLE notification_patterns
                ADD CONSTRAINT notification_patterns_hq_scope_chk
                CHECK (hq_scope IN ('assigned', 'all','none'))
            ");

            DB::statement("
                ALTER TABLE notification_patterns
                ADD CONSTRAINT notification_patterns_store_scope_chk
                CHECK (hq_scope IN ('assigned', 'all','none'))
            ");

            DB::statement("
                ALTER TABLE notification_patterns
                ADD CONSTRAINT notification_patterns_supplier_scope_chk
                CHECK (hq_scope IN ('assigned', 'all','none'))
            ");
        } else {
            // MySQL
            Schema::table('notification_patterns', function (Blueprint $table) {
                $table
                    ->enum('hq_scope', ['assigned', 'all', 'none'])
                    ->default('none')
                    ->comment('通知対象範囲（本部）')
                    ->after('supplier_scope');
            });
        }

        $connection = config('database.default');
        $driver = DB::connection($connection)->getDriverName();

        Schema::table('batch_log', function (Blueprint $table) use ($driver) {
            if ($driver === 'pgsql') {
                // PostgreSQL supports unlimited text with "text"
                DB::statement('ALTER TABLE batch_log ALTER COLUMN message TYPE TEXT');
            } else {
                // MySQL or others → use LONGTEXT for effectively unlimited size
                DB::statement('ALTER TABLE batch_log MODIFY message LONGTEXT');
            }
        });

        Schema::table('order_has_invoice', function (Blueprint $table) {
            //
            $table->foreignIdFor(Delivery::class)->nullable()->comment('配達業者ID');
        });

        Schema::table('order_has_invoice', function (Blueprint $table) {
            //
            $table->foreignIdFor(DeliveryTime::class)->nullable()->comment('配達業者ID');
        });

        Schema::create('dynamic_forms', function (Blueprint $table) {
            $table->bigIncrements('id');

            // Human-friendly name and unique slug for routing/lookup
            $table->string('name', 150);
            $table->string('slug', 160)->unique();

            // Optional description
            $table->string('description', 2000)->nullable();

            // draft|published|archived — validated in app + DB check constraint below
            $table->string('status', 20)->default('draft')->index();

            // Incremented whenever structure changes
            $table->unsignedInteger('version')->default(1);

            // Extra config for renderer/UI (store as JSONB on Postgres, JSON on MySQL)
            $table->json('meta')->nullable();

            // Auditing (nullable if you don’t always have auth context)
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->unsignedBigInteger('updated_by')->nullable()->index();

            $table->timestamps();
            $table->softDeletes();

            // Helpful search indexes
            $table->index(['updated_at']);
            $table->index(['name']);
        });

        // Add CHECK constraint for status (PostgreSQL/MySQL 8+ support CHECK)
        $driver = Schema::getConnection()->getDriverName();
        if (in_array($driver, ['pgsql', 'mysql'])) {
            $tableName = 'dynamic_forms';
            DB::statement("
                ALTER TABLE {$tableName}
                ADD CONSTRAINT chk_dynamic_forms_status
                CHECK (status IN ('draft','published','archived'))
            ");
        }

        Schema::create('dynamic_form_fields', function (Blueprint $table) {
            $table->bigIncrements('id');

            // Parent form
            $table->foreignId('dynamic_form_id')->constrained('dynamic_forms')->cascadeOnUpdate()->cascadeOnDelete();

            // Stable key used by renderer/submission payloads (unique per form)
            $table->string('key', 100);

            // Label and type (validated in app + DB check constraint below)
            $table->string('label', 150);
            $table->string('type', 32);

            // Required flag
            $table->boolean('required')->default(false);

            // Visual/layout helpers
            $table->integer('order')->default(0)->index();
            $table->string('placeholder', 255)->nullable();
            $table->string('help', 500)->nullable();
            $table->string('width', 8)->nullable(); // full | 1/2 | 1/3 | 2/3 | 1/4 | 3/4

            // Field-specific settings
            $table->json('options')->nullable(); // for select/radio/checkbox
            $table->json('rules')->nullable(); // extra Laravel validation rules
            $table->json('meta')->nullable(); // UI flags, icons, etc.

            $table->timestamps();

            // Per-form uniqueness for field key
            $table->unique(['dynamic_form_id', 'key'], 'ux_form_field_key');

            // Common lookups
            $table->index(['dynamic_form_id', 'order'], 'ix_form_order');
            $table->index(['type']);
        });

        // CHECK constraints (types + width) where supported
        $driver = Schema::getConnection()->getDriverName();
        if (in_array($driver, ['pgsql', 'mysql'])) {
            $t = 'dynamic_form_fields';

            // Allowed field "type" values (keep in sync with controller validation)
            DB::statement("
                ALTER TABLE {$t}
                ADD CONSTRAINT chk_dynamic_form_fields_type
                CHECK (type IN (
                    'text','textarea','number','select','radio','checkbox',
                    'date','email','tel','url','file','switch'
                ))
            ");

            // Allowed width tokens (nullable allowed, so OR width IS NULL)
            DB::statement("
                ALTER TABLE {$t}
                ADD CONSTRAINT chk_dynamic_form_fields_width
                CHECK (width IN ('full','1/2','1/3','2/3','1/4','3/4') OR width IS NULL)
            ");
        }

        Schema::table('order', function (Blueprint $table) {
            //
            $table->boolean('over_budget')->default(false)->comment('予算超え');
            $table->boolean('limit_budget')->default(false)->comment('予算限界超え');
        });

        Schema::table('order_has_product', function (Blueprint $table) {
            //
            $table->text('product_name')->nullable()->comment('商品名');
            $table->text('product_cd')->nullable()->comment('商品コート');
            $table->text('supplier_name')->nullable()->comment('サプライヤー名');
        });

        Schema::table('dynamic_form_fields', function (Blueprint $t) {
            $t->foreignId('parent_field_id')->nullable()->constrained('dynamic_form_fields')->nullOnDelete(); // nesting
            $t->string('role', 16)->default('input'); // input|group|decor
            $t->string('label')->nullable()->change();
        });

        // Drop old constraint (safe if it exists)
        try {
            DB::statement('ALTER TABLE dynamic_form_fields DROP CONSTRAINT chk_dynamic_form_fields_type');
        } catch (Throwable $e) {
        }

        // Add new constraint with extra types
        DB::statement("
      ALTER TABLE dynamic_form_fields
      ADD CONSTRAINT chk_dynamic_form_fields_type
      CHECK (type IN (
        'text','textarea','number','select','radio','checkbox',
        'date','email','tel','url','file','switch',
        'section','note'   -- added
      ))
    ");

        // 1) Change supplier_confirmed → integer using explicit USING clause
        //    Map: true=>1, false=>0, null=>0
        DB::statement('
            ALTER TABLE order_has_product
            ALTER COLUMN supplier_confirmed DROP DEFAULT,
            ALTER COLUMN supplier_confirmed TYPE integer
                USING (CASE
                    WHEN supplier_confirmed IS TRUE THEN 1
                    WHEN supplier_confirmed IS FALSE THEN 0
                    ELSE 0
                END),
            ALTER COLUMN supplier_confirmed SET DEFAULT 0,
            ALTER COLUMN supplier_confirmed DROP NOT NULL
        ');

        // 2) Add new integer columns (nullable with default 0)
        Schema::table('order_has_product', function (Blueprint $table) {
            $table
                ->integer('hq_confirmed')
                ->default(0)
                ->nullable()
                ->after('supplier_confirmed')
                ->comment('1:承認, 2:否認, 3:強制否認');

            $table->integer('deliver_confirmed')->default(0)->nullable()->after('hq_confirmed')->comment('1:納品完了');
        });

        Schema::table('store', function (Blueprint $table) {
            //
            $table->integer('this_month_used_amount')->default(0)->comment('今月の使用金額');
        });

        Schema::create('dynamic_form_main', function (Blueprint $table) {
            $table->id('dynamic_form_main_id')->comment('注文ID');
            $table->foreignIdFor(DynamicForm::class)->comment('フォームID');
            $table->string('create_order_no')->unique()->comment('依頼番号')->index();
            $table->dateTime('order_date')->comment('依頼日');
            $table->string('title')->nullable()->comment('チラシタイトル')->index();
            $table->dateTime('deliver_date')->comment('納期');
            $table->string('subtitle')->nullable()->comment('チラシタイトル')->index();

            // $table->foreignIdFor(Store::class)->nullable()->comment('店舗ID');
            $table->foreignIdFor(User::class)->nullable()->comment('依頼者');

            // Flags and timestamps
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement('CREATE SEQUENCE IF NOT EXISTS dynamic_form_main_seq START 1;');
        Schema::create('dynamic_form_data', function (Blueprint $table) {
            $table->id('dynamic_form_data_id')->comment('注文データID');
            $table->json('data')->nullable();
            $table->foreignIdFor(DynamicFormMain::class)->nullable()->comment('フォームデータ');

            // Flags and timestamps
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        Schema::create('dynamic_form_main_status', function (Blueprint $table) {
            $table->id('dynamic_form_main_status_id')->comment('注文ID');
            $table->foreignIdFor(DynamicFormMain::class)->nullable()->comment('フォームデータID');
            $table->foreignIdFor(Status::class)->nullable()->comment('ステータスID');
            $table->foreignIdFor(User::class)->nullable()->comment('依頼者');

            // Flags and timestamps
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
