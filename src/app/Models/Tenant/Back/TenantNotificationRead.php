<?php

// app/Models/Tenant/Back/TenantNotificationRead.php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;

class TenantNotificationRead extends BaseModel
{
    public $timestamps = false;

    protected $table = 'tenant_notification_reads';

    protected $fillable = ['notification_id', 'user_id', 'read_at'];
}
