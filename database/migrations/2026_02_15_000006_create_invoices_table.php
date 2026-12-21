<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->onDelete('restrict');
            $table->foreignId('fee_id')->constrained()->onDelete('restrict');
            $table->enum('status', ['unpaid', 'partially_paid', 'paid', 'overdue', 'cancelled'])->default('unpaid');
            $table->date('issued_date');
            $table->date('due_date');
            $table->timestamps();

            $table->index(['student_id', 'fee_id']);
            $table->index(['status', 'due_date']);
            $table->index('issued_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
