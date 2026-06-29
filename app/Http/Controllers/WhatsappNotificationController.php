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
            if ($status == 'sent') {
                $query->whereIn('status', ['sent', 'accepted', 'delivered', 'read']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($jenis_transaksi != 'semua') {
            $query->where('jenis_transaksi', $jenis_transaksi);
        }

        $notifications = $query->paginate(50)->withQueryString();
        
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
            'kirimin_api_key' => 'nullable|string',
            'kirimin_device_id' => 'nullable|string',
            'template_simpanan' => 'required|string',
            'template_simpanan_id' => 'required|string',
            'template_pinjaman' => 'required|string',
            'template_pinjaman_id' => 'required|string',
            'template_angsuran' => 'required|string',
            'template_angsuran_id' => 'required|string',
        ]);

        $setting = WhatsAppService::getSettings();
        $setting->update([
            'fonnte_token' => $request->fonnte_token,
            'kirimin_api_key' => $request->kirimin_api_key,
            'kirimin_device_id' => $request->kirimin_device_id,
            'template_simpanan' => $request->template_simpanan,
            'template_simpanan_id' => $request->template_simpanan_id,
            'template_pinjaman' => $request->template_pinjaman,
            'template_pinjaman_id' => $request->template_pinjaman_id,
            'template_angsuran' => $request->template_angsuran,
            'template_angsuran_id' => $request->template_angsuran_id,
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

        $result = WhatsAppService::send($notif->no_hp, $notif->payload ?? $notif->pesan);

        $notif->response_log = $result['response'];
        $notif->sent_at = now();
        
        if ($result['success']) {
            $notif->status = 'sent';
            $resData = json_decode($result['response'], true);
            if (isset($resData['data']['message_id'])) {
                $notif->message_id = $resData['data']['message_id'];
            }
            if (isset($resData['data']['status'])) {
                $notif->status = $resData['data']['status'];
            }
        } else {
            $notif->status = 'failed';
        }
        
        $notif->save();

        return response()->json([
            'success' => $result['success'],
            'message' => $result['success'] ? 'Berhasil dikirim' : 'Gagal mengirim',
            'status' => $notif->status,
            'log' => $notif->response_log
        ]);
    }

    /**
     * Check the status of a sent message via AJAX
     */
    public function checkStatus($id)
    {
        $notif = WhatsappNotification::findOrFail($id);

        if (empty($notif->message_id)) {
            return response()->json([
                'success' => false,
                'message' => 'Pesan ini tidak memiliki ID pesan dari Kirimin.id.'
            ]);
        }

        $result = WhatsAppService::checkStatus($notif->message_id);

        if ($result['success']) {
            $notif->status = $result['status'];
            $notif->response_log = $result['response'];
            $notif->save();

            return response()->json([
                'success' => true,
                'status' => $notif->status,
                'log' => $notif->response_log,
                'message' => 'Status berhasil diperbarui.'
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Gagal mengecek status: ' . ($result['response'] ?? 'Unknown error')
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
