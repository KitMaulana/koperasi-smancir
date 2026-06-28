<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\WhatsappNotification;
use App\Models\WhatsappSetting;
use App\Models\Anggota;
use App\Models\Simpanan;
use App\Models\Pinjaman;
use App\Models\Angsuran;
use App\Services\WhatsAppService;
use Carbon\Carbon;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $settings = WhatsAppService::getSettings();
        if (!$settings) {
            return;
        }

        // Fetch all notifications that are pending or failed
        $notifications = WhatsappNotification::whereIn('status', ['pending', 'failed'])->get();

        foreach ($notifications as $notif) {
            $anggota = Anggota::find($notif->anggota_id);
            if (!$anggota) {
                continue;
            }

            $jenis_transaksi = $notif->jenis_transaksi;
            $transaksi_id = $notif->transaksi_id;
            
            $data = [];
            $template = '';
            $templateId = '';
            $variables = [];

            if ($jenis_transaksi == 'Simpanan' || str_starts_with($jenis_transaksi, 'Simpanan')) {
                $simpanan = Simpanan::find($transaksi_id);
                if (!$simpanan) continue;

                $template = $settings->template_simpanan;
                $templateId = $settings->template_simpanan_id ?: 'notifikasi_simpanan';

                $data = [
                    'nama' => $anggota->nama_anggota,
                    'jenis_simpanan' => ucfirst($simpanan->jenis_simpanan),
                    'nominal' => 'Rp ' . number_format($simpanan->jumlah, 0, ',', '.'),
                    'tanggal' => Carbon::parse($simpanan->waktu_transaksi)->translatedFormat('d F Y')
                ];

                $variables = [
                    '1' => $data['nama'],
                    '2' => $data['jenis_simpanan'],
                    '3' => $data['nominal'],
                    '4' => $data['tanggal']
                ];
            } elseif ($jenis_transaksi == 'Pinjaman') {
                $pinjaman = Pinjaman::find($transaksi_id);
                if (!$pinjaman) continue;

                $template = $settings->template_pinjaman;
                $templateId = $settings->template_pinjaman_id ?: 'notifikasi_pinjaman';

                $data = [
                    'nama' => $anggota->nama_anggota,
                    'nominal' => 'Rp ' . number_format($pinjaman->jumlah_pinjam, 0, ',', '.'),
                    'tanggal' => Carbon::parse($pinjaman->tanggal_pinjam)->translatedFormat('d F Y')
                ];

                $variables = [
                    '1' => $data['nama'],
                    '2' => $data['nominal'],
                    '3' => $data['tanggal']
                ];
            } elseif ($jenis_transaksi == 'Angsuran') {
                $angsuran = Angsuran::find($transaksi_id);
                if (!$angsuran) continue;

                $template = $settings->template_angsuran;
                $templateId = $settings->template_angsuran_id ?: 'notifikasi_angsuran';

                $data = [
                    'nama' => $anggota->nama_anggota,
                    'nominal' => 'Rp ' . number_format($angsuran->jumlah_bayar, 0, ',', '.'),
                    'tanggal' => Carbon::parse($angsuran->waktu_bayar)->translatedFormat('d F Y')
                ];

                $variables = [
                    '1' => $data['nama'],
                    '2' => $data['nominal'],
                    '3' => $data['tanggal']
                ];
            }

            if (empty($template)) {
                continue;
            }

            // Parse message text
            $pesan = WhatsAppService::parseTemplate($template, $data);

            // Reconstruct the new WABA payload structure (nested format)
            $parameters = [];
            ksort($variables, SORT_NUMERIC);
            foreach ($variables as $val) {
                $parameters[] = [
                    'type' => 'text',
                    'text' => (string) $val
                ];
            }

            $payload = [
                'channel' => 'whatsapp',
                'phone_number' => $notif->no_hp,
                'message_type' => 'template',
                'template' => [
                    'name' => $templateId,
                    'language' => [
                        'code' => 'id'
                    ],
                    'components' => [
                        [
                            'type' => 'body',
                            'parameters' => $parameters
                        ]
                    ]
                ]
            ];

            if (!empty($settings->kirimin_device_id)) {
                $payload['whatsapp_device_id'] = $settings->kirimin_device_id;
            }

            // Save back
            $notif->update([
                'pesan' => $pesan,
                'payload' => $payload
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No reverse action needed
    }
};
