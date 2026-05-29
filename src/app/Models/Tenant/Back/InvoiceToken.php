<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;

class InvoiceToken extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'invoice_tokens';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['code', 'token_hash', 'token_encrypted', 'order_no', 'expires_at', 'used_at'];

    protected $casts = [
        'used_at' => 'datetime',
    ];
}
