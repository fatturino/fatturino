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
            $table->date('date')->unique();
            $table->string('status', 32)->default('draft');
            $table->string('regime_at_save', 8);
            $table->unsignedBigInteger('total_cents')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'date']);
            $table->index('regime_at_save');
        });

        Schema::create('daily_receipt_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_receipt_id')->constrained('daily_receipts')->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('description')->nullable();
            $table->string('vat_rate', 16)->nullable();
            $table->unsignedBigInteger('gross_cents')->default(0);
            $table->unsignedBigInteger('taxable_cents')->default(0);
            $table->unsignedBigInteger('vat_cents')->default(0);
            $table->timestamps();

            $table->index(['daily_receipt_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_receipt_lines');
        Schema::dropIfExists('daily_receipts');
    }
};
