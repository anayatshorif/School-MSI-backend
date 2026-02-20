<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notice_target_roles', function (Blueprint $table) {
            $table->foreignId('notice_id')->constrained()->onDelete('cascade');
            $table->string('role_name'); // e.g., 'teacher', 'student', 'parent' - could link to 'roles' table if desired
            $table->primary(['notice_id', 'role_name']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notice_target_roles');
    }
};
