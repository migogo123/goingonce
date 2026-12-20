<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Escrow extends Model
{
    protected $table = 'escrow';

    public $timestamps = false;

    protected $fillable = [
        'amount',
        'status',
        'receipt_date',
        'date_in',
        'date_out',
        'id_auction',
        'id_resolver',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'receipt_date' => 'datetime',
            'date_in' => 'datetime',
            'date_out' => 'datetime',
        ];
    }

    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class, 'id_auction');
    }
}