<?php

namespace App\Models;

use App\Enums\DailyReceiptStatus;
use App\Enums\FiscalRegime;
use App\Support\Ulid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
            'total_cents' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $day): void {
            if (empty($day->public_id)) {
                $day->public_id = Ulid::generate();
            } else {
                $day->public_id = strtolower((string) $day->public_id);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function lines(): HasMany
    {
        return $this->hasMany(DailyReceiptLine::class, 'daily_receipt_id')->orderBy('position');
    }

    public function isRf01(): bool
    {
        return $this->regime_at_save === FiscalRegime::RF01;
    }

    public function recalculateTotalFromLines(): void
    {
        $total = (int) $this->lines()->sum('gross_cents');

        $this->forceFill(['total_cents' => $total])->save();
    }
}
