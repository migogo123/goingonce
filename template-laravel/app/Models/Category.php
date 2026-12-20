<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    // Nome real da tabela (o Laravel assumiria 'categories').
    protected $table = 'category';

    // A tabela não tem created_at/updated_at.
    public $timestamps = false;

    protected $fillable = ['name', 'description', 'id_parent'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'id_parent');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'id_parent')->orderBy('name');
    }
}
