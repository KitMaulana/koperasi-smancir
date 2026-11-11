{{-- Halaman Cetak Laporan Buku Besar Pembantu --}}
{{-- Menampilkan SEMUA 5 sub buku dalam satu halaman cetak --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Buku Besar Pembantu - {{ $selectedGuru->nama_anggota }}</title>
    <style>
        /* ===== Base Reset ===== */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 11px;
            color: #222;
            background: #fff;
            padding: 15mm 10mm;
        }

        /* ===== Header / Kop Surat ===== */
        .print-header {
            text-align: center;
            border-bottom: 3px double #333;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .print-header h2 {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 1px;
            margin-bottom: 2px;
            color: #111;
        }
        .print-header h3 {
            font-size: 14px;
            font-weight: 600;
            color: #444;
            margin-bottom: 4px;
        }
        .print-header p {
            font-size: 10px;
            color: #666;
        }

        /* ===== Info Anggota ===== */
        .info-anggota {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding: 10px 14px;
            border: 1px solid #ccc;
            border-radius: 4px;
            background: #fafafa;
        }
        .info-anggota .info-left table td {
            font-size: 11px;
            padding: 2px 8px 2px 0;
        }
        .info-anggota .info-left table td.label-td {
            font-weight: 600;
            color: #555;
        }
        .info-anggota .info-right {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        .info-right .saldo-box {
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 6px 12px;
            min-width: 90px;
            background: #fff;
        }
        .saldo-box .saldo-label {
            font-size: 8px;
            font-weight: 700;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .saldo-box .saldo-value {
            font-size: 12px;
            font-weight: 700;
            color: #222;
        }

        /* ===== Periode ===== */
        .periode-info {
            font-size: 10px;
            color: #666;
            margin-bottom: 8px;
            text-align: right;
        }

        /* ===== Section / Sub Buku ===== */
        .sub-buku-section {
            margin-bottom: 18px;
            page-break-inside: avoid;
        }
        .sub-buku-section h4 {
            font-size: 13px;
            font-weight: 700;
            color: #222;
            padding: 6px 10px;
            background: #f0f0f0;
            border-left: 4px solid #333;
            margin-bottom: 6px;
        }
        .sub-buku-section h4 .section-number {
            display: inline-block;
            background: #333;
            color: #fff;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            text-align: center;
            line-height: 20px;
            font-size: 10px;
            margin-right: 8px;
        }

        /* ===== Tabel ===== */
        table.sub-buku-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
            font-size: 10px;
        }
        table.sub-buku-table thead th {
            background: #e8e8e8;
            font-weight: 700;
            font-size: 10px;
            text-align: center;
            padding: 5px 6px;
            border: 1px solid #bbb;
            color: #333;
        }
        table.sub-buku-table tbody td {
            padding: 4px 6px;
            border: 1px solid #ccc;
            vertical-align: middle;
        }
        table.sub-buku-table tbody tr:nth-child(even) {
            background: #fafafa;
        }
        table.sub-buku-table .text-end { text-align: right; }
        table.sub-buku-table .text-center { text-align: center; }
        table.sub-buku-table .text-success { color: #198754; }
        table.sub-buku-table .text-danger { color: #dc3545; }
        table.sub-buku-table .fw-bold { font-weight: 700; }

        /* Total Row */
        table.sub-buku-table tr.total-row {
            background: #e8e8e8;
            font-weight: 700;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 12px;
            color: #999;
            font-style: italic;
        }

        /* ===== Akumulasi Jasa ===== */
        .akumulasi-jasa {
            margin-top: 6px;
            padding: 8px 12px;
            background: #f8f8f8;
            border: 1px dashed #ccc;
            border-radius: 4px;
        }
        .akumulasi-jasa h5 {
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 6px;
            color: #333;
        }
        .akumulasi-jasa .jasa-items {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .akumulasi-jasa .jasa-item {
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 4px 10px;
            background: #fff;
            font-size: 10px;
        }
        .akumulasi-jasa .jasa-item .tahun {
            font-weight: 600;
            color: #666;
            font-size: 9px;
        }
        .akumulasi-jasa .jasa-item .nominal {
            font-weight: 700;
            color: #222;
        }

        /* ===== Footer Cetak ===== */
        .print-footer {
            margin-top: 25px;
            padding-top: 10px;
            border-top: 1px solid #ccc;
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            color: #888;
        }

        /* ===== Print Button (Only on Screen) ===== */
        .print-actions {
            text-align: center;
            margin-bottom: 20px;
        }
        .print-actions button {
            padding: 10px 30px;
            font-size: 14px;
            font-weight: 600;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            margin: 0 5px;
        }
        .btn-print {
            background: #0d6efd;
            color: #fff;
        }
        .btn-print:hover { background: #0b5ed7; }
        .btn-close-print {
            background: #6c757d;
            color: #fff;
        }
        .btn-close-print:hover { background: #5a6268; }

        /* ===== Print Media ===== */
        @media print {
            body {
                padding: 5mm;
            }
            .print-actions {
                display: none !important;
            }
            .sub-buku-section {
                page-break-inside: avoid;
            }
            @page {
                size: A4 portrait;
                margin: 10mm 8mm;
            }
        }
    </style>
</head>
<body>

    {{-- Tombol Cetak (hanya tampil di layar) --}}
    <div class="print-actions">
        <button class="btn-print" onclick="window.print()">🖨️ Cetak Sekarang</button>
        <button class="btn-close-print" onclick="window.close()">✕ Tutup</button>
    </div>

    {{-- Header Kop Surat --}}
    <div class="print-header">
        <h2>KOPERASI BUDI UTAMA</h2>
        <h3>Laporan Buku Besar Pembantu</h3>
        <p>SMA Negeri 1 Cibinong</p>
    </div>

    {{-- Info Anggota --}}
    @php
        $saldoPokok = $entriesSimpananPokok->sum('credit') - $entriesSimpananPokok->sum('debit');
        $saldoWajib = $entriesSimpananWajib->sum('credit') - $entriesSimpananWajib->sum('debit');
        $saldoSukarela = $entriesSimpananSukarela->sum('credit') - $entriesSimpananSukarela->sum('debit');
        $saldoJasa = $entriesJasa->sum('credit') - $entriesJasa->sum('debit');
        $saldoAngsuran = $entriesAngsuranPokok->sum('debit') - $entriesAngsuranPokok->sum('credit');
    @endphp

    <div class="info-anggota">
        <div class="info-left">
            <table>
                <tr>
                    <td class="label-td">Nama Anggota</td>
                    <td>: <strong>{{ $selectedGuru->nama_anggota }}</strong></td>
                </tr>
                <tr>
                    <td class="label-td">Kode Anggota</td>
                    <td>: {{ $selectedGuru->kode_anggota }}</td>
                </tr>
                <tr>
                    <td class="label-td">Jenis Anggota</td>
                    <td>: {{ ucfirst($selectedGuru->jenis_anggota) }}</td>
                </tr>
                @if(request('start_date') || request('end_date'))
                <tr>
                    <td class="label-td">Periode</td>
                    <td>: {{ request('start_date') ? date('d/m/Y', strtotime(request('start_date'))) : 'Awal' }} — {{ request('end_date') ? date('d/m/Y', strtotime(request('end_date'))) : 'Sekarang' }}</td>
                </tr>
                @endif
            </table>
        </div>
        <div class="info-right">
            @php
                $fmtRpPrint = fn ($val) => ($val < 0 ? '-Rp ' : 'Rp ') . number_format(abs($val), 0, ',', '.');
            @endphp
            <div class="saldo-box">
                <div class="saldo-label">Simp. Pokok</div>
                <div class="saldo-value" style="{{ $saldoPokok < 0 ? 'color: #dc3545;' : '' }}">{{ $fmtRpPrint($saldoPokok) }}</div>
            </div>
            <div class="saldo-box">
                <div class="saldo-label">Simp. Wajib</div>
                <div class="saldo-value" style="{{ $saldoWajib < 0 ? 'color: #dc3545;' : '' }}">{{ $fmtRpPrint($saldoWajib) }}</div>
            </div>
            <div class="saldo-box">
                <div class="saldo-label">Simp. Sukarela</div>
                <div class="saldo-value" style="{{ $saldoSukarela < 0 ? 'color: #dc3545;' : '' }}">{{ $fmtRpPrint($saldoSukarela) }}</div>
            </div>
            <div class="saldo-box">
                <div class="saldo-label">Jasa Pinjaman</div>
                <div class="saldo-value" style="{{ $saldoJasa < 0 ? 'color: #dc3545;' : '' }}">{{ $fmtRpPrint($saldoJasa) }}</div>
            </div>
            <div class="saldo-box" style="background: #222; border-color: #222;">
                <div class="saldo-label" style="color: #ccc;">Sisa Pinjaman</div>
                <div class="saldo-value" style="color: {{ $saldoAngsuran < 0 ? '#fca5a5' : '#fff' }};">{{ $fmtRpPrint($saldoAngsuran) }}</div>
            </div>
        </div>
    </div>

    {{-- ================================================================ --}}
    {{-- SUB BUKU 1: SIMPANAN POKOK --}}
    {{-- ================================================================ --}}
    <div class="sub-buku-section">
        <h4><span class="section-number">1</span> Simpanan Pokok</h4>
        @include('accounting.partials.sub-buku-tabel-print', ['entries' => $entriesSimpananPokok, 'judul' => 'Simpanan Pokok'])
    </div>

    {{-- ================================================================ --}}
    {{-- SUB BUKU 2: SIMPANAN WAJIB --}}
    {{-- ================================================================ --}}
    <div class="sub-buku-section">
        <h4><span class="section-number">2</span> Simpanan Wajib</h4>
        @include('accounting.partials.sub-buku-tabel-print', ['entries' => $entriesSimpananWajib, 'judul' => 'Simpanan Wajib'])
    </div>

    {{-- ================================================================ --}}
    {{-- SUB BUKU 3: SIMPANAN SUKARELA --}}
    {{-- ================================================================ --}}
    <div class="sub-buku-section">
        <h4><span class="section-number">3</span> Simpanan Sukarela</h4>
        @include('accounting.partials.sub-buku-tabel-print', ['entries' => $entriesSimpananSukarela, 'judul' => 'Simpanan Sukarela'])
    </div>

    {{-- ================================================================ --}}
    {{-- SUB BUKU 4: JASA PINJAMAN --}}
    {{-- ================================================================ --}}
    <div class="sub-buku-section">
        <h4><span class="section-number">4</span> Jasa Pinjaman</h4>
        @include('accounting.partials.sub-buku-tabel-print', ['entries' => $entriesJasa, 'judul' => 'Jasa Pinjaman'])

        {{-- Akumulasi Jasa Per Tahun --}}
        @if($entriesJasa && $entriesJasa->count() > 0)
        <div class="akumulasi-jasa">
            <h5>📊 Akumulasi Jasa Pinjaman Per Tahun</h5>
            <div class="jasa-items">
                @php
                    $jasaPerTahun = $entriesJasa->groupBy(function($item) {
                        return date('Y', strtotime($item['tanggal']));
                    })->map(function($yearEntries) {
                        return $yearEntries->sum('credit') - $yearEntries->sum('debit');
                    })->sortKeysDesc();
                @endphp
                @foreach($jasaPerTahun as $tahun => $totalJasaTahun)
                <div class="jasa-item">
                    <span class="tahun">Tahun {{ $tahun }}:</span>
                    <span class="nominal">Rp {{ number_format($totalJasaTahun, 0, ',', '.') }}</span>
                </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>

    {{-- ================================================================ --}}
    {{-- SUB BUKU 5: ANGSURAN POKOK --}}
    {{-- ================================================================ --}}
    <div class="sub-buku-section">
        <h4><span class="section-number">5</span> Angsuran Pokok</h4>
        @include('accounting.partials.sub-buku-tabel-print', ['entries' => $entriesAngsuranPokok, 'judul' => 'Angsuran Pokok'])
    </div>

    {{-- Footer --}}
    <div class="print-footer">
        <span>Dicetak pada: {{ date('d/m/Y H:i') }}</span>
        <span>Koperasi Budi Utama — Sistem Informasi Koperasi</span>
    </div>

</body>
</html>
