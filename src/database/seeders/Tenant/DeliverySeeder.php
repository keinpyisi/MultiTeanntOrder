<?php

namespace Database\Seeders\Tenant;

use App\Http\Traits\DBTraits;
use App\Models\Base\Tenant;
use App\Models\Tenant\Back\Delivery;
use Exception;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DeliverySeeder extends Seeder
{
    use DBTraits;

    public static ?string $targetTenantName = null;

    public function __construct() {}

    /**
     * Run the database seeds.
     *
     * This seeder populates the delivery table with data from fuji.delivery
     * Backup of original Delivery model: app/Models/Tenant/Back/Delivery.php.bak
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
            log_message('Error occurred during delivery seeding: ', [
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
            [
                'delivery_id' => 1,
                'service_name' => '郵便局',
                'description' => null,
                'api' => 'https://www.post.japanpost.jp/receive/tracking_table.php?requestNo1={{code}}',
                'request_key' => null,
                'param' => null,
                'method' => '',
                'del_flag' => false,
            ],
            [
                'delivery_id' => 2,
                'service_name' => 'ヤマト運輸',
                'description' => null,
                'api' => 'https://toi.kuronekoyamato.co.jp/cgi-bin/tneko',
                'request_key' => null,
                'param' => ['main:no1' => '{{code}}'],
                'method' => 'POST',
                'del_flag' => false,
            ],
            [
                'delivery_id' => 3,
                'service_name' => '佐川宅急便',
                'description' => null,
                'api' => 'https://k2k.sagawa-exp.co.jp/p/sagawa/web/okurijoinput.jsp',
                'request_key' => null,
                'param' => ['main:no1' => '{{code}}'],
                'method' => 'POST',
                'del_flag' => false,
            ],
        ];

        $this->changeDB($tenant->database);

        foreach ($data as $record) {
            Delivery::updateOrCreate(
                ['delivery_id' => $record['delivery_id']],
                $record
            );
        }
    }
}
