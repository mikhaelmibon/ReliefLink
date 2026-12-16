<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['provider_id', 'request_id', 'commitment_status', 'committed_at', 'in_transit_at', 'delivered_at', 'cancelled_at'])]
class Commitment extends Model
{
    use HasFactory;

    protected $primaryKey = 'commitment_id';

    public $timestamps = false;

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id', 'user_id');
    }

    public function aidRequest(): BelongsTo
    {
        return $this->belongsTo(AidRequest::class, 'request_id', 'request_id');
    }

    public function isActive(): bool
    {
        return $this->commitment_status !== 'CANCELLED';
    }

    protected function casts(): array
    {
        return [
            'committed_at' => 'datetime',
            'in_transit_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }
}
