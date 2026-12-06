<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Lowongan extends Model
{
    use HasFactory;

    public const SISTEM_KERJA_OPTIONS = [
        'WFO',
        'WFH',
        'Hybrid',
        'Penempatan Luar Kota',
    ];

    public const JENIS_KERJA_OPTIONS = [
        'Full-time',
        'Part-time',
        'Kontrak',
        'Magang',
    ];

    protected $table = 'lowongans';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'perusahaan_id',
        'judul',
        'jumlah_kebutuhan',
        'deskripsi',
        'tanggung_jawab',
        'jurusan_pendidikan',
        'soft_skills',
        'terbuka_fresh_graduate',
        'gaji_min',
        'gaji_max',
        'tunjangan_fasilitas',
        'lokasi_kerja',
        'sistem_kerja',
        'jenis_kerja',
        'jam_kerja',
        'masa_kontrak',
        'dokumen_persyaratan',
        'kontak_pendaftaran',
        'tahapan_seleksi',
        'batas_waktu',
        'status',
        'revisi_ke',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'batas_waktu' => 'date',
        'jumlah_kebutuhan' => 'integer',
        'soft_skills' => 'array',
        'terbuka_fresh_graduate' => 'boolean',
        'gaji_min' => 'integer',
        'gaji_max' => 'integer',
        'revisi_ke' => 'integer',
    ];

    public function perusahaan(): BelongsTo
    {
        return $this->belongsTo(Perusahaan::class, 'perusahaan_id');
    }

    public function kriteria(): HasOne
    {
        return $this->hasOne(KriteriaLowongan::class, 'lowongan_id');
    }

    public function verifikasiLowongans(): HasMany
    {
        return $this->hasMany(VerifikasiLowongan::class, 'lowongan_id');
    }

    public function lamarans(): HasMany
    {
        return $this->hasMany(Lamaran::class, 'lowongan_id');
    }

    public function laporanPengaduans(): HasMany
    {
        return $this->hasMany(LaporanPengaduan::class, 'lowongan_id');
    }

    public function formattedSalary(): string
    {
        $min = $this->gaji_min ? (int) $this->gaji_min : null;
        $max = $this->gaji_max ? (int) $this->gaji_max : null;

        if ($min !== null && $max !== null && $max > $min) {
            return 'Rp'.number_format($min, 0, ',', '.').' – Rp'.number_format($max, 0, ',', '.').' / bulan';
        }

        if ($min !== null) {
            return 'Rp'.number_format($min, 0, ',', '.').' / bulan';
        }

        if ($max !== null) {
            return 'Hingga Rp'.number_format($max, 0, ',', '.').' / bulan';
        }

        return 'Kompetitif';
    }

    public function canBeReappliedBy(?Lamaran $lamaran): bool
    {
        if ($lamaran === null || $this->status !== 'Terpublikasi') {
            return false;
        }

        if (! in_array($lamaran->status, ['Ditolak Otomatis', 'Ditolak Manual'], true)) {
            return false;
        }

        return (int) ($this->revisi_ke ?? 1) > (int) ($lamaran->lowongan_revisi_ke ?? 1);
    }
}
