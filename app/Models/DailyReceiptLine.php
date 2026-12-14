<?php

namespace App\Models;

use App\Enums\VatRate;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyReceiptLine extends Model
{
    use HasFactory;

    protected $table = 'daily_receipt_lines';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'vat_rate' => VatRate::class,
            'position' => 'integer',
            'gross_cents' => 'integer',
            'taxable_cents' => 'integer',
            'vat_cents' => 'integer',
        ];
    }

    public function day(): BelongsTo
    {
        return $this->belongsTo(DailyReceipt::class, 'daily_receipt_id');
    }

    public function lineTotalCents(): int
    {
        return (int) $this->gross_cents;
    }
}
