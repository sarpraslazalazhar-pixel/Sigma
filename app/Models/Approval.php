<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Approval extends Model
{
    protected $table = 'approvals';

    protected $fillable = [
        'approvable_type',
        'approvable_id',
        'siklus',
        'tahap',
        'keputusan',
        'approver_id',
        'signer_name',
        'signer_jabatan',
        'signed_at',
        'recorded_by',
        'catatan',
        'signature_status',
        'expected_signer_id',
        'signature_confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'siklus' => 'integer',
            'signed_at' => 'datetime',
            'signature_confirmed_at' => 'datetime',
        ];
    }

    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function expectedSigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'expected_signer_id');
    }

    public function isPendingSignatureConfirmation(): bool
    {
        return $this->signature_status === 'pending_confirmation';
    }
}
