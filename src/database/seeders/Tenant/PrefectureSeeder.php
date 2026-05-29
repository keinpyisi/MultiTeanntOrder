<?php

namespace Database\Seeders\Tenant;

use App\Http\Traits\DBTraits;
use App\Models\Base\Tenant;
use App\Models\Tenant\Back\Prefecture;
use Exception;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PrefectureSeeder extends Seeder
{
    use DBTraits;

    public static ?string $targetTenantName = null;

    public function __construct() {}

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        try {
            $this->changeDB('common');

            $query = Tenant::query();
            if (self::$targetTenantName) {
                $query->where('client_name', self::$targetTenantName);
            }
            $tenants = $query->get();

            DB::beginTransaction();
            foreach ($tenants as $tenant) {
                $this->createDataForTenant($tenant);
            }
            DB::commit();
        } catch (Exception $ex) {
            log_message('Error occurred during permission seeding: ', [
                'exception' => $ex->getMessage(),
            ]);
            DB::rollBack();
        } finally {
            $this->changeDB('common');
        }
    }

    public function createDataForTenant(Tenant $tenant)
    {
        $data = [
            ['prefecture_name' => '北海道'],
            ['prefecture_name' => '青森県'],
            ['prefecture_name' => '岩手県'],
            ['prefecture_name' => '宮城県'],
            ['prefecture_name' => '秋田県'],
            ['prefecture_name' => '山形県'],
            ['prefecture_name' => '福島県'],
            ['prefecture_name' => '茨城県'],
            ['prefecture_name' => '栃木県'],
            ['prefecture_name' => '群馬県'],
            ['prefecture_name' => '埼玉県'],
            ['prefecture_name' => '千葉県'],
            ['prefecture_name' => '東京都'],
            ['prefecture_name' => '神奈川県'],
            ['prefecture_name' => '新潟県'],
            ['prefecture_name' => '富山県'],
            ['prefecture_name' => '石川県'],
            ['prefecture_name' => '福井県'],
            ['prefecture_name' => '山梨県'],
            ['prefecture_name' => '長野県'],
            ['prefecture_name' => '岐阜県'],
            ['prefecture_name' => '静岡県'],
            ['prefecture_name' => '愛知県'],
            ['prefecture_name' => '三重県'],
            ['prefecture_name' => '滋賀県'],
            ['prefecture_name' => '京都府'],
            ['prefecture_name' => '大阪府'],
            ['prefecture_name' => '兵庫県'],
            ['prefecture_name' => '奈良県'],
            ['prefecture_name' => '和歌山県'],
            ['prefecture_name' => '鳥取県'],
            ['prefecture_name' => '島根県'],
            ['prefecture_name' => '岡山県'],
            ['prefecture_name' => '広島県'],
            ['prefecture_name' => '山口県'],
            ['prefecture_name' => '徳島県'],
            ['prefecture_name' => '香川県'],
            ['prefecture_name' => '愛媛県'],
            ['prefecture_name' => '高知県'],
            ['prefecture_name' => '福岡県'],
            ['prefecture_name' => '佐賀県'],
            ['prefecture_name' => '長崎県'],
            ['prefecture_name' => '熊本県'],
            ['prefecture_name' => '大分県'],
            ['prefecture_name' => '宮崎県'],
            ['prefecture_name' => '鹿児島県'],
            ['prefecture_name' => '沖縄県'],
        ];
        $this->createPrefecturesForTenant($tenant, $data);
    }

    /**
     * @param  iterable<array{prefecture_name:string}>  $rows
     *                                                         Keep payload minimal for speed. (DB default for del_flag recommended)
     */
    public function createPrefecturesForTenant(Tenant $tenant, iterable $rows, int $chunkSize = 1000): void
    {
        $this->changeDB($tenant->database);

        DB::connection()->disableQueryLog();

        DB::transaction(function () use ($rows, $chunkSize) {
            $buffer = [];

            foreach ($rows as $r) {
                $buffer[] = [
                    'prefecture_name' => $r['prefecture_name'],
                ];

                if (count($buffer) === $chunkSize) {
                    Prefecture::query()->insert($buffer); // fast, no model events
                    $buffer = [];
                }
            }

            if ($buffer) {
                Prefecture::query()->insert($buffer);
            }
        }, 1);
    }
}
