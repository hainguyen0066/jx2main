<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameKickLog extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'name',
        'by',
        'reason',
        'nonce',
        'api_id',
        'code',
        'result',
        'msg',
        'gs_id',
        'role_name',
        'note',
        'target',
        'reused',
        'raw_response',
    ];

    protected function casts(): array
    {
        return [
            'reused'       => 'boolean',
            'raw_response' => 'array',
            'gs_id'        => 'integer',
            'api_id'       => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isSuccess(): bool
    {
        return $this->code === '1';
    }

    public function isPending(): bool
    {
        return $this->code === '0';
    }

    public function isFailed(): bool
    {
        return $this->code === '2' || empty($this->code);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->code) {
            '1'     => 'Đã kick',
            '0'     => 'Đang xử lý',
            '2'     => 'Không thành công',
            default => 'Chưa rõ',
        };
    }
}
