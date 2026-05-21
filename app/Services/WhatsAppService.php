<?php

namespace App\Services;

use App\Models\WhatsappSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    /**
     * Get the current Whatsapp Settings
     */
    public static function getSettings()
    {
        $setting = WhatsappSetting::first();
        if (!$setting) {
            $setting = WhatsappSetting::create([
                'fonnte_token' => '',
                'template_simpanan' => "Yth. Bapak/Ibu {nama},\n\nTerima kasih, pembayaran Simpanan {jenis_simpanan} Anda sebesar {nominal} telah kami terima pada tanggal {tanggal}.\n\nRincian Saldo Simpanan Anda:\n- Simpanan Pokok: {saldo_pokok}\n- Simpanan Wajib: {saldo_wajib}\n- Simpanan Sukarela: {saldo_sukarela}\nTotal Saldo: {saldo_total}\n\nSalam,\nKoperasi Budi Utama",
                'template_pinjaman' => "Yth. Bapak/Ibu {nama},\n\nPengajuan Pinjaman Anda sebesar {nominal} telah disetujui dan dicairkan pada tanggal {tanggal}.\n\nSalam,\nKoperasi Budi Utama",
                'template_angsuran' => "Yth. Bapak/Ibu {nama},\n\nTerima kasih, pembayaran Angsuran Pinjaman Anda sebesar {nominal} telah kami terima pada tanggal {tanggal}.\n\nSisa Pinjaman Anda: {sisa_pinjaman}\n\nSalam,\nKoperasi Budi Utama",
                'is_active' => true,
            ]);
        }
        return $setting;
    }

    /**
     * Parse template variables
     */
    public static function parseTemplate($template, $data)
    {
        foreach ($data as $key => $value) {
            $template = str_replace('{' . $key . '}', $value, $template);
        }
        return $template;
    }

    /**
     * Queue a WhatsApp notification
     */
    public static function queue($anggota, $jenis_transaksi, $transaksi_id, $data)
    {
        // Check if the user has a valid phone number
        if (empty($anggota->no_hp)) {
            return false;
        }

        $settings = self::getSettings();

        // Determine template
        $template = '';
        if ($jenis_transaksi == 'Simpanan' || str_starts_with($jenis_transaksi, 'Simpanan')) {
            $template = $settings->template_simpanan;
        } elseif ($jenis_transaksi == 'Pinjaman') {
            $template = $settings->template_pinjaman;
        } elseif ($jenis_transaksi == 'Angsuran') {
            $template = $settings->template_angsuran;
        }

        if (empty($template)) {
            return false;
        }

        // Parse template
        $pesan = self::parseTemplate($template, $data);

        // Store to DB
        \App\Models\WhatsappNotification::create([
            'anggota_id' => $anggota->id,
            'jenis_transaksi' => $jenis_transaksi,
            'transaksi_id' => $transaksi_id,
            'no_hp' => $anggota->no_hp,
            'pesan' => $pesan,
            'status' => 'pending',
        ]);

        return true;
    }

    /**
     * Send a WhatsApp message using Fonnte API
     * 
     * @param string $target Phone number
     * @param string $message Message body
     * @return array [success: boolean, response: string]
     */
    public static function send($target, $message)
    {
        $settings = self::getSettings();
        
        if (!$settings->is_active || empty($settings->fonnte_token)) {
            return [
                'success' => false,
                'response' => 'WhatsApp API is disabled or Token is missing.',
            ];
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => $settings->fonnte_token,
            ])->post('https://api.fonnte.com/send', [
                'target' => $target,
                'message' => $message,
                'countryCode' => '62', // Optional, Fonnte uses 62 natively
            ]);

            $result = $response->json();

            if ($response->successful() && isset($result['status']) && $result['status'] == true) {
                return [
                    'success' => true,
                    'response' => json_encode($result),
                ];
            }

            return [
                'success' => false,
                'response' => json_encode($result ?? $response->body()),
            ];
        } catch (\Exception $e) {
            Log::error('WhatsApp API Error: ' . $e->getMessage());
            return [
                'success' => false,
                'response' => $e->getMessage(),
            ];
        }
    }
}
