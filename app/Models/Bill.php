<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'family_id',
    'title',
    'amount',
    'due_date',
    'recurrence',
    'status',
    'assigned_to',
    'created_by',
])]
class Bill extends Model
{
    use HasFactory;

    /**
     * Konversi tipe data atribut.
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_date' => 'date',
        ];
    }

    /**
     * Relasi ke keluarga pemilik tagihan.
     */
    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    /**
     * Relasi ke anggota yang ditugaskan membayar.
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Relasi ke pengguna pembuat tagihan.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relasi ke riwayat pembayaran tagihan.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(BillPayment::class, 'bill_id');
    }
}
