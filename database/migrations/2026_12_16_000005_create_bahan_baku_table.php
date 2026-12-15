<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bahan_baku', function (Blueprint $table) {
            $table->id('id_bahan_baku');
            $table->string('nama_bahan', 50)->unique();
            $table->enum('satuan', ['gram', 'ml', 'pcs']);
            $table->decimal('stok', 10, 2);
            $table->decimal('stok_minimum', 10, 2);
            $table->unsignedInteger('harga_beli');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bahan_baku');
    }
};
