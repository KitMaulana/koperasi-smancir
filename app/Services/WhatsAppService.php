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
                'kirimin_api_key' => '',
                'template_simpanan_id' => 'notifikasi_simpanan',
                'template_pinjaman_id' => 'notifikasi_pinjaman',
                'template_angsuran_id' => 'notifikasi_angsuran',
                'template_simpanan' => "Yth. Bapak/Ibu {nama},\n\nTerima kasih, pembayaran Simpanan {jenis_simpanan} Anda sebesar {nominal} telah kami terima pada tanggal {tanggal}.\n\nUntuk mengetahui rincian saldo atau riwayat transaksi silahkan login di budiutama86.com\n\nSalam,\nKoperasi Budi Utama",
                'template_pinjaman' => "Yth. Bapak/Ibu {nama},\n\nPengajuan Pinjaman Anda sebesar {nominal} telah disetujui dan dicairkan pada tanggal {tanggal}.\n\nUntuk mengetahui rincian saldo atau riwayat transaksi silahkan login di budiutama86.com\n\nSalam,\nKoperasi Budi Utama",
                'template_angsuran' => "Yth. Bapak/Ibu {nama},\n\nTerima kasih, pembayaran Angsuran Pinjaman Anda sebesar {nominal} telah kami terima pada tanggal {tanggal}.\n\nUntuk mengetahui rincian saldo atau riwayat transaksi silahkan login di budiutama86.com\n\nSalam,\nKoperasi Budi Utama",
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

        // Determine template and map variables for WABA
        $template = '';
        $templateId = '';
        $variables = [];

        if ($jenis_transaksi == 'Simpanan' || str_starts_with($jenis_transaksi, 'Simpanan')) {
            $template = $settings->template_simpanan;
            $templateId = $settings->template_simpanan_id ?: 'notifikasi_simpanan';
            // Variable order for Simpanan: 1: Nama, 2: Jenis Simpanan, 3: Nominal, 4: Tanggal
            $variables = [
                '1' => $data['nama'] ?? '',
                '2' => $data['jenis_simpanan'] ?? '',
                '3' => $data['nominal'] ?? '',
                '4' => $data['tanggal'] ?? ''
            ];
        } elseif ($jenis_transaksi == 'Pinjaman') {
            $template = $settings->template_pinjaman;
            $templateId = $settings->template_pinjaman_id ?: 'notifikasi_pinjaman';
            // Variable order for Pinjaman: 1: Nama, 2: Nominal, 3: Tanggal
            $variables = [
                '1' => $data['nama'] ?? '',
                '2' => $data['nominal'] ?? '',
                '3' => $data['tanggal'] ?? ''
            ];
        } elseif ($jenis_transaksi == 'Angsuran') {
            $template = $settings->template_angsuran;
            $templateId = $settings->template_angsuran_id ?: 'notifikasi_angsuran';
            // Variable order for Angsuran: 1: Nama, 2: Nominal, 3: Tanggal
            $variables = [
                '1' => $data['nama'] ?? '',
                '2' => $data['nominal'] ?? '',
                '3' => $data['tanggal'] ?? ''
            ];
        }

        if (empty($template)) {
            return false;
        }

        // Parse template text (this is for display in the admin panel)
        $pesan = self::parseTemplate($template, $data);

        // Sanitize phone number to start with 62 format
        $phone = $anggota->no_hp;
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        } elseif (str_starts_with($phone, '8')) {
            $phone = '62' . $phone;
        }

        // Build Kirimin.id WABA payload (nested format for /messages/send)
        $cuidToNameMapping = [
            'cmqvqs8ho2w9o1111kny4m3os' => 'notifikasi_simpanan',
            'cmqvqs8hj2w9m1111obd60y5t' => 'notifikasi_pinjaman',
            'cmqvqs8h72w9k11113f77voos' => 'notifikasi_angsuran',
            'cmqvqs8gs2w9i11110rf22fm8' => 'seragam_pengukuran',
        ];

        $resolvedTemplateName = $templateId;
        if (isset($cuidToNameMapping[$templateId])) {
            $resolvedTemplateName = $cuidToNameMapping[$templateId];
        }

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
            'phone_number' => $phone,
            'message_type' => 'template',
            'template' => [
                'name' => $resolvedTemplateName,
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

        // Store to DB
        \App\Models\WhatsappNotification::create([
            'anggota_id' => $anggota->id,
            'jenis_transaksi' => $jenis_transaksi,
            'transaksi_id' => $transaksi_id,
            'no_hp' => $anggota->no_hp,
            'pesan' => $pesan,
            'payload' => $payload,
            'status' => 'pending',
        ]);

        return true;
    }

    /**
     * Send a WhatsApp message using Kirimin.id WABA API
     * 
     * @param string $target Phone number
     * @param mixed $payload Legacy payload array/JSON or official template payload
     * @return array [success: boolean, response: string]
     */
    public static function send($target, $payload)
    {
        $settings = self::getSettings();
        
        if (!$settings->is_active || empty($settings->kirimin_api_key)) {
            return [
                'success' => false,
                'response' => 'WhatsApp API is disabled or Kirimin.id API Key is missing.',
            ];
        }

        // Format legacy string requests into template payloads if necessary
        if (!is_array($payload)) {
            $decoded = json_decode($payload, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $payload = $decoded;
            } else {
                return [
                    'success' => false,
                    'response' => 'WABA requires template format. Legacy text cannot be sent directly without template payload.',
                ];
            }
        }

        $cuidToNameMapping = [
            'cmqvqs8ho2w9o1111kny4m3os' => 'notifikasi_simpanan',
            'cmqvqs8hj2w9m1111obd60y5t' => 'notifikasi_pinjaman',
            'cmqvqs8h72w9k11113f77voos' => 'notifikasi_angsuran',
            'cmqvqs8gs2w9i11110rf22fm8' => 'seragam_pengukuran',
        ];

        // 1. Convert legacy gateway format to official WABA nested format if detected
        if (isset($payload['templateId']) && isset($payload['recipients'][0])) {
            $recipient = $payload['recipients'][0];
            $rawVars = $recipient['variables'] ?? [];
            ksort($rawVars, SORT_NUMERIC);
            
            $parameters = [];
            foreach ($rawVars as $varValue) {
                $parameters[] = [
                    'type' => 'text',
                    'text' => (string) $varValue
                ];
            }
            
            $cleanPhone = preg_replace('/[^0-9]/', '', $recipient['phoneNumber'] ?? $target);
            if (str_starts_with($cleanPhone, '0')) {
                $cleanPhone = '62' . substr($cleanPhone, 1);
            } elseif (str_starts_with($cleanPhone, '8')) {
                $cleanPhone = '62' . $cleanPhone;
            }

            $templateName = $payload['templateId'];
            if (isset($cuidToNameMapping[$templateName])) {
                $templateName = $cuidToNameMapping[$templateName];
            }

            $payload = [
                'channel' => 'whatsapp',
                'phone_number' => $cleanPhone,
                'message_type' => 'template',
                'template' => [
                    'name' => $templateName,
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
        }

        // 2. Convert flat template format back to nested format if detected
        if (isset($payload['template_id'])) {
            $templateName = $payload['template_id'];
            if (isset($cuidToNameMapping[$templateName])) {
                $templateName = $cuidToNameMapping[$templateName];
            }

            $rawVars = $payload['variables'] ?? [];
            ksort($rawVars, SORT_NUMERIC);
            
            $parameters = [];
            foreach ($rawVars as $varValue) {
                $parameters[] = [
                    'type' => 'text',
                    'text' => (string) $varValue
                ];
            }

            $cleanPhone = preg_replace('/[^0-9]/', '', $payload['phone_number'] ?? $target);
            if (str_starts_with($cleanPhone, '0')) {
                $cleanPhone = '62' . substr($cleanPhone, 1);
            } elseif (str_starts_with($cleanPhone, '8')) {
                $cleanPhone = '62' . $cleanPhone;
            }

            $payload = [
                'channel' => 'whatsapp',
                'phone_number' => $cleanPhone,
                'message_type' => 'template',
                'template' => [
                    'name' => $templateName,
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
        }

        // 3. Ensure template name is translated from CUID if the payload was nested but had a CUID
        if (isset($payload['template']['name'])) {
            $templateName = $payload['template']['name'];
            if (isset($cuidToNameMapping[$templateName])) {
                $payload['template']['name'] = $cuidToNameMapping[$templateName];
            }
        }

        // 4. Inject channel and whatsapp_device_id
        if (is_array($payload)) {
            $payload['channel'] = 'whatsapp';
            if (!isset($payload['whatsapp_device_id']) && !empty($settings->kirimin_device_id)) {
                $payload['whatsapp_device_id'] = $settings->kirimin_device_id;
            }
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $settings->kirimin_api_key,
                'Content-Type' => 'application/json',
            ])->post('https://apiapp.kirimin.id/api/v1/public/messages/send', $payload);

            $result = $response->json();

            if ($response->successful()) {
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
            Log::error('Kirimin.id WhatsApp API Error: ' . $e->getMessage());
            return [
                'success' => false,
                'response' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check status of a sent message
     * 
     * @param string $messageId
     * @return array
     */
    public static function checkStatus($messageId)
    {
        $settings = self::getSettings();
        
        if (empty($settings->kirimin_api_key) || empty($messageId)) {
            return [
                'success' => false,
                'response' => 'API Key or Message ID is missing.',
            ];
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $settings->kirimin_api_key,
                'Content-Type' => 'application/json',
            ])->get("https://apiapp.kirimin.id/api/v1/public/messages/{$messageId}/status");

            $result = $response->json();

            if ($response->successful() && isset($result['success']) && $result['success']) {
                return [
                    'success' => true,
                    'status' => $result['data']['status'] ?? 'unknown',
                    'response' => json_encode($result),
                ];
            }

            return [
                'success' => false,
                'response' => json_encode($result ?? $response->body()),
            ];
        } catch (\Exception $e) {
            Log::error('Kirimin.id Check Status Error: ' . $e->getMessage());
            return [
                'success' => false,
                'response' => $e->getMessage(),
            ];
        }
    }
}
