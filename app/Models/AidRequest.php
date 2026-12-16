<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['requester_id', 'category_id', 'title', 'quantity', 'urgency_level', 'location', 'request_status'])]
class AidRequest extends Model
{
    use HasFactory;

    protected $primaryKey = 'request_id';

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id', 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'category_id');
    }

    public function commitments(): HasMany
    {
        return $this->hasMany(Commitment::class, 'request_id', 'request_id');
    }

    public function activeCommitment(): HasOne
    {
        return $this->hasOne(Commitment::class, 'request_id', 'request_id')
            ->where('commitment_status', '<>', 'CANCELLED');
    }

    public function scopeOpen($query)
    {
        return $query->where('request_status', 'OPEN');
    }

    public function isOpen(): bool
    {
        return $this->request_status === 'OPEN';
    }
}
