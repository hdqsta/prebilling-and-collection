<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('customer_name');
            $table->string('service_type');
            $table->enum('payment_term', ['PERBULAN', 'OTC', 'TRIWULAN', 'PERSEMESTER', '1X BAYAR DI AKHIR TAHUN']);
            $table->string('province');
            $table->enum('level', ['Easy', 'Normal', 'Hard']);
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('assigned_to')->constrained('users');
            $table->date('deadline');
            $table->integer('current_stage')->default(1);
            $table->enum('status', ['Belum Dimulai', 'Dalam Proses', 'Selesai'])->default('Belum Dimulai');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
