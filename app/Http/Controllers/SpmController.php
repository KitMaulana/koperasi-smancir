<?php

namespace App\Http\Controllers;

use App\Models\Spm;
use App\Models\User;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class SpmController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = auth()->user();

        // Access check: only admins can access SPM menu
        if (!$user->isSpmSubmitter()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menu ini.');
        }

        // Get SPMs submitted by current user
        $mySpms = Spm::where('user_id', $user->id)
            ->with(['user', 'approver'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Initialize variables
        $pendingSpms = collect();
        $historySpms = collect();

        // Admin Super (Ketua Koperasi) can approve/reject
        if ($user->isSuperAdmin()) {
            // Pending SPMs submitted by others (to prevent self-approval)
            $pendingSpms = Spm::where('status', 'pending')
                ->where('user_id', '!=', $user->id)
                ->with('user')
                ->orderBy('created_at', 'asc')
                ->get();

            // All approved/rejected SPMs
            $historySpms = Spm::where('status', '!=', 'pending')
                ->with(['user', 'approver'])
                ->orderBy('updated_at', 'desc')
                ->get();
        }

        return view('spm.index', compact('mySpms', 'pendingSpms', 'historySpms'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        if (!$user->isSpmSubmitter()) {
            abort(403);
        }

        // Sanitize amount from dot separators
        if ($request->has('amount')) {
            $request->merge([
                'amount' => str_replace('.', '', $request->amount)
            ]);
        }

        $request->validate([
            'purpose' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1',
        ]);

        Spm::create([
            'user_id' => $user->id,
            'purpose' => $request->purpose,
            'amount' => $request->amount,
            'status' => 'pending',
        ]);

        return redirect()->route('spm.index')->with('success', 'Pengajuan pencairan dana SPM berhasil dikirim.');
    }

    /**
     * Approve the specified resource.
     */
    public function approve(Request $request, Spm $spm)
    {
        $user = auth()->user();

        if (!$user->isSuperAdmin()) {
            abort(403, 'Hanya Admin Super yang dapat menyetujui SPM.');
        }

        // Prevent self-approval
        if ($spm->user_id === $user->id) {
            return redirect()->route('spm.index')->with('error', 'Anda tidak dapat menyetujui pengajuan SPM Anda sendiri.');
        }

        $approvedAt = now();
        $timestampStr = $approvedAt->translatedFormat('d-m-Y H:i:s');
        
        // Generate TTE string
        $hashStr = md5($spm->id . '|' . $spm->amount . '|' . $approvedAt->timestamp);
        $signatureText = "TTE KETUA KOPERASI BUDI UTAMA\n"
                       . "ID SPM: SPM/2026/{$spm->id}\n"
                       . "Keperluan: {$spm->purpose}\n"
                       . "Nominal: Rp " . number_format($spm->amount, 0, ',', '.') . "\n"
                       . "Pemohon: {$spm->user->name}\n"
                       . "Penyetuju: {$user->name}\n"
                       . "Waktu: {$timestampStr} WIB\n"
                       . "Verification: {$hashStr}";

        $spm->update([
            'status' => 'approved',
            'approved_by' => $user->id,
            'approved_at' => $approvedAt,
            'rejection_reason' => null,
            'qr_code_signature' => $signatureText,
        ]);

        return redirect()->route('spm.index')->with('success', 'SPM berhasil disetujui dengan tanda tangan elektronik.');
    }

    /**
     * Reject the specified resource.
     */
    public function reject(Request $request, Spm $spm)
    {
        $user = auth()->user();

        if (!$user->isSuperAdmin()) {
            abort(403, 'Hanya Admin Super yang dapat menolak SPM.');
        }

        // Prevent self-rejection
        if ($spm->user_id === $user->id) {
            return redirect()->route('spm.index')->with('error', 'Anda tidak dapat menolak pengajuan SPM Anda sendiri.');
        }

        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        $spm->update([
            'status' => 'rejected',
            'approved_by' => $user->id,
            'approved_at' => now(),
            'rejection_reason' => $request->rejection_reason,
            'qr_code_signature' => null,
        ]);

        return redirect()->route('spm.index')->with('success', 'Pengajuan SPM berhasil ditolak dengan alasan dicantumkan.');
    }

    /**
     * Print the specified SPM to PDF.
     */
    public function printPdf(Spm $spm)
    {
        $user = auth()->user();

        if (!$user->isSpmSubmitter()) {
            abort(403);
        }

        // Only allow viewing approved SPMs
        if ($spm->status !== 'approved') {
            abort(403, 'Hanya SPM yang sudah disetujui yang dapat dicetak.');
        }

        // Generate QR code SVG (inline SVG)
        $qrCodeDataUri = '';
        if (class_exists(\chillerlan\QRCode\QRCode::class) && $spm->qr_code_signature) {
            try {
                $options = new \chillerlan\QRCode\QROptions([
                    'eccLevel' => 'L',
                    'addQuietzone' => true,
                    'svgConnectPaths' => true,
                ]);
                $qrCodeDataUri = (new \chillerlan\QRCode\QRCode($options))->render($spm->qr_code_signature);
            } catch (\Exception $e) {
                // Fallback to text
            }
        }

        // Spell out number in Indonesian (Terbilang)
        $terbilang = $this->terbilang($spm->amount) . ' Rupiah';

        $data = compact('spm', 'qrCodeDataUri', 'terbilang');

        return Pdf::loadView('pdf.spm', $data)
            ->setPaper('a4', 'portrait')
            ->download('SPM-Koperasi-Budi-Utama-' . $spm->id . '.pdf');
    }

    /**
     * Simple spelling function for Rupiah.
     */
    private function terbilang($number)
    {
        $number = abs($number);
        $words = ["", "Satu", "Dua", "Tiga", "Empat", "Lima", "Enam", "Tujuh", "Delapan", "Sembilan", "Sepuluh", "Sebelas"];
        $temp = "";

        if ($number < 12) {
            $temp = " " . $words[$number];
        } else if ($number < 20) {
            $temp = $this->terbilang($number - 10) . " Belas";
        } else if ($number < 100) {
            $temp = $this->terbilang(floor($number / 10)) . " Puluh" . $this->terbilang($number % 10);
        } else if ($number < 200) {
            $temp = " Seratus" . $this->terbilang($number - 100);
        } else if ($number < 1000) {
            $temp = $this->terbilang(floor($number / 100)) . " Ratus" . $this->terbilang($number % 100);
        } else if ($number < 2000) {
            $temp = " Seribu" . $this->terbilang($number - 1000);
        } else if ($number < 1000000) {
            $temp = $this->terbilang(floor($number / 1000)) . " Ribu" . $this->terbilang($number % 1000);
        } else if ($number < 1000000000) {
            $temp = $this->terbilang(floor($number / 1000000)) . " Juta" . $this->terbilang($number % 1000000);
        } else if ($number < 1000000000000) {
            $temp = $this->terbilang(floor($number / 1000000000)) . " Miliar" . $this->terbilang(fmod($number, 1000000000));
        }

        return trim($temp);
    }
}
