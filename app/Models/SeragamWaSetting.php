<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeragamWaSetting extends Model
{
    protected $table = 'seragam_wa_settings';

    protected $fillable = [
        'template_penawaran',
        'template_reminder',
        'template_konfirmasi',
        'template_penolakan',
    ];

    /**
     * Get or create default settings
     */
    public static function getSettings()
    {
        $settings = self::first();
        if (!$settings) {
            $settings = self::create([
                'template_penawaran' => "Halo {nama},\n\nKami dari Koperasi Konsumen Budi Utama SMAN 1 Ciruas menawarkan pemesanan paket seragam sekolah untuk Anda dari jalur pendaftaran {jalur}.\n\nSilakan isi pemesanan seragam Anda secara online melalui tautan berikut:\n{link}\n\nTerima kasih.",
                'template_reminder' => "Yth. Wali Murid / Siswa {nama},\n\nKami mengingatkan kembali bahwa Anda telah melakukan pemesanan seragam sekolah, namun belum melakukan transfer pembayaran sebesar {nominal} atau mengunggah bukti transfer.\n\nSilakan lengkapi pembayaran Anda dan lakukan konfirmasi di web pemesanan seragam.\n\nTerima kasih,\nKoperasi Budi Utama",
                'template_konfirmasi' => "Selamat {nama},\n\nPesanan seragam Anda dari Koperasi Budi Utama SMAN 1 Ciruas telah berhasil dikonfirmasi dan diverifikasi oleh Admin!\n\nJadwal pengukuran seragam Anda: {jadwal_pengukuran}\n\nSilakan simpan pesan konfirmasi ini saat pengambilan seragam.\n\nSalam Hangat,\nKoperasi Budi Utama",
                'template_penolakan' => "Yth. Wali Murid / Siswa {nama},\n\nPembayaran seragam Anda sebesar {nominal} terpaksa kami tolak dengan alasan:\n\"{alasan}\"\n\nSilakan lakukan konfirmasi ulang dengan mengunggah bukti transfer yang valid melalui portal pemesanan online.\n\nTerima kasih,\nKoperasi Budi Utama",
            ]);
        }
        return $settings;
    }
}
