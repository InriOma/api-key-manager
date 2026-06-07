<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'audit_logs';
    public $timestamps = false;

    protected $fillable = [
        'merchant_id',
        'action',
        'payload',
    ];

    protected $casts = [
        'payload' => 'json',
    ];
}
