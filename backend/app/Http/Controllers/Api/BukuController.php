<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Support\Actor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BukuController extends Controller
{
    private function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:255'],
            'penulis' => ['required', 'string', 'max:255'],
            'tahun_terbit' => ['required', 'integer', 'between:1900,2100'],
            'stok' => ['required', 'integer', 'min:0'],
        ];
    }

    public function index(): JsonResponse
    {
        return response()->json(['data' => Buku::latest('id')->get()]);
    }

    public function show(Buku $buku): JsonResponse
    {
        return response()->json(['data' => $buku]);
    }

    public function store(Request $request): JsonResponse
    {
        $buku = Buku::create($request->validate($this->rules()));

        Log::info('Buku dibuat', [
            'actor' => Actor::label($request->user()),
            'action' => 'buku.create',
            'buku_id' => $buku->id,
            'stok' => $buku->stok,
        ]);

        return response()->json(['message' => 'Buku berhasil ditambahkan.', 'data' => $buku], 201);
    }

    public function update(Request $request, Buku $buku): JsonResponse
    {
        $buku->update($request->validate($this->rules()));

        Log::info('Buku diubah', [
            'actor' => Actor::label($request->user()),
            'action' => 'buku.update',
            'buku_id' => $buku->id,
            'changed_fields' => array_keys($buku->getChanges()),
        ]);

        return response()->json(['message' => 'Buku berhasil diubah.', 'data' => $buku]);
    }
    public function destroy(Request $request, Buku $buku): JsonResponse
    {
        // FK RESTRICT di database sudah menolak, tetapi tanpa pemeriksaan ini hasilnya galat 500.
        if ($buku->peminjaman()->exists()) {
            Log::warning('Hapus buku ditolak', [
                'actor' => Actor::label($request->user()),
                'action' => 'buku.delete',
                'reason' => 'buku_dipakai',
                'buku_id' => $buku->id,
            ]);

            return response()->json([
                'message' => 'Buku tidak dapat dihapus karena memiliki riwayat peminjaman.',
                'kode' => 'buku_dipakai',
            ], 409);
        }

        $buku->delete();

        Log::info('Buku dihapus', [
            'actor' => Actor::label($request->user()),
            'action' => 'buku.delete',
            'buku_id' => $buku->id,
        ]);

        return response()->json(['message' => 'Buku berhasil dihapus.']);
    }
}
