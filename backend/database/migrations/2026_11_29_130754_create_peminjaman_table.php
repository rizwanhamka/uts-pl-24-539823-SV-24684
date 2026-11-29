<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peminjaman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('buku_id')->constrained('bukus')->restrictOnDelete();
            $table->date('tanggal_pinjam');
            $table->date('jatuh_tempo');
            $table->timestamp('dikembalikan_pada')->nullable();
            // 1 selama pinjaman berjalan, NULL setelah dikembalikan.
            // UNIQUE menganggap NULL berbeda-beda, jadi hanya pinjaman AKTIF yang tidak boleh kembar.
            $table->boolean('aktif')->nullable()->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'buku_id', 'aktif'], 'peminjaman_aktif_unik');
            $table->index(['user_id', 'aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjaman');
    }
};
