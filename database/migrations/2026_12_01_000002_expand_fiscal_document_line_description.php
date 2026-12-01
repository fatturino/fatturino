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
            $table->text('description')->change();
        });
    }

    public function down(): void
    {
        if (DB::table('fiscal_documents_lines')->whereRaw('CHAR_LENGTH(description) > 255')->exists()) {
            throw new RuntimeException('Cannot shrink line descriptions while descriptions longer than 255 characters exist.');
        }

        Schema::table('fiscal_documents_lines', function (Blueprint $table) {
            $table->string('description')->change();
        });
    }
};
