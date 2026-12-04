<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Dokumen sekarang disimpan di tabel task_files dan PIC round-robin dihitung dari task terakhir,
// jadi kolom file lama dan tabel last_pic tidak dipakai lagi.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['sales_file_path', 'collection_file_path']);
        });

        Schema::dropIfExists('last_pic');
    }

    public function down(): void
    {
        Schema::create('last_pic', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->string('sales_file_path')->nullable();
            $table->string('collection_file_path')->nullable();
        });
    }
};
