<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Question extends Model
{
    protected $table = 'question';

    public $timestamps = false;

    protected $fillable = [
        'question_text',
        'answer_text',
        'answer_date',
        'id_auction',
        'id_asker',
    ];

    protected function casts(): array
    {
        return [
            'question_date' => 'datetime',
            'answer_date' => 'datetime',
        ];
    }

    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class, 'id_auction');
    }

    public function asker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_asker');
    }

    public function isAnswered(): bool
    {
        return $this->answer_text !== null;
    }
}
