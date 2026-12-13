<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Ump extends Model
{
    protected $table = 'ump';

    protected $fillable = [
        'pencairan_id',
        'tgl_terima',
        'tujuan',
        'pj_id',
        'jumlah_total',
        'total_penggunaan',
        'saldo',
        'pembulatan',
        'kekurangan',
        'status',
        'jatuh_tempo',
        'verifikasi_keuangan_at',
        'verifikasi_keuangan_oleh',
        'verifikasi_keuangan_catatan',
    ];

    protected function casts(): array
    {
        return [
            'tgl_terima' => 'date',
            'jatuh_tempo' => 'date',
            'jumlah_total' => 'integer',
            'total_penggunaan' => 'integer',
            'saldo' => 'integer',
            'pembulatan' => 'integer',
            'kekurangan' => 'integer',
            'verifikasi_keuangan_at' => 'datetime',
        ];
    }

    public function pencairan(): BelongsTo
    {
        return $this->belongsTo(Pencairan::class, 'pencairan_id');
    }

    public function pj(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pj_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(UmpItem::class, 'ump_id');
    }

    public function penerima(): HasMany
    {
        return $this->hasMany(UmpPenerima::class, 'ump_id');
    }

    public function penerimaUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'ump_penerima')->withTimestamps();
    }

    public function approvals(): MorphMany
    {
        return $this->morphMany(Approval::class, 'approvable');
    }

    public function lampiran(): MorphMany
    {
        return $this->morphMany(Lampiran::class, 'attachable');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifikasi_keuangan_oleh');
    }

    /**
     * Label dan gaya badge untuk status Laporan (UMP).
     *
     * @return array{label: string, class: string}
     */
    public static function statusBadge(string $status, ?self $ump = null): array
    {
        if ($status === 'ttd_manager_keuangan') {
            if ($ump !== null && $ump->verifikasi_keuangan_at === null) {
                return [
                    'label' => 'Menunggu Verifikasi Keuangan',
                    'class' => 'bg-md-warning-container text-md-on-warning-container border-md-warning-outline',
                ];
            }

            return [
                'label' => 'Menunggu TTD Mgr Keuangan',
                'class' => 'bg-md-primary-container text-md-on-primary-container border-md-primary/25',
            ];
        }

        return match ($status) {
            'draft' => [
                'label' => 'Draft',
                'class' => 'bg-md-surface-container text-md-on-surface-variant border-md-outline-variant',
            ],
            'perlu_perbaikan' => [
                'label' => 'Perlu Perbaikan',
                'class' => 'bg-md-warning-container text-md-on-warning-container border-md-warning-outline',
            ],
            'ttd_pj' => [
                'label' => 'Menunggu Diperiksa',
                'class' => 'bg-md-primary-container text-md-on-primary-container border-md-primary/25',
            ],
            'ttd_kepala_keuangan' => [
                'label' => 'Menunggu TTD Kepala Keuangan',
                'class' => 'bg-md-secondary-container text-md-on-secondary-container border-md-outline-variant',
            ],
            'dibatalkan' => [
                'label' => 'Void',
                'class' => 'bg-md-error-container text-md-on-error-container border-md-error/30',
            ],
            'selesai' => [
                'label' => 'Selesai',
                'class' => 'bg-md-tertiary-container text-md-on-tertiary-container border-md-tertiary/25',
            ],
            default => [
                'label' => ucfirst(str_replace('_', ' ', $status)),
                'class' => 'bg-md-surface-container text-md-on-surface-variant border-md-outline-variant',
            ],
        };
    }
}
