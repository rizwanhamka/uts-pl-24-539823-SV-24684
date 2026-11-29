<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\PeminjamanDitolak;
use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use App\Services\PeminjamanService;
use App\Support\Actor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PeminjamanController extends Controller
{
    public function __construct(private PeminjamanService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $daftar = Peminjaman::with('buku:id,judul,penulis')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get();

        return response()->json(['data' => $daftar]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'buku_id' => ['required', 'integer', 'exists:bukus,id'],
        ]);

        try {
            $peminjaman = $this->service->pinjam($request->user(), $data['buku_id']);
        } catch (PeminjamanDitolak $e) {
            return $this->ditolak($request, 'peminjaman.create', $e);
        }

        Log::info('Buku dipinjam', [
            'actor' => Actor::label($request->user()),
            'action' => 'peminjaman.create',
            'peminjaman_id' => $peminjaman->id,
            'buku_id' => $peminjaman->buku_id,
        ]);

        return response()->json([
            'message' => 'Buku berhasil dipinjam.',
            'data' => $peminjaman->load('buku:id,judul,penulis'),
        ], 201);
    }

    public function kembali(Request $request, int $id): JsonResponse
    {
        try {
            $peminjaman = $this->service->kembalikan($request->user(), $id);
        } catch (PeminjamanDitolak $e) {
            return $this->ditolak($request, 'peminjaman.return', $e);
        }

        Log::info('Buku dikembalikan', [
            'actor' => Actor::label($request->user()),
            'action' => 'peminjaman.return',
            'peminjaman_id' => $peminjaman->id,
            'buku_id' => $peminjaman->buku_id,
        ]);

        return response()->json([
            'message' => 'Buku berhasil dikembalikan.',
            'data' => $peminjaman->load('buku:id,judul,penulis'),
        ]);
    }

    private function ditolak(Request $request, string $action, PeminjamanDitolak $e): JsonResponse
    {
        Log::warning('Peminjaman ditolak', [
            'actor' => Actor::label($request->user()),
            'action' => $action,
            'reason' => $e->kode,
        ]);

        return response()->json(['message' => $e->getMessage(), 'kode' => $e->kode], $e->status);
    }
}
