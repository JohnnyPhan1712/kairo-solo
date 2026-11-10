<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Đợt 6 (chốt 2026-11-10): Documents không còn custom field, page và tệp không giữ giá trị field.
return new class extends Migration
{
    public function up(): void
    {
        foreach (['pages', 'attachments'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('field_values'));
        }
    }

    public function down(): void
    {
        foreach (['pages', 'attachments'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->json('field_values')->nullable());
        }
    }
};
