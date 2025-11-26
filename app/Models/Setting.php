<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'display_name',
        'value',
        'type',
        'group',
        'description',
        'is_editable',
        'autoload',
    ];

    protected $casts = [
        'is_editable' => 'boolean',
        'autoload' => 'boolean',
    ];
}
