<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'description',
    'finance_visibility',
    'created_by',
])]
class Family extends Model
{
    use HasFactory;

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): HasMany
    {
        return $this->hasMany(FamilyMember::class, 'family_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'family_members')
            ->withPivot(['id', 'role', 'status', 'joined_at'])
            ->withTimestamps();
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(FamilyInvitation::class, 'family_id');
    }

    public function financeCategories(): HasMany
    {
        return $this->hasMany(FinanceCategory::class, 'family_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'family_id');
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class, 'family_id');
    }
}
