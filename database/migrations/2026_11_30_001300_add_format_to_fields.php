<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Field Number (2026-11-30): cách hiện {kind: number | percent | currency, decimals, currency}; trống là hiện nguyên số
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fields', function (Blueprint $table) {
            $table->json('format')->nullable()->after('options');
        });
        Schema::table('field_templates', function (Blueprint $table) {
            $table->json('format')->nullable()->after('options');
        });
    }

    public function down(): void
    {
        Schema::table('fields', function (Blueprint $table) {
            $table->dropColumn('format');
        });
        Schema::table('field_templates', function (Blueprint $table) {
            $table->dropColumn('format');
        });
    }
};
