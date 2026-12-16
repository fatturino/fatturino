<?php

namespace App\Models;

use App\Enums\DailyReceiptStatus;
use App\Enums\FiscalRegime;
use App\Enums\VatRate;
use App\Support\Ulid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyReceipt extends Model
{
    use HasFactory;

    protected $table = 'daily_receipts';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'status' => DailyReceiptStatus::class,
            'regime_at_save' => FiscalRegime::class,
            'vat_rate' => VatRate::class,
            'progressive_year' => 'integer',
            'progressive_number' => 'integer',
            'taxable_cents' => 'integer',
            'vat_cents' => 'integer',
            'gross_cents' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $receipt): void {
            if (empty($receipt->public_id)) {
                $receipt->public_id = Ulid::generate();
            } else {
                $receipt->public_id = strtolower((string) $receipt->public_id);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function isRf01(): bool
    {
        return $this->regime_at_save === FiscalRegime::RF01;
    }

    public function progressiveLabel(): string
    {
        return sprintf('%d/%d', $this->progressive_number, $this->progressive_year);
    }
}
