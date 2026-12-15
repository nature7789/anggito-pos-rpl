<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resep', function (Blueprint $table) {
            $table->id('id_resep');
            $table->foreignId('id_menu')
                ->constrained('menu', 'id_menu')
                ->cascadeOnDelete();
            // Bahan baku tidak bisa dihapus selama masih dipakai resep
            $table->foreignId('id_bahan_baku')
                ->constrained('bahan_baku', 'id_bahan_baku')
                ->restrictOnDelete();
            $table->decimal('jumlah_bahan', 10, 2);
            $table->timestamps();

            // Satu bahan hanya boleh muncul sekali dalam resep satu menu (SRS 6.1 d.5)
            $table->unique(['id_menu', 'id_bahan_baku']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resep');
    }
};
