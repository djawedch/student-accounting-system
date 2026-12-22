<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->onDelete('restrict');
            $table->string('name');
            $table->decimal('amount', 12, 2);
            $table->string('academic_year', 9);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index('academic_year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fees');
    }
};
