<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rating extends Model
{
    protected $table = 'rating';
    public $timestamps = false;
    protected $fillable = ['score', 'comment', 'id_auction', 'id_reviewer'];

    public function auction():BelongsTo{
        return $this->belongsTo(Auction::class,'id_auction');
    }

}
