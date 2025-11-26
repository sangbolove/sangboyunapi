<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiLog extends Model
{
    protected $fillable = [
        'api_id',
        'user_id',
        'request_method',
        'request_path',
        'response_status',
        'response_time_ms',
        'request_payload',
        'response_payload',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'response_status' => 'integer',
        'response_time_ms' => 'integer',
        'request_payload' => 'array',
        'response_payload' => 'array',
    ];

    public function api(): BelongsTo
    {
        return $this->belongsTo(Api::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
