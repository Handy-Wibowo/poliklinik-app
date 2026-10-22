<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Periksa extends Model
{
    protected $table = 'periksa';

    protected $fillable = [
        'id_daftar_poli',
        'tgl_periksa',
        'catatan',
        'biaya_periksa',
        'status_pembayaran',
        'bukti_pembayaran',
        'diverifikasi_pada',
        'diverifikasi_oleh',
    ];

    protected $casts = [
        'tgl_periksa' => 'datetime',
        'diverifikasi_pada' => 'datetime',
    ];

    public const STATUS_BELUM = 'belum';
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_LUNAS = 'lunas';

    public function daftarPoli()
    {
        return $this->belongsTo(DaftarPoli::class, 'id_daftar_poli');
    }

    public function detailPeriksas()
    {
        return $this->hasMany(DetailPeriksa::class, 'id_periksa');
    }
}
