<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_receipts', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->date('date');
            $table->unsignedSmallInteger('progressive_year');
            $table->unsignedInteger('progressive_number');
            $table->string('status', 32)->default('draft');
            $table->string('regime_at_save', 8);
            $table->string('description')->nullable();
            $table->string('vat_rate', 16)->nullable();
            $table->unsignedBigInteger('taxable_cents')->default(0);
            $table->unsignedBigInteger('vat_cents')->default(0);
            $table->unsignedBigInteger('gross_cents')->default(0);
            $table->string('transaction_number')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['progressive_year', 'progressive_number']);
            $table->index('date');
            $table->index(['status', 'date']);
            $table->index('regime_at_save');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_receipts');
    }
};
