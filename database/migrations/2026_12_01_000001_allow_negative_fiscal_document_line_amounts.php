<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fiscal_documents_lines', function (Blueprint $table) {
            $table->bigInteger('unit_price')
                ->comment('Unit price in cents; negative values represent discount lines')
                ->change();
            $table->bigInteger('total')
                ->comment('Line total in cents; negative values represent discount lines')
                ->change();
        });
    }

    public function down(): void
    {
        $hasNegativeAmounts = DB::table('fiscal_documents_lines')
            ->where('unit_price', '<', 0)
            ->orWhere('total', '<', 0)
            ->exists();

        if ($hasNegativeAmounts) {
            throw new RuntimeException('Cannot restore unsigned line amounts while negative discount lines exist.');
        }

        Schema::table('fiscal_documents_lines', function (Blueprint $table) {
            $table->unsignedBigInteger('unit_price')->comment('Unit price in cents')->change();
            $table->unsignedBigInteger('total')->comment('Line total in cents')->change();
        });
    }
};
