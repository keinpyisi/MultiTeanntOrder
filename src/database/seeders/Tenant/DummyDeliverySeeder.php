<?php

namespace Database\Seeders\Tenant;

use App\Http\Traits\DBTraits;
use App\Models\Base\Tenant;
use App\Models\Tenant\Back\Delivery;
use Exception;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DummyDeliverySeeder extends Seeder
{
    use DBTraits;

    public static ?string $targetTenantName = null;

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
                $this->createDummyDeliveryForTenant($tenant);
            }
            DB::commit();
        } catch (Exception $ex) {
            Log::error('Error occurred during dummy delivery seeding: '.$ex->getMessage());
            DB::rollBack();
        } finally {
            $this->changeDB('common');
        }
    }

    public function createDummyDeliveryForTenant(Tenant $tenant)
    {
        $this->changeDB($tenant->database);

        // Create or update the dummy delivery record
        Delivery::updateOrCreate(
            ['service_name' => 'Dummy Delivery'],
            [
                'service_name' => 'Dummy Delivery',
                'description' => 'Test delivery service using jsonplaceholder API',
                'api' => 'https://jsonplaceholder.typicode.com/posts/1',
                'method' => 'GET',
                'request_key' => 'test-key-12345',
                'param' => json_encode(['foo' => 'bar']),
                'del_flag' => 0,
            ]
        );

        Log::info("Seeded dummy delivery for tenant: {$tenant->client_name}");
    }
}
