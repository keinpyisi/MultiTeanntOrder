<?php

namespace App\Console\Commands\Tenant;

use App\Console\Commands\System\TenantCommand;
use App\Enums\DISK;
use App\Enums\NotiType;
use App\Http\Inputs\UserInput;
use App\Http\Jobs\BroadcastNotification;
use App\Http\Services\Tenant\Back\Json\UserService;
use App\Http\Traits\UtalityTraits;
use App\Mail\InfoMail;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class TestTenant extends TenantCommand
{
    use UtalityTraits;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenants:test {tenant : The tenant slug}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '特定のテナントに対してテストジョブを実行し、`queue:work` が正しく稼働しているかを確認します。';

    // Binding Service and Command
    protected UserService $userService;

    public function __construct(UserService $userService)
    {
        parent::__construct();
        $this->userService = $userService;
    }

    /**
     * {@inheritdoc}
     */
    public function handle()
    {
        $tenantSlug = $this->argument('tenant');

        return $this->executeTenantCommand($tenantSlug);
    }

    /**
     * {@inheritdoc}
     */
    protected function performCommand($tenant)
    {
        // Your command logic here
        $this->info('Running test operations for tenant: '.$tenant->database);

        // Example operations
        $this->info('Testing database connection...');
        try {
            $input = UserInput::fromArray(['per_page' => 100]);
            $users = $this->userService->index($input);
            $this->table(
                ['ID', 'LOGIN', 'Tenant ID'],
                $users->map(function ($user) {
                    return [$user->id, $user->login_id, $user->tenant_id];
                }),
            );
            $this->info('Users retrieved successfully!');
            // $logoPath = 'ascon/logo/logo.jpg';
            // if (Storage::disk(DISK::BACKEND->toString())->exists($logoPath)) {
            //   $mime = Storage::disk(DISK::BACKEND->toString())->mimeType($logoPath);
            //   $fileName = basename($logoPath);

            //   $mailable = new InfoMail($tenant, 'SUBJECT', 'TEST CONTENT', config('mail.from.address'));
            //   $mailable->attachFromStorageDisk(
            //     DISK::BACKEND->toString(), // disk name
            //     $logoPath, // relative file path on disk
            //     $fileName, // display name
            //     ['mime' => $mime], // MIME options
            //   );

            //   $data = $this->sendEmail(config('app.test_email', 'test@example.com'), $mailable);
            // } else {
            //   // $data = $this->sendEmail(
            //   //   config('app.test_email', 'test@example.com'),
            //   //   new InfoMail($tenant, 'SUBJECT', 'TEST CONTENT', config('mail.from.address')),
            //   // );
            // }
            // Testing Broadcast Notification Public
            // BroadcastNotification::dispatch(
            //   $tenant->database,
            //   1,
            //   [
            //     'type' => NotiType::ERROR->toString(),
            //     'title' => 'TITLE',
            //     'content' => 'CONTENT',
            //     'url' => 'https://www.google.com',
            //   ],
            //   false,
            // );

            //       $mailable = new \App\Mail\InfoMail(
            //   tenant: $tenant,
            //   subject: '【請求書】ご確認ください',
            //   content: "ご注文の概要をお送りします。\n詳細は以下のボタンからご確認ください。",
            //   sender: 'no-reply@example.com',
            //   meta_data: [
            //     'order' => [
            //       'order_no' => $order->order_no,
            //       'created_at' => (string) $order->created_at,
            //       'final_approval_date' => (string) $order->final_approval_date,
            //       'total_cost' => $order->total_cost,
            //       'total_tax' => $order->total_tax,
            //       'products' => $order->products?->map(fn($p)=>[
            //         'product' => ['product_name' => $p->product?->product_name],
            //         'price' => $p->price,
            //         'quantity' => $p->quantity,
            //         'delivery_date' => (string) $p->delivery_date,
            //       ])->values()->all() ?? [],
            //     ],
            //   ],
            //   attachment: [],
            //   buttons: [
            //     ['label'=>'注文を見る','url'=>route('orders.show', $order->id),'style'=>'primary'],
            //     ['label'=>'PDFを開く','url'=>$pdfUrl,'style'=>'secondary'],
            //     ['label'=>'キャンセル','url'=>route('orders.cancel', $order->id),'style'=>'danger'],
            //   ],
            // );

            $this->info('Database connection successful!');
            log_message('Database connection successful for tenant: '.$tenant->database);
        } catch (Exception $e) {
            $this->error('Database connection failed: '.$e->getMessage());

            return Command::FAILURE;
        }

        $this->info('Test completed successfully!');

        return Command::SUCCESS;
    }
}
