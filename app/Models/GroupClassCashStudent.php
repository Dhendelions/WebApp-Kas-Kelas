<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupClassCashStudent extends Model
{
    protected $fillable = [
        'group_id',
        'name',
        'arrears_idr',
        'is_paid',
    ];

    protected function casts(): array
    {
        return [
            'arrears_idr' => 'integer',
            'is_paid' => 'boolean',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }
}
