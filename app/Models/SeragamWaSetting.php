<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeragamWaSetting extends Model
{
    protected $table = 'seragam_wa_settings';

    protected $fillable = [
        'template_penawaran',
        'template_penawaran_id',
        'template_pengukuran',
        'template_pengukuran_id',
        'template_reminder',
        'template_reminder_id',
        'template_konfirmasi',
        'template_konfirmasi_id',
        'template_penolakan',
        'template_penolakan_id',
        'list_jalur',
    ];

    protected $casts = [
        'list_jalur' => 'array',
    ];

    /**
     * Get array of jalur (pathway) choices for WA
     */
    public function getListJalur(): array
    {
        return $this->list_jalur ?? [
            'Zonasi',
            'Domisili Wilayah',
            'Afirmasi',
            'Perpindahan Tugas',
            'Prestasi Akademik',
            'Prestasi Non-Akademik'
        ];
    }

    /**
     * Get or create default settings
     */
    public static function getSettings()
    {
        $settings = self::first();
        if (!$settings) {
            $settings = self::create([
                'template_penawaran' => "Halo {nama},\n\nKami dari Koperasi Konsumen Budi Utama SMAN 1 Ciruas menawarkan pemesanan paket seragam khas sekolah untuk Anda dari jalur pendaftaran {jalur}.\n\nSilakan isi pemesanan seragam Anda secara online melalui tautan berikut:\n{link}\n\nTerima kasih.",
                'template_penawaran_id' => 'seragam_penawaran',
                'template_pengukuran' => "Yth. Orang Tua / Wali dari {nama},\n\nKami mengundang Anda untuk melakukan proses pengukuran seragam khas sekolah yang akan dilaksanakan pada:\nHari/Tanggal: {tanggal_pengukuran}\nWaktu: {waktu_pengukuran}\nTempat: Ruang Koperasi Budi Utama SMAN 1 Ciruas\n\nSebagai informasi tambahan:\n- Informasi mengenai harga paket dan detail seragam lainnya dapat Anda tanyakan langsung kepada petugas kami saat proses pengukuran seragam berlangsung.\n- Koperasi Konsumen Budi Utama SMAN 1 Ciruas HANYA menerima pembayaran dalam bentuk Transfer Bank dan QRIS (tidak menerima pembayaran tunai).\n\nTerima kasih atas perhatiannya.\nKoperasi Budi Utama",
                'template_pengukuran_id' => 'seragam_pengukuran',
                'template_reminder' => "Yth. Wali Murid / Siswa {nama},\n\nKami mengingatkan kembali bahwa Anda telah melakukan pemesanan seragam khas sekolah, namun belum melakukan transfer pembayaran sebesar {nominal} atau mengunggah bukti transfer.\n\nSilakan lengkapi pembayaran Anda dan lakukan konfirmasi di web pemesanan seragam.\n\nTerima kasih,\nKoperasi Budi Utama",
                'template_reminder_id' => 'seragam_reminder',
                'template_konfirmasi' => "Selamat {nama},\n\nPesanan seragam Anda dari Koperasi Budi Utama SMAN 1 Ciruas telah berhasil dikonfirmasi dan diverifikasi oleh Admin!\n\nJadwal pengukuran seragam Anda: {jadwal_pengukuran}\n\nSilakan simpan pesan konfirmasi ini saat pengambilan seragam.\n\nSalam Hangat,\nKoperasi Budi Utama",
                'template_konfirmasi_id' => 'seragam_konfirmasi',
                'template_penolakan' => "Yth. Wali Murid / Siswa {nama},\n\nPembayaran seragam Anda sebesar {nominal} terpaksa kami tolak dengan alasan:\n\"{alasan}\"\n\nSilakan lakukan konfirmasi ulang dengan mengunggah bukti transfer yang valid melalui portal pemesanan online.\n\nTerima kasih,\nKoperasi Budi Utama",
                'template_penolakan_id' => 'seragam_penolakan',
            ]);
        }
        return $settings;
    }
}
