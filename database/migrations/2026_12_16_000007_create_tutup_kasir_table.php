<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutup_kasir', function (Blueprint $table) {
            $table->id('id_tutup_kasir');
            $table->foreignId('id_user')
                ->constrained('users', 'id_user')
                ->restrictOnDelete();
            $table->date('tanggal');
            $table->unsignedInteger('total_kas');
            $table->unsignedInteger('uang_fisik');
            // Boleh negatif: uang_fisik - total_kas
            $table->integer('selisih');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutup_kasir');
    }
};
