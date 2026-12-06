<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_stamps', function (Blueprint $table) {
            $table->string('scope', 40)->primary();
            $table->unsignedBigInteger('version')->default(1);
            $table->timestamp('updated_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_stamps');
    }
};
