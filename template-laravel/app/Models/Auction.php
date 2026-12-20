<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Auction extends Model
{
    // Nome real da tabela no PostgreSQL (o Laravel por defeito assumiria 'auctions').
    protected $table = 'auction';

    // A tabela 'auction' não tem colunas created_at / updated_at.
    public $timestamps = false;

    // Campos permitidos para criação/atualização em massa (proteção contra Mass Assignment).
    protected $fillable = [
        'title',
        'description',
        'starting_price',
        'current_price',
        'min_increment',
        'item_condition',
        'status',
        'start_date',
        'scheduled_end_date',
        'end_date',
        'last_edit_date',
        'id_owner',
        'id_category',
        'id_stopped_by',
    ];

    // Conversão automática de tipos (datas para objetos Carbon, preços para inteiros).
    protected function casts(): array
    {
        return [
            'starting_price' => 'integer',
            'current_price' => 'integer',
            'min_increment' => 'integer',
            'start_date' => 'datetime',
            'scheduled_end_date' => 'datetime',
            'end_date' => 'datetime',
            'last_edit_date' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_owner');
    }

    public function stoppedBy(): BelongsTo
    {
        return $this->belongsTo(Administrator::class, 'id_stopped_by');
    }

    public function rating(): HasOne
    {
        return $this->hasOne(Rating::class, 'id_auction');
    }

    public function escrow(): HasOne
    {
        return $this->hasOne(Escrow::class, 'id_auction');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_winner');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'id_category');
    }

    public function images(): HasMany
    {
        return $this->hasMany(AuctionImage::class, 'id_auction')->orderBy('id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(AuctionNotification::class, 'id_auction');
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'watchlist', 'id_auction', 'id_users');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class, 'id_auction')
            ->orderByDesc('amount')
            ->orderByDesc('timestamp');
    }

    // Public questions on the auction page, newest first (US57)
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'id_auction')
            ->orderByDesc('question_date')
            ->orderByDesc('id');
    }

    public function effectivePrice(): int
    {
        return $this->current_price ?? $this->starting_price;
    }

    public function minNextBid(): int
    {
        if ($this->current_price === null) {
            return $this->starting_price;
        }

        return $this->current_price +$this->min_increment;
    }

    public function displayPrice(): int
    {
        return $this->current_price ?? $this->starting_price;
    }

    public function endsLabel(): string
    {
        if ($this->end_date === null || $this->end_date->isPast()) {
            return 'Ended';
        }

        // minutos que faltam para acabar
        $minutes = now()->diffInMinutes($this->end_date);

        if ($minutes < 60) {
            return 'Ends in ' . (int) ceil($minutes) . ' min';
        }

        $hours = (int) floor($minutes / 60);

        if ($hours < 48) {
            return "Ends in {$hours} h";
        }

        return 'Ends in ' . intdiv($hours, 24) . ' days';
    }
}
