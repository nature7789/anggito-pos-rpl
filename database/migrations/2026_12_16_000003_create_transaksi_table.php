<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi', function (Blueprint $table) {
            $table->id('id_transaksi');
            // Kasir yang mencatat transaksi
            $table->foreignId('id_user')
                ->constrained('users', 'id_user')
                ->restrictOnDelete();
            // Diisi aplikasi dengan now() (zona Asia/Jakarta), bukan default MySQL
            $table->dateTime('tanggal');
            $table->unsignedInteger('total');
            $table->enum('metode_pembayaran', ['Tunai', 'QRIS']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};
