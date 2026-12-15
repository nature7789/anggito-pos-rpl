<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu', function (Blueprint $table) {
            $table->id('id_menu');
            // Kategori tidak bisa dihapus selama masih dipakai menu
            $table->foreignId('id_kategori')
                ->constrained('kategori_menu', 'id_kategori')
                ->restrictOnDelete();
            $table->string('nama_menu', 50)->unique();
            $table->unsignedInteger('harga');
            $table->string('gambar', 255)->nullable();
            $table->enum('status', ['Aktif', 'Hidden'])->default('Aktif');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu');
    }
};
