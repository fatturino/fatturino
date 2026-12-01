<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fiscal_documents_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fiscal_document_id')->index()->constrained()->cascadeOnDelete();
            $table->text('description');
            $table->decimal('quantity', 18, 8);
            $table->string('unit_of_measure', 10)->nullable();
            $table->bigInteger('unit_price')->comment('Unit price in cents; negative values represent discount lines');
            $table->decimal('discount_percent', 5, 2)->nullable()->comment('Discount percentage (e.g. 10.00 = 10%)');
            $table->unsignedBigInteger('discount_amount')->nullable()->comment('Discount amount in cents');
            $table->string('vat_rate');
            $table->bigInteger('total')->comment('Line total in cents; negative values represent discount lines');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fiscal_documents_lines');
    }
};
