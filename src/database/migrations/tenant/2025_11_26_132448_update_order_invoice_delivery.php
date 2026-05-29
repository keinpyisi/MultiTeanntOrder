<?php

use App\Models\Tenant\Back\Category;
use App\Models\Tenant\Back\Dept;
use App\Models\Tenant\Back\DynamicFormMain;
use App\Models\Tenant\Back\ExpenseCategory;
use App\Models\Tenant\Back\ExpensesOrder;
use App\Models\Tenant\Back\NotificationPattern;
use App\Models\Tenant\Back\Order;
use App\Models\Tenant\Back\OrderProductCustomizedDefine;
use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\Supplier;
use App\Models\Tenant\Back\User;
use App\Models\Tenant\Back\Workflow;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('third_order_expense_category', function (Blueprint $table) {
            //
            $table->id('toec_id')->comment('発注情報取り込み経理集計カテゴリーID');
            $table->foreignIdFor(ExpensesOrder::class)->nullable()->comment('発注情報取り込みID');
            $table->foreignIdFor(ExpenseCategory::class, 'category_id')->nullable()->comment('経理集計カテゴリーID');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE third_order_expense_category IS '発注情報取り込み経理集計カテゴリ'");

        Schema::table('third_party_order', function (Blueprint $table) {
            $table->dropColumn('expense_category_expense_category_id');
        });
        Schema::table('dynamic_form_data', function (Blueprint $table) {
            //
            $table->text('comment')->nullable()->comment('業者コメント');
        });
        Schema::create('workflows', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('name');
            $table->text('description')->nullable();

            // status_id from your statuses table (no FK constraint here for now)
            $table->unsignedBigInteger('initial_status_id')->nullable();

            $table->timestamps();
        });
        Schema::create('workflow_steps', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->foreignId('workflow_id')->constrained('workflows')->cascadeOnDelete();

            // 表示順序（0,1,2,...）
            $table->unsignedInteger('position')->default(0);

            $table->string('name');
            $table->string('permission_type')->nullable(); // crew / store_manager / hq_manager / supplier
            $table->text('description')->nullable();

            // approve側
            $table->string('approve_mode')->default('status'); // 'status' or 'product_rules'
            $table->unsignedBigInteger('approve_next_status_id')->nullable();

            // reject側
            $table->string('reject_mode')->default('status'); // 'status' or 'product_rules'
            $table->unsignedBigInteger('reject_next_status_id')->nullable();

            $table->timestamps();
        });
        Schema::create('workflow_step_product_rules', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->foreignId('workflow_step_id')->constrained('workflow_steps')->cascadeOnDelete();

            // approve / reject どちら側のルールか
            $table->enum('side', ['approve', 'reject'])->default('approve');

            // このルールが満たされた時のaction: approve or reject
            $table->enum('action', ['approve', 'reject'])->default('approve');

            // JSの field_name
            $table->string('field_name');

            // one_approved_all_approved, all_approved_then_approved, ...
            $table->string('aggregation')->nullable();

            // approve側だけ使う: 全商品条件の最終決定
            $table->enum('final_decision', ['approve', 'reject'])->nullable();

            // approve側だけ使う: 最終ステータス
            $table->unsignedBigInteger('final_status_id')->nullable();

            // 同一step内でのルール順
            $table->unsignedInteger('position')->default(0);

            $table->timestamps();
        });
        Schema::create('product_main_categories', function (Blueprint $table) {
            $table->bigIncrements('id');

            // 表示用名前 (例: "販促物", "チラシ", "ノベルティ")
            $table->string('name');

            // コード (システム内で一意に識別したい場合)
            $table->string('code')->unique()->nullable();

            // 説明
            $table->text('description')->nullable();

            // 並び順
            $table->unsignedInteger('sort_order')->default(0);

            // 有効・無効
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes(); // 不要なら消してOK
        });
        Schema::table('category', function (Blueprint $table) {
            // 上位カテゴリ（メインカテゴリ）へのFK
            $table
                ->foreignId('product_main_category_id')
                ->nullable()
                ->after('category_id') // 好きな位置に変更OK
                ->constrained('product_main_categories')
                ->nullOnDelete(); // メイン側削除時はNULL
        });
        Schema::table('workflow_steps', function (Blueprint $table) {
            /* -------------------------------------------------------
             *  🔥 DROP not-used / legacy columns（存在する場合だけ）
             * ----------------------------------------------------- */
            $dropColumns = [
                'rule_json', // 旧 JSON 定義
                'old_status_id', // 旧ステータス
                'old_action', // 旧 approve/reject rule
                'old_type', // 旧ステップタイプ
                'legacy_flag', // 過去互換フラグ
            ];

            foreach ($dropColumns as $col) {
                if (Schema::hasColumn('workflow_steps', $col)) {
                    $table->dropColumn($col);
                }
            }

            /* -------------------------------------------------------
             *  🔥 ADD new required columns
             * ----------------------------------------------------- */

            // ステップタイプ (approval / delivery)
            if (! Schema::hasColumn('workflow_steps', 'step_type')) {
                $table->string('step_type')->nullable()->after('name');
            }

            // ステップフィールド値
            if (! Schema::hasColumn('workflow_steps', 'step_field_value_approve')) {
                $table->string('step_field_value_approve')->nullable()->after('description');
            }

            if (! Schema::hasColumn('workflow_steps', 'step_field_value_reject')) {
                $table->string('step_field_value_reject')->nullable()->after('step_field_value_approve');
            }

            // A/B/C の最終ステータス ID
            if (! Schema::hasColumn('workflow_steps', 'order_status_blank_id')) {
                $table->unsignedBigInteger('order_status_blank_id')->nullable()->after('step_field_value_reject');
            }

            if (! Schema::hasColumn('workflow_steps', 'order_status_any_approved_id')) {
                $table->unsignedBigInteger('order_status_any_approved_id')->nullable()->after('order_status_blank_id');
            }

            if (! Schema::hasColumn('workflow_steps', 'order_status_all_rejected_id')) {
                $table->unsignedBigInteger('order_status_all_rejected_id')->nullable()->after('order_status_any_approved_id');
            }
        });
        Schema::table('order', function (Blueprint $table) {
            // Add nullable FK column
            $table
                ->foreignId('product_main_category_id')
                ->nullable()
                ->after('category_id')
                ->constrained('product_main_categories')
                ->nullOnDelete(); // When main_category is deleted → set NULL
        });
        Schema::table('product_main_categories', function (Blueprint $table) {
            $table
                ->foreignId('workflow_id')
                ->nullable()
                ->after('sort_order') // adjust position if needed
                ->constrained('workflows')
                ->nullOnDelete(); // workflow deleted → set NULL
        });
        Schema::table('order_has_product', function (Blueprint $table) {
            // 1. Drop FK if exists
            if (Schema::hasColumn('order_has_product', 'status_status_id')) {
                $table->dropColumn('status_status_id');
            }

            // 2. Add status_name
            $table->string('status_name')->nullable()->after('product_id');
        });
        Schema::table('order_has_approve', function (Blueprint $table) {
            $table
                ->foreignId('workflow_steps_id')
                ->nullable()
                ->after('workflow_steps_id') // adjust position if needed
                ->constrained('workflow_steps')
                ->nullOnDelete(); // workflow deleted → set NULL
        });
        Schema::table('order_has_approve', function (Blueprint $table) {
            $table->boolean('hq_confirmed')->default(false);
        });
        Schema::table('order_has_product', function (Blueprint $table) {
            $table->boolean('store_manager_confirmed')->default(false);
        });
        Schema::table('order_has_approve', function (Blueprint $table) {
            $table->boolean('store_manager_confirmed')->default(false);
        });
        Schema::create('dynamic_form_main_categories', function (Blueprint $table) {
            $table->bigIncrements('id');

            // 表示用名前 (例: "販促物", "チラシ", "ノベルティ")
            $table->string('name');

            // コード (システム内で一意に識別したい場合)
            $table->string('code')->unique()->nullable();

            // 説明
            $table->text('description')->nullable();

            // 並び順
            $table->unsignedInteger('sort_order')->default(0);

            // 有効・無効
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes(); // 不要なら消してOK
        });
        Schema::table('dynamic_forms', function (Blueprint $table) {
            // 上位カテゴリ（メインカテゴリ）へのFK
            $table
                ->foreignId('dynamic_form_main_categories_id')
                ->nullable()
                ->after('deleted_at') // 好きな位置に変更OK
                ->constrained('dynamic_form_main_categories')
                ->nullOnDelete(); // メイン側削除時はNULL
        });
        Schema::table('dynamic_form_main_categories', function (Blueprint $table) {
            $table
                ->foreignId('workflow_id')
                ->nullable()
                ->after('sort_order') // adjust position if needed
                ->constrained('workflows')
                ->nullOnDelete(); // workflow deleted → set NULL
        });
        Schema::table('workflows', function (Blueprint $table) {
            $table->text('workflows_type')->nullable();
        });
        Schema::table('dynamic_form_main', function (Blueprint $table) {
            $table
                ->foreignId('workflow_id')
                ->nullable()
                ->after('subtitle') // adjust position if needed
                ->constrained('workflows')
                ->nullOnDelete(); // workflow deleted → set NULL
        });
        Schema::table('dynamic_form_main', function (Blueprint $table) {
            $table->boolean('store_manager_confirmed')->default(false);
            $table->boolean('hq_confirmed')->default(false);
            $table->boolean('deliver_confirmed')->default(false);
            $table->boolean('supplier_confirmed')->default(false);
        });
        Schema::create('dynamic_form_has_approve', function (Blueprint $table) {
            $table->id('dynamic_form_approve_id')->comment('ID');
            $table->foreignIdFor(DynamicFormMain::class)->comment('フォームID');
            $table->foreignIdFor(Store::class)->comment('店舗ID');
            $table->foreignIdFor(User::class)->comment('ユーザーID');
            $table->foreignIdFor(Supplier::class)->nullable()->comment('業者ID');
            $table->boolean('store_manager_confirmed')->default(false);
            $table->string('remarks')->nullable();
            $table->string('status_name')->nullable();
            $table
                ->foreignId('workflow_steps_id')
                ->nullable()
                ->after('workflow_steps_id') // adjust position if needed
                ->constrained('workflow_steps')
                ->nullOnDelete(); // workflow deleted → set NULL
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE dynamic_form_has_approve IS '販促物注文別承認ユーザー管理'");
        // ----- user_has_product_main_categories -----
        Schema::create('user_has_product_main_categories', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();

            $table
                ->foreignId('product_main_category_id')
                ->nullable()
                ->constrained('product_main_categories')
                ->cascadeOnDelete();

            $table->timestamps();
        });

        // ----- user_has_dynamic_form_main_categories -----
        Schema::create('user_has_dynamic_form_main_categories', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();

            $table
                ->foreignId('dynamic_form_main_category_id')
                ->nullable()
                ->constrained('dynamic_form_main_categories')
                ->cascadeOnDelete();

            $table->timestamps();
        });
        Schema::table('order_has_approve', function (Blueprint $table) {
            $table->boolean('delivery_confirm')->default(false);
        });
        Schema::table('order_has_product', function (Blueprint $table) {
            $table->boolean('rejected')->default(false);
        });
        Schema::table('order_has_product', function (Blueprint $table) {
            $table->boolean('total_cost_reduced')->default(false);
        });
        Schema::table('dynamic_form_has_approve', function (Blueprint $table) {
            $table->boolean('rejected')->default(false);
        });
        // 1) Add `type` column to product_main_categories
        Schema::table('product_main_categories', function (Blueprint $table) {
            // string type, default "product", indexed
            $table->string('type', 50)->default('product')->after('code');

            $table->index('type');
        });

        // 2) Add product_main_category_id to dynamic_forms
        Schema::table('dynamic_forms', function (Blueprint $table) {
            // NOTE: existing column in DB is plural: dynamic_form_main_categories_id
            $table->unsignedBigInteger('product_main_category_id')->nullable()->after('dynamic_form_main_categories_id');
        });

        // ---------------------------------------------------------------------
        // 3) Copy data from dynamic_form_main_categories -> product_main_categories
        // ---------------------------------------------------------------------
        $idMap = [];

        if (Schema::hasTable('dynamic_form_main_categories')) {
            $dynamicCategories = DB::table('dynamic_form_main_categories')->get();

            foreach ($dynamicCategories as $cat) {
                $newId = DB::table('product_main_categories')->insertGetId([
                    'name' => $cat->name,
                    'code' => $cat->code,
                    'description' => $cat->description,
                    'sort_order' => $cat->sort_order,
                    'is_active' => $cat->is_active,
                    'workflow_id' => $cat->workflow_id,
                    'type' => 'dynamic_form',
                    'created_at' => $cat->created_at,
                    'updated_at' => $cat->updated_at,
                    'deleted_at' => $cat->deleted_at,
                ]);

                $idMap[$cat->id] = $newId;
            }
        }

        // ---------------------------------------------------------------------
        // 4) Update dynamic_forms to point to product_main_category_id
        // ---------------------------------------------------------------------
        if (! empty($idMap) && Schema::hasTable('dynamic_forms')) {
            foreach ($idMap as $oldId => $newId) {
                DB::table('dynamic_forms')
                  // NOTE: use plural column name
                    ->where('dynamic_form_main_categories_id', $oldId)
                    ->update(['product_main_category_id' => $newId]);
            }
        }

        // ---------------------------------------------------------------------
        // 5) Migrate pivot: user_has_dynamic_form_main_categories
        //     → user_has_product_main_categories
        // ---------------------------------------------------------------------
        if (! empty($idMap) && Schema::hasTable('user_has_dynamic_form_main_categories')) {
            $pivots = DB::table('user_has_dynamic_form_main_categories')->get();

            foreach ($pivots as $row) {
                $oldId = $row->dynamic_form_main_category_id;

                if (! isset($idMap[$oldId])) {
                    continue; // skip if no mapping found
                }

                $newId = $idMap[$oldId];

                // prevent duplicates
                $exists = DB::table('user_has_product_main_categories')
                    ->where('user_id', $row->user_id)
                    ->where('product_main_category_id', $newId)
                    ->exists();

                if (! $exists) {
                    DB::table('user_has_product_main_categories')->insert([
                        'user_id' => $row->user_id,
                        'product_main_category_id' => $newId,
                        'created_at' => $row->created_at,
                        'updated_at' => $row->updated_at,
                    ]);
                }
            }
        }

        // ---------------------------------------------------------------------
        // 6) Add FK for dynamic_forms.product_main_category_id -> product_main_categories.id
        // ---------------------------------------------------------------------
        Schema::table('dynamic_forms', function (Blueprint $table) {
            // If you already have a FK, this will throw, so guard with try/catch
            try {
                $table
                    ->foreign('product_main_category_id', 'dynamic_forms_product_main_category_id_foreign')
                    ->references('id')
                    ->on('product_main_categories')
                    ->nullOnDelete();
            } catch (Throwable $e) {
                // ignore if the FK already exists or name conflict
            }
        });

        // ---------------------------------------------------------------------
        // 7) Drop FK + column from dynamic_forms (plural name)
        // ---------------------------------------------------------------------
        // 7) Drop FK + column from dynamic_forms (plural name)
        if (Schema::hasTable('dynamic_forms') && Schema::hasColumn('dynamic_forms', 'dynamic_form_main_categories_id')) {
            // Drop the FK with raw SQL and IF EXISTS so Postgres doesn't error
            // even if the constraint name is different or already gone.
            DB::statement('ALTER TABLE dynamic_forms 
                   DROP CONSTRAINT IF EXISTS dynamic_forms_dynamic_form_main_categories_id_foreign');

            // Now drop the column; if any FK still exists, Postgres will complain,
            // but we just removed the known one above.
            Schema::table('dynamic_forms', function (Blueprint $table) {
                $table->dropColumn('dynamic_form_main_categories_id');
            });
        }

        // ---------------------------------------------------------------------
        // 8) Drop pivot table user_has_dynamic_form_main_categories
        // ---------------------------------------------------------------------
        if (Schema::hasTable('user_has_dynamic_form_main_categories')) {
            Schema::drop('user_has_dynamic_form_main_categories');
        }

        // ---------------------------------------------------------------------
        // 9) Finally drop the main table
        // ---------------------------------------------------------------------
        if (Schema::hasTable('dynamic_form_main_categories')) {
            Schema::drop('dynamic_form_main_categories');
        }
        Schema::table('order_has_product', function (Blueprint $table) {
            $table->boolean('rejected_confirm')->default(false);
        });
        Schema::create('order_has_product_customized_defined', function (Blueprint $table) {
            $table->id('order_has_product_customized_defined_id')->comment('ID');
            $table->foreignIdFor(Order::class)->comment('発注ID');
            $table->foreignIdFor(Product::class)->comment('発注商品');
            for ($count = 1; $count <= OrderProductCustomizedDefine::total_items; $count++) {
                $table
                    ->string('item_'.$count)
                    ->nullable()
                    ->comment('任意項目'.$count);
            }
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE order_has_product_customized_defined IS '発注Customized商品テナント固有情報'");
        Schema::table('dynamic_form_main', function (Blueprint $table) {
            $table->foreignIdFor(Supplier::class)->nullable()->comment('業者ID');
        });
        Schema::table('dynamic_form_main', function (Blueprint $table) {
            $table->foreignIdFor(Dept::class)->nullable()->comment('部門ID');
            $table->date('real_delivery_date')->nullable()->comment('実納品日');
        });
        Schema::table('dynamic_form_main', function (Blueprint $table) {
            $table->boolean('rejected_confirm')->default(false);
        });
        Schema::create('workflow_notification_pattern', function (Blueprint $table) {
            $table->id('workflow_notification_pattern_id')->comment('ID');
            $table->foreignIdFor(Workflow::class)->comment('ワークフローID');
            $table->foreignIdFor(NotificationPattern::class)->comment('通知パターンID');

            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE workflow_notification_pattern IS 'ワークフロー通知パターンテーブル'");
        Schema::dropIfExists('user_notification_pattern');

        /**
         * 1) third_party_order → expenses_order
         */
        Schema::rename('third_party_order', 'expenses_order');

        Schema::table('expenses_order', function (Blueprint $table) {
            $table->renameColumn('third_party_order_order_id', 'expenses_order_id');
        });

        /**
         * 2) third_order_has_store → expenses_order_has_store
         */
        Schema::rename('third_order_has_store', 'expenses_order_has_store');

        if (Schema::hasColumn('expenses_order_has_store', 'third_party_order_third_party_order_order_id')) {
            Schema::table('expenses_order_has_store', function (Blueprint $table) {
                $table->renameColumn('third_party_order_third_party_order_order_id', 'expenses_order_expenses_order_id');
            });
        }

        /**
         * 3) third_order_expense_category → expenses_order_category
         */
        Schema::rename('third_order_expense_category', 'expenses_order_category');

        if (
            Schema::hasColumn('expenses_order_category', 'third_party_order_third_party_order_order_id') &&
            ! Schema::hasColumn('expenses_order_category', 'expenses_order_expenses_order_id')
        ) {
            Schema::table('expenses_order_category', function (Blueprint $table) {
                $table->renameColumn('third_party_order_third_party_order_order_id', 'expenses_order_expenses_order_id');
            });
        }

        // 2) Add category_id only if missing
        if (! Schema::hasColumn('expenses_order_category', 'category_id')) {
            Schema::table('expenses_order_category', function (Blueprint $table) {
                $table->unsignedBigInteger('category_id')->nullable()->index()->after('toec_id');
            });
        }

        // add FK constraint to category table
        Schema::table('expenses_order_category', function (Blueprint $table) {
            $table->foreign('category_id')->references('category_id')->on('category')->nullOnDelete()->cascadeOnUpdate();
        });

        /**
         * 4) third_order_tenant_define → expenses_order_tenant_define
         */
        Schema::rename('third_order_tenant_define', 'expenses_order_tenant_define');

        if (
            Schema::hasColumn('expenses_order_tenant_define', 'third_party_order_third_party_order_order_id') &&
            ! Schema::hasColumn('expenses_order_tenant_define', 'expenses_order_expenses_order_id')
        ) {
            Schema::table('expenses_order_tenant_define', function (Blueprint $table) {
                $table->renameColumn('third_party_order_third_party_order_order_id', 'expenses_order_expenses_order_id');
            });
        }

        // Drop old expense tables
        $this->dropTableIfExists('expenses_order_tenant_define');
        $this->dropTableIfExists('expenses_order_has_store');
        $this->dropTableIfExists('expenses_order_category');
        $this->dropTableIfExists('expenses_order');

        // Drop new expense clone tables (if any)
        $this->dropTableIfExists('expense_tenant_define');
        $this->dropTableIfExists('expense_has_store');
        $this->dropTableIfExists('expense_has_status');
        $this->dropTableIfExists('expense_has_product_defined');
        $this->dropTableIfExists('expense_has_product_customized_defined');
        $this->dropTableIfExists('expense_has_product');
        $this->dropTableIfExists('expense_has_posting_area');
        $this->dropTableIfExists('expense');

        /**
         * 1) expense
         * Everything nullable except PK.
         */
        Schema::create('expense', function (Blueprint $table) {
            $table->bigIncrements('expense_id')->comment('注文ID');

            $table->string('expense_no', 255)->nullable()->unique('expense_expense_no_unique')->comment('注文番号');
            $table->timestamp('expense_date', 0)->nullable()->comment('注文日時');
            $table->string('title', 255)->nullable()->comment('チラシタイトル');

            $table->date('chirashi_sale_start_date')->nullable()->comment('売出開始日');
            $table->date('chirashi_sale_end_date')->nullable()->comment('売出終了日');

            $table->boolean('will_do_posting')->nullable()->comment('ポスティング有無');
            $table->date('posting_delivery_start_date')->nullable()->comment('ポスティング開始日');
            $table->date('posting_delivery_end_date')->nullable()->comment('ポスティング終了日');

            $table->integer('store_total_unit')->nullable()->comment('店舗納品部数');
            $table->date('store_delivery_date')->nullable()->comment('店舗納品日');
            $table->unsignedBigInteger('delivery_time_id')->nullable()->comment('店舗納品時間指定');

            $table->integer('estimate_posting_cost')->nullable()->comment('概算ポスティング費用');
            $table->integer('estimate_printing_cost')->nullable()->comment('概算印刷費用');
            $table->integer('estimate_delivery_cost')->nullable()->comment('概算送料');
            $table->integer('total_estimate_cost')->nullable()->comment('概算見積');

            $table->integer('posting_cost')->nullable()->comment('ポスティング費用');
            $table->integer('printing_cost')->nullable()->comment('印刷費用');
            $table->integer('delivery_cost')->nullable()->comment('送料');
            $table->integer('total_cost')->nullable()->comment('費用合計');

            $table->unsignedBigInteger('tax_tax_id')->nullable()->comment('消費税率');

            $table->date('data_register_end_date')->nullable()->comment('データ申請期限');
            $table->date('first_time_approval_date')->nullable()->comment('初回承認期限');
            $table->date('final_approval_date')->nullable()->comment('最終承認期限');

            $table->unsignedBigInteger('user_id')->nullable()->comment('作成ユーザーID');

            $table->boolean('del_flag')->nullable()->comment('削除フラグ');
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();

            $table->unsignedBigInteger('expense_category_expense_category_id')->nullable()->comment('経費種別ID');
            $table->text('remarks')->nullable()->comment('備考');

            $table->integer('estimate_product_cost')->nullable()->comment('商品合計');
            $table->integer('total_product_cost')->nullable()->comment('概算商品');
            $table->integer('total_tax')->nullable()->comment('消費税');

            $table->boolean('over_budget')->nullable()->comment('予算超え');
            $table->boolean('limit_budget')->nullable()->comment('予算限界超え');

            $table->unsignedBigInteger('product_main_category_id')->nullable()->comment('商品メインカテゴリ');

            $table->index('title', 'expense_title_index');
        });

        DB::statement("COMMENT ON TABLE expense IS '発注情報'");

        if ($this->tableExists('product_main_categories')) {
            DB::statement('
                ALTER TABLE expense
                ADD CONSTRAINT expense_product_main_category_id_foreign
                FOREIGN KEY (product_main_category_id)
                REFERENCES product_main_categories(id)
                ON UPDATE NO ACTION
                ON DELETE SET NULL
            ');
        }
        $this->dropTableIfExists('expense_category');

        /**
         * A) expense_category (matches ExpenseCategory model)
         * Everything nullable except PK.
         */
        Schema::create('expense_category', function (Blueprint $table) {
            $table->bigIncrements('expense_category_id')->comment('経費種別ID');

            $table->string('expenses_category_name', 255)->nullable()->comment('経費種別名');
            $table->string('note', 255)->nullable()->comment('備考');
            $table->boolean('del_flag')->nullable()->comment('削除フラグ');

            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();

            $table->index('expenses_category_name', 'expense_category_expenses_category_name_index');
        });

        DB::statement("COMMENT ON TABLE expense_category IS '経費種別マスタ'");

        /**
         * 2) expense_has_posting_area
         */
        Schema::create('expense_has_posting_area', function (Blueprint $table) {
            $table->bigIncrements('expense_posting_area_id')->comment('ID');

            $table->unsignedBigInteger('posting_area_posting_area_id')->nullable()->comment('ポスティングエリアID');
            $table->unsignedBigInteger('expense_expense_id')->nullable()->comment('注文ID');
            $table->integer('posting_count')->nullable()->comment('ポスティング部数');

            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();

            $table->index('expense_expense_id', 'expense_has_posting_area_expense_id_index');
        });

        DB::statement("COMMENT ON TABLE expense_has_posting_area IS '注文とポスティングエリア管理'");

        /**
         * 3) expense_has_product
         */
        Schema::create('expense_has_product', function (Blueprint $table) {
            $table->bigIncrements('product_expense_id')->comment('ID');

            $table->unsignedBigInteger('expense_expense_id')->nullable()->comment('注文ID');
            $table->unsignedBigInteger('product_product_id')->nullable()->comment('商品ID');

            // ✅ add category_1 .. category_5 (all nullable)
            $table->unsignedBigInteger('category_1')->nullable()->comment('カテゴリ1');
            $table->unsignedBigInteger('category_2')->nullable()->comment('カテゴリ2');
            $table->unsignedBigInteger('category_3')->nullable()->comment('カテゴリ3');
            $table->unsignedBigInteger('category_4')->nullable()->comment('カテゴリ4');
            $table->unsignedBigInteger('category_5')->nullable()->comment('カテゴリ5');

            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();

            $table->date('delivery_date')->nullable()->comment('納品希望日');
            $table->integer('quantity')->nullable()->comment('納品数');

            $table->integer('supplier_confirmed')->nullable()->comment('業者承認済');
            $table->date('confirmed_delivery_date')->nullable()->comment('業者納品日');

            $table->integer('price')->nullable()->comment('商品価格');

            $table->text('product_name')->nullable()->comment('商品名');
            $table->text('product_cd')->nullable()->comment('商品コート');
            $table->text('supplier_name')->nullable()->comment('サプライヤー名');

            $table->integer('hq_confirmed')->nullable()->comment('1:承認, 2:否認, 3:強制否認');
            $table->integer('deliver_confirmed')->nullable()->comment('1:納品完了');

            $table->string('status_name', 255)->nullable();
            $table->boolean('store_manager_confirmed')->nullable();
            $table->boolean('rejected')->nullable();
            $table->boolean('total_cost_reduced')->nullable();
            $table->boolean('rejected_confirm')->nullable();

            $table->index('expense_expense_id', 'expense_has_product_expense_id_index');
            $table->index('product_product_id', 'expense_has_product_product_id_index');

            // optional indexes for category fields
            $table->index('category_1', 'expense_has_product_category_1_index');
            $table->index('category_2', 'expense_has_product_category_2_index');
            $table->index('category_3', 'expense_has_product_category_3_index');
            $table->index('category_4', 'expense_has_product_category_4_index');
            $table->index('category_5', 'expense_has_product_category_5_index');
        });

        DB::statement("COMMENT ON TABLE expense_has_product IS '商品とオーダーの管理'");

        // drop if rerun
        $this->dropTableIfExists('expense_has_product_has_dept');

        Schema::create('expense_has_product_has_dept', function (Blueprint $table) {
            $table->bigIncrements('expense_product_dept_id')->comment('ID'); // PK only NOT NULL

            // both nullable (your rule)
            $table
                ->unsignedBigInteger('expense_has_product_product_expense_id')
                ->nullable()
                ->comment('expense_has_product ID');
            $table->unsignedBigInteger('dept_dept_id')->nullable()->comment('部門ID');

            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();

            $table->index('expense_has_product_product_expense_id', 'ehp_dept_product_expense_id_index');
            $table->index('dept_dept_id', 'ehp_dept_dept_id_index');

            // If you still want to prevent duplicates, add this (nullable unique can behave differently across DBs)
            // $table->unique(['expense_has_product_product_expense_id', 'dept_dept_id'], 'ehp_dept_unique');
        });

        DB::statement("COMMENT ON TABLE expense_has_product_has_dept IS '経費発注商品と部門の紐付け'");

        /**
         * 4) expense_has_product_customized_defined
         */
        Schema::create('expense_has_product_customized_defined', function (Blueprint $table) {
            $table->bigIncrements('expense_has_product_customized_defined_id')->comment('ID');

            $table->unsignedBigInteger('expense_expense_id')->nullable()->comment('発注ID');
            $table->unsignedBigInteger('product_product_id')->nullable()->comment('発注商品');

            for ($i = 1; $i <= 100; $i++) {
                $table
                    ->string("item_{$i}", 255)
                    ->nullable()
                    ->comment("任意項目{$i}");
            }

            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();

            $table->index('expense_expense_id', 'expense_has_product_customized_defined_expense_id_index');
            $table->index('product_product_id', 'expense_has_product_customized_defined_product_id_index');
        });

        DB::statement("COMMENT ON TABLE expense_has_product_customized_defined IS '発注Customized商品テナント固有情報'");

        /**
         * 5) expense_has_product_defined
         */
        Schema::create('expense_has_product_defined', function (Blueprint $table) {
            $table->bigIncrements('expense_has_product_define_id')->comment('ID');

            $table->unsignedBigInteger('expense_has_product_product_expense_id')->nullable()->comment('発注商品');

            for ($i = 1; $i <= 100; $i++) {
                $table
                    ->string("item_{$i}", 255)
                    ->nullable()
                    ->comment("任意項目{$i}");
            }

            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();

            $table->index('expense_has_product_product_expense_id', 'expense_has_product_defined_product_expense_id_index');
        });

        DB::statement("COMMENT ON TABLE expense_has_product_defined IS '発注商品テナント固有情報'");

        /**
         * 6) expense_has_status
         */
        Schema::create('expense_has_status', function (Blueprint $table) {
            $table->bigIncrements('expense_status_id')->comment('ステータスID');

            $table->unsignedBigInteger('expense_expense_id')->nullable()->comment('発注ID');
            $table->boolean('del_flag')->nullable()->comment('削除フラグ');

            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();

            $table->unsignedBigInteger('status_status_id')->nullable()->comment('ステータスID');

            $table->index('expense_expense_id', 'expense_has_status_expense_id_index');
            $table->index('status_status_id', 'expense_has_status_status_id_index');
        });

        DB::statement("COMMENT ON TABLE expense_has_status IS '発注ステータス'");

        /**
         * 7) expense_has_store
         */
        Schema::create('expense_has_store', function (Blueprint $table) {
            $table->bigIncrements('expense_store_id')->comment('ID');

            $table->unsignedBigInteger('expense_expense_id')->nullable()->comment('注文ID');
            $table->unsignedBigInteger('store_store_id')->nullable()->comment('店舗ID');

            $table->string('address', 255)->nullable()->comment('宛名');
            $table->boolean('del_flag')->nullable()->comment('削除フラグ');

            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();

            $table->boolean('store_delivery')->nullable()->comment('店舗に納品しますか');

            $table->index('expense_expense_id', 'expense_has_store_expense_id_index');
            $table->index('store_store_id', 'expense_has_store_store_id_index');
        });

        DB::statement("COMMENT ON TABLE expense_has_store IS '注文店舗管理'");

        /**
         * 8) expense_tenant_define
         */
        Schema::create('expense_tenant_define', function (Blueprint $table) {
            $table->bigIncrements('expense_tenant_define_id')->comment('ID');

            $table->unsignedBigInteger('expense_expense_id')->nullable()->comment('発注ID');

            for ($i = 1; $i <= 100; $i++) {
                $table
                    ->string("item_{$i}", 255)
                    ->nullable()
                    ->comment("任意項目{$i}");
            }

            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();

            $table->index('expense_expense_id', 'expense_tenant_define_expense_id_index');
        });

        DB::statement("COMMENT ON TABLE expense_tenant_define IS '発注テナント固有情報'");

        /**
         * FKs (they require referenced columns to be non-null for inserts? No; nullable FK is fine)
         */
        DB::statement('
            ALTER TABLE expense_has_posting_area
            ADD CONSTRAINT expense_has_posting_area_expense_id_foreign
            FOREIGN KEY (expense_expense_id)
            REFERENCES expense(expense_id)
            ON DELETE CASCADE
        ');
        // pivot -> expense_has_product
        DB::statement('
    ALTER TABLE expense_has_product_has_dept
    ADD CONSTRAINT ehp_has_dept_product_expense_id_foreign
    FOREIGN KEY (expense_has_product_product_expense_id)
    REFERENCES expense_has_product(product_expense_id)
    ON DELETE CASCADE
');

        // pivot -> dept (only if dept table exists)
        if ($this->tableExists('dept')) {
            DB::statement('
        ALTER TABLE expense_has_product_has_dept
        ADD CONSTRAINT ehp_has_dept_dept_id_foreign
        FOREIGN KEY (dept_dept_id)
        REFERENCES dept(dept_id)
        ON DELETE SET NULL
    ');
        }

        DB::statement('
            ALTER TABLE expense_has_product
            ADD CONSTRAINT expense_has_product_expense_id_foreign
            FOREIGN KEY (expense_expense_id)
            REFERENCES expense(expense_id)
            ON DELETE CASCADE
        ');

        DB::statement('
            ALTER TABLE expense_has_product_customized_defined
            ADD CONSTRAINT expense_has_product_customized_defined_expense_id_foreign
            FOREIGN KEY (expense_expense_id)
            REFERENCES expense(expense_id)
            ON DELETE CASCADE
        ');

        DB::statement('
            ALTER TABLE expense_has_status
            ADD CONSTRAINT expense_has_status_expense_id_foreign
            FOREIGN KEY (expense_expense_id)
            REFERENCES expense(expense_id)
            ON DELETE CASCADE
        ');

        DB::statement('
            ALTER TABLE expense_has_store
            ADD CONSTRAINT expense_has_store_expense_id_foreign
            FOREIGN KEY (expense_expense_id)
            REFERENCES expense(expense_id)
            ON DELETE CASCADE
        ');

        DB::statement('
            ALTER TABLE expense_tenant_define
            ADD CONSTRAINT expense_tenant_define_expense_id_foreign
            FOREIGN KEY (expense_expense_id)
            REFERENCES expense(expense_id)
            ON DELETE CASCADE
        ');

        DB::statement('
            ALTER TABLE expense_has_product_defined
            ADD CONSTRAINT expense_has_product_defined_product_expense_id_foreign
            FOREIGN KEY (expense_has_product_product_expense_id)
            REFERENCES expense_has_product(product_expense_id)
            ON DELETE CASCADE
        ');

        // Optional referenced tables
        if ($this->tableExists('posting_area')) {
            DB::statement('
                ALTER TABLE expense_has_posting_area
                ADD CONSTRAINT expense_has_posting_area_posting_area_id_foreign
                FOREIGN KEY (posting_area_posting_area_id)
                REFERENCES posting_area(posting_area_id)
                ON DELETE RESTRICT
            ');
        }

        if ($this->tableExists('product')) {
            DB::statement('
                ALTER TABLE expense_has_product
                ADD CONSTRAINT expense_has_product_product_id_foreign
                FOREIGN KEY (product_product_id)
                REFERENCES product(product_id)
                ON DELETE RESTRICT
            ');
        }

        if ($this->tableExists('store')) {
            DB::statement('
                ALTER TABLE expense_has_store
                ADD CONSTRAINT expense_has_store_store_id_foreign
                FOREIGN KEY (store_store_id)
                REFERENCES store(store_id)
                ON DELETE RESTRICT
            ');
        }

        if ($this->tableExists('status')) {
            DB::statement('
                ALTER TABLE expense_has_status
                ADD CONSTRAINT expense_has_status_status_id_foreign
                FOREIGN KEY (status_status_id)
                REFERENCES status(status_id)
                ON DELETE RESTRICT
            ');
        }

        // ✅ drop the previous table (third-party one)
        $this->dropTableIfExists('expenses_order_category');

        // ✅ new pivot: expense_has_category
        Schema::create('expense_has_category', function (Blueprint $table) {
            $table->bigIncrements('expense_category_link_id')->comment('ID'); // PK only NOT NULL

            // all nullable (your rule)
            $table->unsignedBigInteger('expense_expense_id')->nullable()->comment('expense ID');

            // can point to Category master
            $table->unsignedBigInteger('category_id')->nullable()->comment('category.category_id');

            // can point to ExpenseCategory master
            $table->unsignedBigInteger('expense_category_id')->nullable()->comment('expense_category.expense_category_id');

            $table->boolean('del_flag')->nullable()->comment('削除フラグ');

            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();

            $table->index('expense_expense_id', 'ehc_expense_id_index');
            $table->index('category_id', 'ehc_category_id_index');
            $table->index('expense_category_id', 'ehc_expense_category_id_index');
        });

        DB::statement("COMMENT ON TABLE expense_has_category IS '経費発注とカテゴリ紐付け'");

        Schema::table('supplier', function (Blueprint $table) {
            if (! Schema::hasColumn('supplier', 'billing_closing_day')) {
                $table
                    ->unsignedTinyInteger('billing_closing_day')
                    ->nullable()
                    ->comment('締日 (1-31). null = 未設定 / supplier default');
            }

            if (! Schema::hasColumn('supplier', 'billing_rule')) {
                $table->json('billing_rule')->nullable()->comment('請求設定(JSON). e.g. {"type":"next_month_day","day":10}');
            }
        });
        Schema::table('product', function (Blueprint $table) {
            if (! Schema::hasColumn('product', 'billing_closing_day')) {
                $table
                    ->unsignedTinyInteger('billing_closing_day')
                    ->nullable()
                    ->comment('締日 (1-31). null = supplier setting fallback');
            }

            if (! Schema::hasColumn('product', 'billing_rule')) {
                $table->json('billing_rule')->nullable()->comment('請求設定(JSON). product overrides supplier');
            }
        });

        Schema::table('order_has_invoice', function (Blueprint $table) {
            if (! Schema::hasColumn('order_has_invoice', 'billing_date')) {
                $table->date('billing_date')->nullable()->index();
            }
            if (! Schema::hasColumn('order_has_invoice', 'billing_target_month')) {
                $table->string('billing_target_month', 7)->nullable()->index(); // 'YYYY-MM'
            }
            if (! Schema::hasColumn('order_has_invoice', 'billing_closing_day')) {
                $table->unsignedSmallInteger('billing_closing_day')->nullable();
            }
            if (! Schema::hasColumn('order_has_invoice', 'billing_rule')) {
                $table->jsonb('billing_rule')->nullable();
            }
        });

        Schema::create('expense_has_invoice', function (Blueprint $table) {
            $table->bigIncrements('expense_invoice_id');

            $table->unsignedBigInteger('expense_expense_id');
            $table->unsignedBigInteger('invoice_invoice_id');
            $table->unsignedBigInteger('product_product_id');

            $table->string('delivery_slip_id')->nullable();

            $table->unsignedBigInteger('delivery_delivery_id')->nullable();
            $table->unsignedBigInteger('delivery_time_delivery_time_id')->nullable();

            $table->date('billing_date')->nullable();
            $table->string('billing_target_month', 7)->nullable();
            $table->smallInteger('billing_closing_day')->nullable();
            $table->jsonb('billing_rule')->nullable();

            $table->boolean('del_flag')->default(false);
            $table->timestamps(0);

            // indexes
            $table->index('billing_date');
            $table->index('billing_target_month');

            // FK
            $table->foreign('expense_expense_id')->references('expense_id')->on('expense');

            $table->foreign('invoice_invoice_id')->references('invoice_id')->on('invoice');
        });
        Schema::table('order_has_approve', function (Blueprint $table) {
            // Drop FK column
            if (Schema::hasColumn('order_has_approve', 'status_status_id')) {
                $table->dropColumn('status_status_id');
            }

            // Add new nullable string status column
            $table->string('status_name')->nullable()->after('order_order_id');
        });

        DB::statement('
      ALTER TABLE expense
      DROP CONSTRAINT IF EXISTS expense_expense_no_unique
    ');
        Schema::table('tenant_notifications', function (Blueprint $table) {
            $table->string('dedupe_key', 64)->nullable()->index();
        });
        Schema::table('failed_jobs', function (Blueprint $table) {
            // Drop unique index on uuid
            $table->dropUnique(['uuid']);
        });
        Schema::table('order_has_product', function (Blueprint $table) {
            $table->boolean('is_confirming')->default(false);
        });
        Schema::table('dynamic_form_main', function (Blueprint $table) {
            $table->boolean('rejected')->default(false);
        });
        Schema::table('expense_has_invoice', function (Blueprint $table) {
            $table
                ->date('accounting_date')
                ->nullable()
                ->comment('Accounting date (計上日): The date on which the transaction is recognized in accounting records');

            $table
                ->string('accounting_target_month', 7)
                ->nullable()
                ->comment('Accounting target month (計上月, YYYY-MM): The accounting period to which this transaction belongs');

            $table
                ->smallInteger('accounting_closing_day')
                ->nullable()
                ->comment('Accounting closing day (締め日): Monthly cutoff day used to determine the accounting target month');

            $table
                ->jsonb('accounting_rule')
                ->nullable()
                ->comment(
                    'Accounting rule (計上ルール): JSON configuration defining accrual, recognition timing, and tenant-specific accounting behavior',
                );
        });
        Schema::table('order_has_invoice', function (Blueprint $table) {
            $table
                ->date('accounting_date')
                ->nullable()
                ->comment('Accounting date (計上日): The date on which the transaction is recognized in accounting records');

            $table
                ->string('accounting_target_month', 7)
                ->nullable()
                ->comment('Accounting target month (計上月, YYYY-MM): The accounting period to which this transaction belongs');

            $table
                ->smallInteger('accounting_closing_day')
                ->nullable()
                ->comment('Accounting closing day (締め日): Monthly cutoff day used to determine the accounting target month');

            $table
                ->jsonb('accounting_rule')
                ->nullable()
                ->comment(
                    'Accounting rule (計上ルール): JSON configuration defining accrual, recognition timing, and tenant-specific accounting behavior',
                );
        });
        Schema::table('category', function (Blueprint $table) {
            //
            $table->boolean('visibility')->default(true);
        });
        Schema::create('expense_supplier', function (Blueprint $table) {
            $table->bigIncrements('expense_supplier_id');

            // ========================
            // Accounting
            // ========================
            $table->date('accounting_date')->comment('請求月');
            $table->unsignedTinyInteger('accounting_day')->comment('請求日');
            $table->integer('accounted_total_price')->comment('請求額');
            $table->unsignedInteger('quantity')->default(0)->comment('数量');
            $table->unsignedInteger('lots')->default(0)->comment('ロット数');

            // ========================
            // Product / Item
            // ========================
            $table->foreignIdFor(Product::class)->nullable()->comment('商品ID');
            $table->string('product_code')->nullable()->comment('商品コード');
            $table->string('product_name')->comment('商品名');
            $table->string('size')->nullable()->comment('サイズ');
            $table->string('material')->nullable()->comment('材質');
            $table->foreignIdFor(Category::class, 'category_id_1')->nullable()->comment('1階層');
            $table->string('category_name_1')->nullable()->comment('カテゴリー1');

            // ========================
            // Supplier
            // ========================
            $table->foreignIdFor(Supplier::class)->nullable()->comment('業者ID');
            $table->string('supplier_name')->nullable()->comment('サプライヤー名');

            // ========================
            // Tax
            // ========================
            $table->unsignedBigInteger('tax_amount')->default(0)->comment('消費税');

            // ========================
            // System
            // ========================
            $table->timestamps();
            $table->softDeletes();

            // ========================
            // Indexes
            // ========================
            $table->index('accounting_date');
            $table->index('supplier_supplier_id');
            $table->index('product_code');
        });
        Schema::table('expense', function (Blueprint $table) {
            //
            $table->text('import_file_name')->nullable()->comment('取り込みファイル名');
        });
        // Schema::table('product_has_prices', function (Blueprint $table) {
        //   $table->decimal('price', 15, 6)->change();
        // });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('third_order_expense_category', function (Blueprint $table) {
            //
        });
    }

    private function dropTableIfExists(string $table): void
    {
        DB::statement('DROP TABLE IF EXISTS "'.$table.'" CASCADE');
    }

    private function tableExists(string $table): bool
    {
        $res = DB::selectOne(
            'select 1 as ok
               from pg_catalog.pg_tables
              where schemaname = current_schema() and tablename = ?
              limit 1',
            [$table],
        );

        return (bool) ($res?->ok ?? false);
    }
};
