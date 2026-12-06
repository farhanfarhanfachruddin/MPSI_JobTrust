<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lamaran extends Model
{
    use HasFactory;

    protected $table = 'lamarans';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'lowongan_id',
        'lowongan_revisi_ke',
        'pencari_kerja_id',
        'cv_id',
        'surat_pengantar',
        'tanggal_lamar',
        'skor_kecocokan',
        'status',
        'alasan_penolakan',
        'catatan_perusahaan',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'lowongan_revisi_ke' => 'integer',
        'tanggal_lamar' => 'datetime',
        'skor_kecocokan' => 'float',
    ];

    public function lowongan(): BelongsTo
    {
        return $this->belongsTo(Lowongan::class, 'lowongan_id');
    }

    public function pencariKerja(): BelongsTo
    {
        return $this->belongsTo(PencariKerja::class, 'pencari_kerja_id');
    }

    public function cv(): BelongsTo
    {
        return $this->belongsTo(Cv::class, 'cv_id');
    }
}
