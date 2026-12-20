<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Block extends Model
{
    protected $table = 'block';

    public $timestamps = false;

    protected $fillable = [
        'reason',
        'unblock_date',
        'id_admin',
        'id_blocked_user',
    ];

    protected function casts(): array
    {
        return [
            'block_date' => 'datetime',
            'unblock_date' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_blocked_user');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Administrator::class, 'id_admin');
    }
}
