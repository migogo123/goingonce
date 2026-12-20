<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// Import Eloquent relationship classes.
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    // Disable default created_at and updated_at timestamps for this model.
    public $timestamps  = false;

    // A tabela users não tem coluna remember_token.
    protected $rememberTokenName = '';

    /**
     * The attributes that are mass assignable.
     *
     * Only these fields may be filled using methods like create() or update().
     * This protects against mass-assignment vulnerabilities.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'bio',
        'profile_picture'
    ];

    /**
     * The attributes that should be hidden when serializing the model
     * (e.g., to arrays or JSON).
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
    ];

    /**
     * The attributes that should be cast to a specific type.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Ensures password is always hashed automatically when set.
            'password' => 'hashed',
            'registration_date'=> 'datetime',
        ];
    }

    public function auctions(): HasMany
    {
        return $this->hasMany(Auction::class,'id_owner');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class, 'id_bidder');
    }

    public function bidding_history()
    {
        return $this->bids()
            ->with(['auction.category', 'auction.images', 'auction.winner'])
            ->orderByDesc('timestamp')
            ->get();
    }

    public function avg_ratings(){
        $rating=0;
        $index=0;
        foreach ($this->auctions()->with('rating')->get() as $auction){
            if($auction->rating){
                $rating += $auction->rating->score;
                $index+=1;
            }
        }
        if($index!=0)$rating/=$index;

        return [$rating,$index];
    }

    public function active_auctions(){
        $active_auctions = $this->auctions()->where('status','Active')->with('category','images')->withCount('bids')->orderBy('end_date')->get();
        return $active_auctions;
    }

    public function my_auctions(){
        $my_auctions = $this->auctions()->with('category','images')->withCount('bids')->orderBy('end_date')->get()->groupBy('status');
        return $my_auctions;
    }

    public function my_notifications(): HasMany{
        return $this->hasMany(Notification::class,'id_recipient')->orderByDesc('date');
    }

    public function unreadNotificationsCount(){
        return $this->my_notifications()->where('is_read',false)->count();
    }

    public function follows(): BelongsToMany{
        return $this->belongsToMany(Auction::class,'watchlist','id_users','id_auction');
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(Block::class, 'id_blocked_user');
    }

    public function isBlocked(): bool
    {
        return $this->blocks()
            ->where(function ($query) {
                $query->whereNull('unblock_date')
                    ->orWhere('unblock_date', '>', now());
            })
            ->exists();
    }

}
