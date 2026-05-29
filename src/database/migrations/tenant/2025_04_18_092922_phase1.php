<?php

use App\Models\Tenant\Back\Category;
use App\Models\Tenant\Back\City;
use App\Models\Tenant\Back\Delivery;
use App\Models\Tenant\Back\DeliveryTime;
use App\Models\Tenant\Back\ExpenseCategory;
use App\Models\Tenant\Back\ExpensesOrder;
use App\Models\Tenant\Back\Image;
use App\Models\Tenant\Back\Invoice;
use App\Models\Tenant\Back\Order;
use App\Models\Tenant\Back\OrderTenantDefine;
use App\Models\Tenant\Back\Paper;
use App\Models\Tenant\Back\PostingArea;
use App\Models\Tenant\Back\Prefecture;
use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\ProductCategory;
use App\Models\Tenant\Back\ProductStatus;
use App\Models\Tenant\Back\Status;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\StoreArea;
use App\Models\Tenant\Back\StoreGroup;
use App\Models\Tenant\Back\StoreTenantDefine;
use App\Models\Tenant\Back\Supplier;
use App\Models\Tenant\Back\Tax;
use App\Models\Tenant\Back\User;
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
        Schema::create('store_area', function (Blueprint $table) {
            $table->id('store_area_id')->comment('店舗エリアID');
            $table->string('store_area_name')->comment('店舗エリア名')->index();
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE store_area IS 'マスタ_店舗エリア'");
        Schema::create('prefecture', function (Blueprint $table) {
            $table->id('prefecture_id')->comment('市区町村ID');
            $table->string('prefecture_name')->comment('市区町村名')->index();
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE prefecture IS 'マスタ_都道府市区町村'");
        Schema::create('city', function (Blueprint $table) {
            $table->id('city_id')->comment('市町村ID');
            $table->string('city_name')->comment('市区町村名')->index();
            $table->foreignIdFor(Prefecture::class)->default('0')->comment('県ID');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE city IS 'マスタ_市区町村'");
        Schema::create('paper', function (Blueprint $table) {
            $table->id('paper_id')->comment('ID');
            $table->string('paper_name')->comment('用紙名称')->index();
            $table->string('paper_type')->comment('用紙種類')->index();
            $table->string('paper_size')->comment('用紙サイズ')->index();
            $table->string('printing_color_front')->nullable()->comment('印刷カラー_おもて面');
            $table->string('printing_color_back')->nullable()->comment('印刷カラー_うら面');
            $table->string('printing_machine')->nullable()->comment('印刷機');
            $table->integer('printing_unit_price')->nullable()->comment('印刷単価');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE paper IS 'マスタ_用紙'");
        Schema::create('tax', function (Blueprint $table) {
            $table->id('tax_id')->comment('消費税率ID');
            $table->string('tax_name')->comment('設定名');
            $table->integer('tax_percentage')->comment('税率')->index();
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE tax IS 'マスタ_消費税率'");
        Schema::create('delivery', function (Blueprint $table) {
            $table->id('delivery_id')->comment('配送業者ID');
            $table->string('service_name')->comment('配送業者名')->index(); // クロネコヤマト
            $table->string('description')->nullable()->comment('備考');
            $table->string('api')->nullable()->comment('配送業者のAPI'); // ※配送状況問合せAPIを想定
            $table->string('request_key')->nullable()->comment('配送業者のAPIキー'); // APIのアクセスキー
            $table->json('param')->nullable()->comment('配送業者のAPIパラメータ'); // APIで使うパラメータをJson化して保存
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE delivery IS 'マスタ_配送会社'");
        Schema::create('delivery_time', function (Blueprint $table) {
            $table->id('delivery_time_id')->comment('ID');
            $table->foreignIdFor(Delivery::class)->comment('配達業者ID');
            $table->string('delivery_time')->comment('時間')->index(); // 「AM中」「14時～16時」・・・
            $table->integer('delivery_time_cost')->comment('時間指定費用');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE delivery_time IS 'マスタ_配送時間指定'");
        Schema::create('posting_area', function (Blueprint $table) {
            $table->id('posting_area_id')->comment('ポスティングエリアID');
            $table->foreignIdFor(City::class)->comment('市区町村ID');
            $table->string('area_name')->comment('ポスティングエリア名')->index();
            $table->integer('household_count')->comment('世帯数');
            $table->string('latitude')->comment('緯度');
            $table->string('longitude')->comment('経度');
            $table->integer('posting_unit_price')->comment('ポスティング単価');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE posting_area IS 'マスタ_ポスティングエリア'");
        Schema::create('store', function (Blueprint $table) {
            $table->id('store_id')->comment('店舗ID');
            $table->foreignIdFor(City::class)->comment('県ID');
            $table->foreignIdFor(StoreArea::class)->comment('店舗エリアID');
            $table->foreignIdFor(Prefecture::class)->comment('市区町村ID');
            $table->string('store_cd')->comment('店舗コード')->index();
            $table->string('store_name')->comment('店舗名')->index();
            $table->string('store_official_name')->nullable()->comment('店舗正式名');
            $table->string('store_hours')->nullable()->comment('営業時間');
            $table->integer('monthly_price')->default(0)->comment('月間予算');
            $table->string('postal_code')->nullable()->comment('郵便番号')->index();
            $table->string('address')->nullable()->comment('番地以降');
            $table->string('latitude')->nullable()->comment('緯度');
            $table->string('longitude')->nullable()->comment('経度');
            $table->string('phone_no')->nullable()->comment('電話番号');
            $table->integer('store_delivery_price')->default(0)->comment('基本送料');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE store IS '店舗情報を登録する'");
        Schema::create('store_tenant_define', function (Blueprint $table) {
            $table->id('store_client_define_id')->comment('ID');
            $table->foreignIdFor(Store::class)->comment('店舗ID');
            for ($count = 1; $count <= StoreTenantDefine::total_items; $count++) {
                $table
                    ->string('item_'.$count)
                    ->nullable()
                    ->comment('任意項目'.$count);
            }
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE store_tenant_define IS 'マスタ_店舗テナント固有情報'");
        Schema::create('order', function (Blueprint $table) {
            $table->id('order_id')->comment('注文ID');
            $table->string('order_no')->unique()->comment('注文番号')->index();
            $table->dateTime('order_date')->comment('注文日時');
            $table->string('title')->nullable()->comment('チラシタイトル')->index();
            $table->date('chirashi_sale_start_date')->nullable()->comment('売出開始日');
            $table->date('chirashi_sale_end_date')->nullable()->comment('売出終了日');

            // Foreign keys
            // $table->foreignIdFor(Paper::class)->nullable()->comment('用紙ID');
            $table->boolean('will_do_posting')->default(false)->comment('ポスティング有無');

            $table->date('posting_delivery_start_date')->nullable()->comment('ポスティング開始日');
            $table->date('posting_delivery_end_date')->nullable()->comment('ポスティング終了日');
            $table->integer('store_total_unit')->nullable()->comment('店舗納品部数');
            $table->date('store_delivery_date')->nullable()->comment('店舗納品日');
            $table->foreignIdFor(DeliveryTime::class, 'delivery_time_id')->nullable()->comment('店舗納品時間指定');

            // Cost related fields
            $table->integer('estimate_posting_cost')->default(0)->comment('概算ポスティング費用');
            $table->integer('estimate_printing_cost')->default(0)->comment('概算印刷費用');
            $table->integer('estimate_delivery_cost')->default(0)->comment('概算送料');
            $table->integer('total_estimate_cost')->default(0)->comment('概算見積');
            $table->integer('posting_cost')->default(0)->comment('ポスティング費用');
            $table->integer('printing_cost')->default(0)->comment('印刷費用');
            $table->integer('delivery_cost')->default(0)->comment('送料');
            $table->integer('total_cost')->default(0)->comment('費用合計');

            // Tax and approval related
            $table->foreignIdFor(Tax::class)->nullable()->comment('消費税率');
            $table->date('data_register_end_date')->nullable()->comment('データ申請期限');
            $table->date('first_time_approval_date')->nullable()->comment('初回承認期限');
            $table->date('final_approval_date')->nullable()->comment('最終承認期限');

            // Relations
            // $table->foreignIdFor(Store::class)->nullable()->comment('店舗ID');
            $table->foreignIdFor(User::class)->nullable()->comment('作成ユーザーID');

            // Flags and timestamps
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement('COMMENT ON TABLE "order" IS \'発注情報\'');
        // Create a PostgreSQL sequence for order numbers
        DB::statement('
            CREATE SEQUENCE order_no_seq
            START 1
            INCREMENT 1
            MINVALUE 1
            OWNED BY NONE;
        ');

        // Add comment to the sequence
        DB::statement("
        COMMENT ON SEQUENCE order_no_seq IS '注文番号Sequence (e.g., O_0000001)';
    ");
        Schema::create('order_tenant_define', function (Blueprint $table) {
            $table->id('order_tenant_define_id')->comment('ID');
            $table->foreignIdFor(Order::class)->comment('発注ID');
            for ($count = 1; $count <= OrderTenantDefine::total_items; $count++) {
                $table
                    ->string('item_'.$count)
                    ->nullable()
                    ->comment('任意項目'.$count);
            }
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE order_tenant_define IS '発注テナント固有情報'");
        Schema::create('product', function (Blueprint $table) {
            $table->id('product_id')->comment('商品ID');
            $table->string('product_name')->comment('商品名')->index();
            $table->integer('chirashi_id')->nullable()->comment('チラシID'); // 奥田システムから
            $table->string('chirashi_thumbnail')->nullable()->comment('チラシサムネイル');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE product IS '発注商品'");
        Schema::create('product_paper', function (Blueprint $table) {
            $table->id('product_paper_id')->comment('ID');
            $table->foreignIdFor(Product::class)->comment('商品ID');
            $table->foreignIdFor(Paper::class)->nullable()->comment('用紙ID');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE product_paper IS '発注商品用紙管理'");
        Schema::create('product_tenant_define', function (Blueprint $table) {
            $table->id('product_tenant_define_id')->comment('ID');
            $table->foreignIdFor(Product::class)->comment('商品ID');
            for ($count = 1; $count <= 100; $count++) {
                $table
                    ->string('item_'.$count)
                    ->nullable()
                    ->comment('任意項目'.$count);
            }
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE product_tenant_define IS '発注商品テナント固有情報'");
        Schema::create('invoice', function (Blueprint $table) {
            $table->id('invoice_id')->comment('配送伝票ID');
            $table->foreignIdFor(Delivery::class)->comment('配送業者ID');
            $table->string('invoice_cd')->nullable()->comment('領収書コート');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement('CREATE SEQUENCE invoice_code_seq START 1;');
        // Add a comment to the sequence
        DB::statement("
    COMMENT ON SEQUENCE invoice_code_seq IS '領収書コートの作成Sequence (e.g., INV_00001)';
    ");
        DB::statement("COMMENT ON TABLE invoice IS '配送伝票'");
        Schema::create('order_has_status', function (Blueprint $table) {
            $table->id('order_status_id')->comment('ステータスID');
            $table->foreignIdFor(Order::class)->comment('発注ID');
            $table->text('order_status')->comment('ステータス名称');
            $table->text('status_type')->comment('ステータス種別'); // 「認証ステータス」「配送ステータス」...
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE order_has_status IS '発注ステータス'");
        Schema::create('order_has_invoice', function (Blueprint $table) {
            $table->id('invoice_order_id')->comment('ID');
            $table->foreignIdFor(Order::class)->comment('注文ID');
            $table->foreignIdFor(Invoice::class)->comment('領収書ID');
            $table->foreignIdFor(Product::class)->comment('商品ID');
            $table->text('delivery_slip_id')->nullable()->comment('伝票番号');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE order_has_invoice IS '領収書とオーダー管理'");
        Schema::create('store_has_user', function (Blueprint $table) {
            $table->id('user_store_id')->comment('ID');
            $table->foreignIdFor(User::class)->comment('ユーザーID');
            $table->foreignIdFor(Store::class)->comment('店舗ID');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE store_has_user IS '店舗とユーザーの管理'");
        Schema::create('order_has_product', function (Blueprint $table) {
            $table->id('product_order_id')->comment('ID');
            $table->foreignIdFor(Order::class)->comment('注文ID');
            $table->foreignIdFor(Product::class)->comment('商品ID');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE order_has_product IS '商品とオーダーの管理'");
        Schema::create('store_has_posting_area', function (Blueprint $table) {
            $table->id('store_posting_area_id')->comment('ID');
            $table->foreignIdFor(PostingArea::class)->comment('ポスティングエリアID');
            $table->foreignIdFor(Store::class)->comment('店舗ID');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE store_has_posting_area IS '店舗とポスティングエリア管理'");
        Schema::create('order_has_posting_area', function (Blueprint $table) {
            $table->id('order_posting_area_id')->comment('ID');
            $table->foreignIdFor(PostingArea::class)->comment('ポスティングエリアID');
            $table->foreignIdFor(Order::class)->comment('注文ID');
            $table->integer('posting_count')->default(0)->comment('ポスティング部数');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE order_has_posting_area IS '注文とポスティングエリア管理'");
        Schema::create('user_has_store_approval', function (Blueprint $table) {
            $table->id('approval_user_id')->comment('ID');
            $table->foreignIdFor(User::class)->comment('ユーザーID');
            $table->foreignIdFor(Store::class)->comment('店舗ID');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE user_has_store_approval IS '店舗別承認ユーザー管理'");
        Schema::create('order_has_approve', function (Blueprint $table) {
            $table->id('order_approve_id')->comment('ID');
            $table->foreignIdFor(Order::class)->comment('注文ID');
            $table->foreignIdFor(Store::class)->comment('店舗ID');
            $table->foreignIdFor(User::class)->comment('ユーザーID');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE order_has_approve IS '注文別承認ユーザー管理'");
        Schema::create('order_log', function (Blueprint $table) {
            $table->id('log_id')->comment('ロールD');
            $table->foreignIdFor(Order::class)->comment('注文ID');
            $table->foreignIdFor(User::class)->comment('ユーザーID');
            $table->string('descriptions')->comment('詳細');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE order_log IS '注文システム処理のログ'");
        Schema::create('store_group', function (Blueprint $table) {
            $table->id('store_group_id')->comment('店番グループID');
            $table->string('group_name')->comment('店番グループ名前')->index();
            $table->string('note')->comment('備考');
            $table->boolean('del_flag')->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE store_group IS '店番グループマスタ'");
        // UPDATE
        Schema::table('store', function (Blueprint $table) {
            $table->foreignIdFor(StoreGroup::class)->nullable()->comment('店番グループID');
        });
        Schema::create('supplier', function (Blueprint $table) {
            $table->id('supplier_id')->comment('業者ID');
            $table->string('supplier_key')->unique()->comment('業者キー')->index();
            $table->string('supplier_name')->comment('業者名前')->index();
            $table->string('note')->nullable()->comment('備考');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE supplier IS '業者マスタ'");
        DB::statement('
            CREATE SEQUENCE supplier_key_seq
            START 1
            INCREMENT 1
            MINVALUE 1
            OWNED BY NONE;
        ');

        // Add a helpful comment
        DB::statement("
        COMMENT ON SEQUENCE supplier_key_seq IS '業者キーSequence (e.g., M_0000001)';
        ");
        // UPDATE
        Schema::table('users', function (Blueprint $table) {
            $table->foreignIdFor(Supplier::class)->nullable()->comment('業者ID');
        });
        Schema::create('expense_category', function (Blueprint $table) {
            $table->id('expense_category_id')->comment('経費種別ID');
            $table->string('expenses_category_name')->index();
            $table->string('note')->nullable();
            $table->boolean('del_flag')->default(false);
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE expense_category IS '経費種別マスタ'");
        // UPDATE
        Schema::table('order', function (Blueprint $table) {
            $table->foreignIdFor(ExpenseCategory::class)->nullable()->comment('経費種別ID');
        });
        Schema::create('third_party_order', function (Blueprint $table) {
            $table->id('third_party_order_order_id')->comment('外部システム注文ID');
            $table->string('order_no')->unique()->comment('外部システム注文番号')->index();
            $table->dateTime('order_date')->comment('外部システム注文日時');
            $table->string('title')->nullable()->comment('外部システムチラシタイトル');
            $table->integer('total_cost')->default(0)->comment('外部システム費用合計');

            // Tax and approval related
            $table->foreignIdFor(Tax::class)->nullable()->comment('外部システム消費税率');

            // Relations
            $table->foreignIdFor(Store::class)->nullable()->comment('店舗ID');
            $table->foreignIdFor(User::class)->nullable()->comment('作成ユーザーID');
            $table->foreignIdFor(ExpenseCategory::class)->nullable()->comment('経費種別ID');
            // Flags and timestamps
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement('COMMENT ON TABLE "third_party_order" IS \'外部システム注文歴マスタ\'');
        // Create a sequence for TO order numbers
        DB::statement('
     CREATE SEQUENCE to_order_no_seq
     START 1
     INCREMENT 1
     MINVALUE 1
     OWNED BY NONE;
    ');

        // Add a comment to document its purpose
        DB::statement("
        COMMENT ON SEQUENCE to_order_no_seq IS '外部システム注文番号Sequence like TO_0000001';
    ");
        Schema::create('order_has_store', function (Blueprint $table) {
            $table->id('order_store_id')->comment('ID');
            $table->foreignIdFor(Order::class)->comment('注文ID');
            $table->foreignIdFor(Store::class)->comment('店舗ID');
            $table->string('address')->nullable()->comment('宛名');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE order_has_store IS '注文店舗管理'");
        Schema::create('inventory', function (Blueprint $table) {
            $table->id('inventory_id')->comment('ID');
            $table->foreignIdFor(Product::class)->comment('商品ID');
            $table->string('product_cd')->nullable()->comment('商品コード')->index();
            $table->integer('size')->default(0)->comment('入庫数');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
            $table->foreignId('created_user')->nullable()->constrained('users');
            $table->foreignId('updated_user')->nullable()->constrained('users');
        });
        DB::statement("COMMENT ON TABLE inventory IS '在庫管理'");
        Schema::create('category', function (Blueprint $table) {
            $table->id('category_id')->comment('ID');
            $table->string('category_cd')->nullable()->comment('カテゴリーコード')->index();
            $table->string('category_name')->nullable()->comment('カテゴリー名');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE category IS '商品カテゴリー'");
        Schema::create('product_status', function (Blueprint $table) {
            $table->id('product_status_id')->comment('注文受付状態ID');
            $table->string('product_status')->nullable()->comment('注文受付状態')->index();
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE product_status IS '注文受付状態マスタ'");
        // UPDATE
        Schema::table('product', function (Blueprint $table) {
            $table->string('size')->nullable()->comment('サイズ');
            $table->foreignIdFor(Supplier::class)->nullable()->comment('業者ID');
            // $table->foreignIdFor(Inventory::class)->nullable()->comment('在庫ID');
            $table->string('product_cd')->comment('商品コード')->index();
            $table->integer('inventory')->comment('在庫数');
            $table->integer('shipping_days')->nullable()->comment('発送日数');
            $table->integer('lots')->nullable()->comment('ロット数');
            $table->string('material')->nullable()->comment('材質');
            $table->foreignIdFor(ProductStatus::class)->nullable()->comment('注文受付状態ID');
            // これは　ログイン時点で　在庫数が　安全在庫数を下回ったら　メールで　通知する　というもの
            $table->integer('safety_inventory')->default(0)->comment('安全在庫数');
        });
        Schema::create('image', function (Blueprint $table) {
            $table->id('image_id')->comment('画像ID');
            $table->string('image_filename')->nullable()->comment('画像ファイル名')->index();
            $table->string('image_filesize')->nullable()->comment('画像ファイルサイズ');
            $table->string('image_fileext')->nullable()->comment('画像Ext');
            $table->string('image_size')->nullable()->comment('画像サイズ');
            $table->string('dl_file')->nullable()->comment('ダウンロードファイル');
            $table->string('thumbnail_path')->nullable()->comment('サムネイル');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE image IS '画像マスタ'");
        Schema::create('product_has_image', function (Blueprint $table) {
            $table->id('product_image_id')->comment('商品画像ID');
            $table->foreignIdFor(Product::class)->nullable()->comment('商品ID');
            $table->foreignIdFor(Image::class)->nullable()->comment('画像ID');
            $table->integer('display_order')->nullable()->comment('表示順');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE product_has_image IS '商品画像'");
        Schema::create('product_has_category', function (Blueprint $table) {
            $table->id('pcs_id')->comment('商品カテゴリーID');
            $table->foreignIdFor(Product::class)->nullable()->comment('商品ID');
            $table->foreignIdFor(Category::class, 'category_id_1')->nullable()->comment('1階層');
            $table->foreignIdFor(Category::class, 'category_id_2')->nullable()->comment('2階層');
            $table->foreignIdFor(Category::class, 'category_id_3')->nullable()->comment('3階層');
            $table->foreignIdFor(Category::class, 'category_id_4')->nullable()->comment('4階層');
            $table->foreignIdFor(Category::class, 'category_id_5')->nullable()->comment('5階層');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE product_has_category IS '商品カテゴリー'");
        Schema::create('product_has_category_store_group', function (Blueprint $table) {
            $table->id('pcs_id')->comment('商品カテゴリー店舗グループID');
            $table->foreignIdFor(ProductCategory::class)->nullable()->comment('商品ID');
            $table->foreignIdFor(StoreGroup::class)->nullable()->comment('店舗グループID');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE product_has_category_store_group IS '商品カテゴリー店舗グループ'");
        // UPDATE
        // Drop the existing foreign key column referencing 'order_id'
        Schema::table('order_log', function (Blueprint $table) {
            // $table->dropForeign(['order_order_id']); // Drop foreign key constraint if exists
            $table->dropColumn('order_order_id'); // Drop the column
        });
        Schema::table('order_log', function (Blueprint $table) {
            $table->string('order_no')->nullable()->comment('注文番号');
            $table
                ->foreign('order_no')
                ->references('order_no') // Reference the 'order_no' column in the 'orders' table
                ->on('order') // Table where 'order_no' is located
                ->onDelete('cascade'); // Define behavior on delete (cascade in this case)
        });
        // UPDATE
        Schema::table('third_party_order', function (Blueprint $table) {
            // $table->dropForeign(['order_order_id']); // Drop foreign key constraint if exists
            $table->dropColumn('store_store_id'); // Drop the column
        });
        Schema::create('third_order_has_store', function (Blueprint $table) {
            $table->id('third_order_store_id')->comment('ID');
            $table->foreignIdFor(ExpensesOrder::class)->comment('注文ID');
            $table->foreignIdFor(Store::class)->comment('店舗ID');
            $table->string('address')->nullable()->comment('宛名')->index();
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE third_order_has_store IS '外部注文店舗管理'");
        Schema::create('third_order_tenant_define', function (Blueprint $table) {
            $table->id('third_order_tenant_define_id')->comment('ID');
            $table->foreignIdFor(ExpensesOrder::class)->comment('外部発注ID');
            for ($count = 1; $count <= 100; $count++) {
                $table
                    ->string('item_'.$count)
                    ->nullable()
                    ->comment('任意項目'.$count);
            }
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE third_order_tenant_define IS '外部発注テナント固有情報'");
        Schema::create('status', function (Blueprint $table) {
            $table->id('status_id')->comment('ステータスID');
            $table->text('status')->comment('ステータス名称')->index();
            $table->text('status_type')->comment('ステータス種別'); // 「認証ステータス」「配送ステータス」...
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE status IS 'ステータスマスタ'");
        // UPDATE
        Schema::table('order_has_status', function (Blueprint $table) {
            // 既存のカラムを削除
            $table->dropColumn(['order_status', 'status_type']);

            // Status::classへの外部キーを追加
            $table->foreignIdFor(Status::class)->comment('ステータスID');
        });

        Schema::create('category_relationships', function (Blueprint $table) {
            $table->id('cat_relation_id')->comment('商品カテゴリーID');
            $table->foreignIdFor(Category::class, 'category_id')->nullable()->comment('カテゴリーID');
            $table->foreignIdFor(Category::class, 'parent_category_id')->nullable()->comment('親カテゴリ');
            $table->foreignIdFor(Category::class, 'child_category_id')->nullable()->comment('子カテゴリ');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE category_relationships IS 'カテゴリー階層関係'");

        Schema::create('cart', function (Blueprint $table) {
            $table->id('cart_id')->comment('カートID');
            $table->foreignIdFor(User::class)->comment('ログインユーザーID');
            $table->foreignIdFor(Product::class)->comment('商品ID');
            $table->integer('quantity')->default(0)->comment('数量');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE cart IS '商品カート'");

        Schema::create('dept', function (Blueprint $table) {
            $table->id('dept_id')->comment('部門ID');
            $table->string('dept_cd')->nullable()->comment('部門コード')->index();
            $table->string('dept_name')->index();
            $table->string('note')->nullable();
            $table->boolean('del_flag')->default(false);
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE dept IS '部門マスタ'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
