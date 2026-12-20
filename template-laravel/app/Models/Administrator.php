<?php

namespace App\Models;

// Estende o User "autenticável" do Laravel (e não Model) para poder ser usado
// pelo guard 'admin' definido em config/auth.php.
use Illuminate\Foundation\Auth\User as Authenticatable;

class Administrator extends Authenticatable
{
    // Nome real da tabela (o Laravel assumiria 'administrators').
    protected $table = 'administrator';

    // A tabela não tem created_at/updated_at.
    public $timestamps = false;

    // A tabela não tem coluna remember_token.
    protected $rememberTokenName = '';

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    // Nunca incluir a password quando o model é convertido em array/JSON.
    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            // Faz hash automático da password quando é atribuída.
            'password' => 'hashed',
        ];
    }
}
