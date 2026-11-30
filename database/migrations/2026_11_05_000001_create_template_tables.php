<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Mẫu do người dùng tự lưu (2026-11-05, thay BR04.12 mẫu cố định trong mã): mẫu dự án và mẫu thuộc tính, của riêng từng người
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            // { sections: [{id, name, color}], fields: [{id, name, type, options}], milestones: [title], views: [{name, type, config, is_default}] }
            $table->json('content');
            $table->timestamps();
            $table->unique(['user_id', 'name']); // lưu lại cùng tên là cập nhật mẫu đó
        });

        Schema::create('field_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('type', 20);
            $table->json('options')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('field_templates');
        Schema::dropIfExists('project_templates');
    }
};
