<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogAudit extends Model
{
    protected $fillable = ['user_id', 'aktivitas', 'waktu'];

    protected $casts = ['waktu' => 'datetime'];

    public static function catat(int $userId, string $aktivitas): void
    {
        static::create(['user_id' => $userId, 'aktivitas' => $aktivitas, 'waktu' => now()]);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
