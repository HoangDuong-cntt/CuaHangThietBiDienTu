<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TradeInRequestHistory extends Model
{
    use HasFactory;

    protected $table = 'trade_in_request_histories';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'trade_in_request_id',
        'actor_id',
        'from_status',
        'to_status',
        'note',
    ];

    public function tradeInRequest(): BelongsTo
    {
        return $this->belongsTo(TradeInRequest::class, 'trade_in_request_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
