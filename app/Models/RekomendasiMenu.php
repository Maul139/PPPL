<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RekomendasiMenu extends Model
{
    protected $fillable = [
        'mahasiswa_id', 'ahli_gizi_id', 'menu_id', 'kebutuhan_kalori', 'nilai_gizi',
        'estimasi_biaya', 'kesesuaian_alergi', 'kesesuaian_preferensi', 'tanggal_pembuatan',
    ];

    public function menu()
    {
        return $this->belongsTo(MenuKantin::class, 'menu_id');
    }
}
