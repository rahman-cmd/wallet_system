<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Wallet extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'token',
        'masked',
        'balance',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function getTokenAttribute($value)
    {
        return $value ? Crypt::decryptString($value) : null;
    }

    public function setTokenAttribute($value)
    {
        $this->attributes['token'] = $value ? Crypt::encryptString($value) : null;
    }
}
