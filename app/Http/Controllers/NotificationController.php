<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Daftar notifikasi milik pengguna yang sedang login.
 *
 * Semua akses memakai relasi $request->user()->notifications() sehingga
 * pengguna tidak mungkin melihat atau menandai notifikasi orang lain.
 */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifikasis = $request->user()
            ->notifications()
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('notifikasi.index', compact('notifikasis'));
    }

    public function markRead(Request $request, string $id): RedirectResponse
    {
        // notifikasiMilikSendiri() memastikan id benar-benar milik pengguna ini.
        $notifikasi = $this->notifikasiMilikSendiri($request, $id);
        $notifikasi->markAsRead();

        // Dropdown di header mengirim 'kembali' berisi halaman yang sedang dibuka,
        // supaya menandai dibaca tidak melempar pengguna ke halaman lain.
        // Hanya URL internal aplikasi ini yang diterima (mencegah open redirect).
        $kembali = $request->input('kembali');

        if (is_string($kembali) && $kembali !== '' && str_starts_with($kembali, url('/'))) {
            return redirect()->to($kembali)->with('success', 'Notifikasi ditandai sudah dibaca.');
        }

        return redirect()
            ->to($notifikasi->data['url'] ?? route('notifikasi.index'))
            ->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        // Sama seperti markRead(): dari dropdown, kembali ke halaman asal.
        $kembali = $request->input('kembali');

        if (is_string($kembali) && $kembali !== '' && str_starts_with($kembali, url('/'))) {
            return redirect()->to($kembali)->with('success', 'Semua notifikasi ditandai sudah dibaca.');
        }

        return redirect()
            ->route('notifikasi.index')
            ->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    private function notifikasiMilikSendiri(Request $request, string $id)
    {
        return $request->user()
            ->notifications()
            ->whereKey($id)
            ->firstOrFail();
    }
}
