<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Report extends Model
{
    protected $table = 'report';

    //the table has no created_at / updated_at columns
    public $timestamps = false;

    protected $fillable = ['reason', 'description', 'id_reporter'];

    protected $casts = [
        'date' => 'datetime',
    ];

    //the user who made the report
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_reporter');
    }

    //the reported auction (table auction_report)
    public function auctions(): BelongsToMany
    {
        return $this->belongsToMany(Auction::class, 'auction_report', 'id_report', 'id_auction');
    }

    //the reported user (table user_report)
    public function reportedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_report', 'id_report', 'id_reported_user');
    }
}