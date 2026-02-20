<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notice_target_classes', function (Blueprint $table) {
            $table->foreignId('notice_id')->constrained()->onDelete('cascade');
            $table->foreignId('class_id')->constrained()->onDelete('cascade');
            $table->primary(['notice_id', 'class_id']);
            $table->timestamps();
        });
    }


    public function down(): void
    {
        Schema::dropIfExists('notice_target_classes');
    }
};
