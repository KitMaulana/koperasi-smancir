<?php

namespace App\Http\Controllers;

use App\Models\WhatsappNotification;
use App\Models\WhatsappSetting;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;

class WhatsappNotificationController extends Controller
{
    /**
     * Display a listing of notifications
     */
    public function index(Request $request)
    {
        $status = $request->input('status', 'pending');
        $jenis_transaksi = $request->input('jenis_transaksi', 'semua');
        
        $query = WhatsappNotification::with('anggota')->orderBy('created_at', 'desc');
        
        if ($status != 'semua') {
            $query->where('status', $status);
        }

        if ($jenis_transaksi != 'semua') {
            $query->where('jenis_transaksi', $jenis_transaksi);
        }

        $notifications = $query->paginate(50);
        
        $pendingQuery = WhatsappNotification::where('status', 'pending');
        if ($jenis_transaksi != 'semua') {
            $pendingQuery->where('jenis_transaksi', $jenis_transaksi);
        }
        $pendingCount = $pendingQuery->count();
        
        return view('wa-notifikasi.index', compact('notifications', 'status', 'jenis_transaksi', 'pendingCount'));
    }

    /**
     * Display settings page
     */
    public function settings()
    {
        $setting = WhatsAppService::getSettings();
        return view('wa-notifikasi.settings', compact('setting'));
    }

    /**
     * Save settings
     */
    public function saveSettings(Request $request)
    {
        $request->validate([
            'fonnte_token' => 'nullable|string',
            'template_simpanan' => 'required|string',
            'template_pinjaman' => 'required|string',
            'template_angsuran' => 'required|string',
        ]);

        $setting = WhatsAppService::getSettings();
        $setting->update([
            'fonnte_token' => $request->fonnte_token,
            'template_simpanan' => $request->template_simpanan,
            'template_pinjaman' => $request->template_pinjaman,
            'template_angsuran' => $request->template_angsuran,
            'is_active' => $request->has('is_active') ? true : false,
        ]);

        return redirect()->route('wa-notifikasi.settings')->with('success', 'Pengaturan WhatsApp berhasil disimpan.');
    }

    /**
     * Send a single notification via AJAX
     */
    public function sendSingle(Request $request, $id)
    {
        $notif = WhatsappNotification::findOrFail($id);

        if ($notif->status == 'sent') {
            return response()->json(['success' => false, 'message' => 'Pesan sudah pernah terkirim.']);
        }

        $result = WhatsAppService::send($notif->no_hp, $notif->pesan);

        $notif->status = $result['success'] ? 'sent' : 'failed';
        $notif->response_log = $result['response'];
        $notif->sent_at = now();
        $notif->save();

        return response()->json([
            'success' => $result['success'],
            'message' => $result['success'] ? 'Berhasil dikirim' : 'Gagal mengirim',
            'status' => $notif->status
        ]);
    }

    /**
     * Process bulk sending (returns list of pending IDs for frontend to process)
     */
    public function getPendingIds(Request $request)
    {
        $jenis_transaksi = $request->input('jenis_transaksi', 'semua');
        
        $query = WhatsappNotification::where('status', 'pending');
        if ($jenis_transaksi != 'semua') {
            $query->where('jenis_transaksi', $jenis_transaksi);
        }
        
        $ids = $query->orderBy('created_at', 'asc')->pluck('id');
        
        return response()->json([
            'ids' => $ids
        ]);
    }

    /**
     * Delete a single notification
     */
    public function destroy($id)
    {
        $notif = WhatsappNotification::findOrFail($id);
        $notif->delete();
        
        return redirect()->back()->with('success', 'Notifikasi berhasil dihapus.');
    }

    /**
     * Delete multiple notifications
     */
    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:whatsapp_notifications,id',
        ]);

        WhatsappNotification::whereIn('id', $request->ids)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Pesan-pesan terpilih berhasil dihapus.'
        ]);
    }
}
