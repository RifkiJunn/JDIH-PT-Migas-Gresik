<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotifikasiController extends Controller
{
    /** Pusat notifikasi: seluruh pemberitahuan milik pengguna, bisa disaring yang belum dibaca. */
    public function index(Request $request): Response
    {
        $belum = $request->query('filter') === 'belum';
        $query = $belum ? $request->user()->unreadNotifications() : $request->user()->notifications();

        return Inertia::render('notifikasi/index', [
            'daftar' => $query->paginate(20)->withQueryString()->through(fn ($n) => [
                'id' => $n->id,
                'pesan' => $n->data['pesan'],
                'waktu' => $n->created_at->toIso8601String(),
                'dibaca' => $n->read_at !== null,
            ]),
            'filter' => $belum ? 'belum' : 'semua',
            'jumlah' => [
                'semua' => $request->user()->notifications()->count(),
                'belum' => $request->user()->unreadNotifications()->count(),
            ],
        ]);
    }

    public function buka(Request $request, string $id)
    {
        $notif = $request->user()->notifications()->findOrFail($id);
        $notif->markAsRead();

        return redirect($notif->data['url'] ?? '/dashboard');
    }

    public function bacaSemua(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
