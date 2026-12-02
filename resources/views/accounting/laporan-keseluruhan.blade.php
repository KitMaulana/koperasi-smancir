@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Laporan Keuangan Keseluruhan</h4>
    <div class="d-flex align-items-center gap-2">
        <form action="{{ route('accounting.laporan_keseluruhan') }}" method="GET" class="d-inline-flex align-items-center m-0 gap-2">
            <span class="fw-bold text-secondary">Periode:</span>
            <select name="month" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto;">
                <option value="">Semua Bulan (Tahunan)</option>
                @foreach([
                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
                    7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                ] as $mVal => $mName)
                    <option value="{{ $mVal }}" {{ isset($selectedMonth) && $selectedMonth == $mVal ? 'selected' : '' }}>{{ $mName }}</option>
                @endforeach
            </select>
            <select name="year" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto;">
                @foreach($availableYears as $y)
                    <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
        </form>
        <div style="height: 24px; width: 1px; background-color: #dee2e6;" class="mx-1"></div>
        <a href="{{ route('accounting.laporan_keseluruhan.export', ['format' => 'pdf', 'year' => $selectedYear, 'month' => $selectedMonth]) }}" class="btn btn-outline-danger btn-sm fw-bold"><i class="fa-solid fa-file-pdf"></i> Cetak PDF</a>
        <a href="{{ route('accounting.laporan_keseluruhan.export', ['format' => 'excel', 'year' => $selectedYear, 'month' => $selectedMonth]) }}" class="btn btn-outline-success btn-sm fw-bold"><i class="fa-solid fa-file-excel"></i> Ekspor Excel</a>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-header bg-white py-3">
        <ul class="nav nav-tabs card-header-tabs" id="reportTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-bold text-dark" id="neraca-tab" data-bs-toggle="tab" data-bs-target="#neraca" type="button" role="tab" aria-controls="neraca" aria-selected="true">
                    <i class="fa-solid fa-building-columns text-primary me-1"></i> Neraca
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold text-dark" id="shu-tab" data-bs-toggle="tab" data-bs-target="#shu" type="button" role="tab" aria-controls="shu" aria-selected="false">
                    <i class="fa-solid fa-hand-holding-dollar text-warning me-1"></i> SHU
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold text-dark" id="ekuitas-tab" data-bs-toggle="tab" data-bs-target="#ekuitas" type="button" role="tab" aria-controls="ekuitas" aria-selected="false">
                    <i class="fa-solid fa-wallet text-success me-1"></i> Perubahan Ekuitas
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold text-dark" id="neraca-saldo-tab" data-bs-toggle="tab" data-bs-target="#neraca-saldo" type="button" role="tab" aria-controls="neraca-saldo" aria-selected="false">
                    <i class="fa-solid fa-scale-balanced text-info me-1"></i> Neraca Saldo
                </button>
            </li>
        </ul>
    </div>
    
    <div class="card-body p-4">
        <div class="tab-content" id="reportTabsContent">
            
            <!-- TAB 1: NERACA -->
            <div class="tab-pane fade show active" id="neraca" role="tabpanel" aria-labelledby="neraca-tab">
                <div class="text-center mb-4">
                    <h5 class="fw-bold mb-1">KOPERASI KONSUMEN BUDI UTAMA</h5>
                    <h6 class="text-muted fw-bold">LAPORAN NERACA (BALANCE SHEET)</h6>
                    <p class="text-secondary mb-0" style="font-size: 13px;">
                        Per @if(isset($selectedMonth) && $selectedMonth) {{ [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'][$selectedMonth] }} @else 31 Desember @endif {{ $selectedYear }}
                    </p>
                </div>
                
                <div class="row g-4 border rounded-3 p-3 bg-white">
                    <div class="col-md-6 border-end">
                        <h6 class="fw-bold text-primary mb-3"><i class="fa-solid fa-folder-open me-2"></i> ASET (AKTIVA)</h6>
                        
                        <div class="fw-bold text-secondary mb-1 ps-2" style="font-size: 11px;">AKTIVA LANCAR</div>
                        <table class="table table-hover table-borderless table-sm mb-4">
                            @forelse($compiled['neraca']['asetLancarBalances'] as $aset)
                            <tr>
                                <td class="ps-3">{{ $aset['name'] }}</td>
                                <td class="text-end fw-bold">{{ number_format($aset['saldo'], 0, ',', '.') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td class="ps-3 text-muted fst-italic">Belum ada aset lancar</td>
                                <td class="text-end">0</td>
                            </tr>
                            @endforelse
                            <tr class="table-light border-top">
                                <td class="fw-bold ps-2">Subtotal Aktiva Lancar</td>
                                <td class="text-end fw-bold text-primary">{{ number_format($compiled['neraca']['totalAsetLancar'], 0, ',', '.') }}</td>
                            </tr>
                        </table>

                        <div class="fw-bold text-secondary mb-1 ps-2" style="font-size: 11px;">AKTIVA TETAP</div>
                        <table class="table table-hover table-borderless table-sm mb-0">
                            @forelse($compiled['neraca']['asetTetapBalances'] as $aset)
                            <tr>
                                <td class="ps-3">{{ $aset['name'] }}</td>
                                <td class="text-end fw-bold">{{ number_format($aset['saldo'], 0, ',', '.') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td class="ps-3 text-muted fst-italic">Belum ada aset tetap</td>
                                <td class="text-end">0</td>
                            </tr>
                            @endforelse
                            <tr class="table-light border-top">
                                <td class="fw-bold ps-2">Subtotal Aktiva Tetap</td>
                                <td class="text-end fw-bold text-primary">{{ number_format($compiled['neraca']['totalAsetTetap'], 0, ',', '.') }}</td>
                            </tr>
                        </table>
                    </div>

                    <div class="col-md-6">
                        <h6 class="fw-bold text-warning mb-3"><i class="fa-solid fa-credit-card me-2"></i> KEWAJIBAN (PASIVA)</h6>
                        <table class="table table-hover table-borderless table-sm mb-4">
                            @forelse($compiled['neraca']['kewajibanBalances'] as $kew)
                            <tr>
                                <td>{{ $kew['name'] }}</td>
                                <td class="text-end fw-bold">{{ number_format($kew['saldo'], 0, ',', '.') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td class="text-muted fst-italic">Belum ada kewajiban</td>
                                <td class="text-end">0</td>
                            </tr>
                            @endforelse
                        </table>

                        <h6 class="fw-bold text-success mb-3"><i class="fa-solid fa-piggy-bank me-2"></i> EKUITAS (MODAL)</h6>
                        <table class="table table-hover table-borderless table-sm mb-0">
                            @forelse($compiled['neraca']['ekuitasBalances'] as $eku)
                            <tr>
                                <td>{{ $eku['name'] }}</td>
                                <td class="text-end fw-bold {{ $eku['saldo'] < 0 ? 'text-danger' : '' }}">{{ number_format($eku['saldo'], 0, ',', '.') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td class="text-muted fst-italic">Belum ada ekuitas</td>
                                <td class="text-end">0</td>
                            </tr>
                            @endforelse
                            <tr>
                                <td class="text-muted">SHU Berjalan</td>
                                <td class="text-end fw-bold {{ $compiled['neraca']['shu'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ number_format($compiled['neraca']['shu'], 0, ',', '.') }}
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="row g-0 table-light border rounded-3 mt-3 p-3 bg-light">
                    <div class="col-md-6 d-flex justify-content-between align-items-center py-2 px-3 border-end">
                        <span class="fw-bold text-dark fs-6">TOTAL ASET</span>
                        <span class="fw-bold fs-5 text-primary">Rp {{ number_format($compiled['neraca']['totalAset'], 0, ',', '.') }}</span>
                    </div>
                    <div class="col-md-6 d-flex justify-content-between align-items-center py-2 px-3">
                        <span class="fw-bold text-dark fs-6">TOTAL KEWAJIBAN & EKUITAS</span>
                        <span class="fw-bold fs-5 {{ $compiled['neraca']['totalAset'] == ($compiled['neraca']['totalKewajiban'] + $compiled['neraca']['totalEkuitas']) ? 'text-success' : 'text-danger' }}">
                            Rp {{ number_format($compiled['neraca']['totalKewajiban'] + $compiled['neraca']['totalEkuitas'], 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                @if($compiled['neraca']['totalAset'] != ($compiled['neraca']['totalKewajiban'] + $compiled['neraca']['totalEkuitas']))
                <div class="alert alert-danger d-flex align-items-center mt-3">
                    <i class="fa-solid fa-triangle-exclamation fs-4 me-3"></i>
                    <div>
                        <strong>Peringatan Neraca Tidak Seimbang!</strong> Selisih Rp {{ number_format(abs($compiled['neraca']['totalAset'] - ($compiled['neraca']['totalKewajiban'] + $compiled['neraca']['totalEkuitas'])), 0, ',', '.') }}.
                        @if(!empty($unclosedShu))
                            Terdapat SHU tahun sebelumnya yang belum ditutup:
                            @foreach($unclosedShu as $u)
                                <strong>Rp {{ $u['shu'] < 0 ? '−' : '' }}{{ number_format(abs($u['shu']), 0, ',', '.') }} (tahun {{ $u['year'] }})</strong>{{ $loop->last ? '' : ',' }}
                            @endforeach
                            — jalankan <a href="{{ route('accounting.closing') }}">Tutup Buku Tahunan</a> untuk tahun tersebut, atau isi Saldo Awal {{ $selectedYear }} dengan opsi Override penuh.
                        @else
                            Pastikan saldo awal dan jurnal umum terinput seimbang.
                        @endif
                    </div>
                </div>
                @endif
            </div>
            
            <!-- TAB 2: SHU -->
            <div class="tab-pane fade" id="shu" role="tabpanel" aria-labelledby="shu-tab">
                <div class="text-center mb-4">
                    <h5 class="fw-bold mb-1">KOPERASI KONSUMEN BUDI UTAMA</h5>
                    <h6 class="text-muted fw-bold">LAPORAN SISA HASIL USAHA (SHU)</h6>
                    <p class="text-secondary mb-0" style="font-size: 13px;">
                        Periode Tahun {{ $selectedYear }} {{ isset($selectedMonth) && $selectedMonth ? '(s.d ' . [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'][$selectedMonth] . ')' : '' }}
                    </p>
                </div>

                <div class="table-responsive border rounded-3 p-3 bg-white">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>KETERANGAN</th>
                                <th class="text-end" width="30%">NOMINAL (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="table-primary"><td colspan="2" class="fw-bold" style="font-size: 12px;">PENDAPATAN</td></tr>
                            @forelse($compiled['shu']['pendapatanBalances'] as $pen)
                            <tr>
                                <td class="ps-4">{{ $pen['name'] }}</td>
                                <td class="text-end fw-bold">{{ number_format($pen['saldo'], 0, ',', '.') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td class="ps-4 text-muted fst-italic">Belum ada pendapatan terinput</td>
                                <td class="text-end">0</td>
                            </tr>
                            @endforelse
                            <tr class="table-light border-top">
                                <td class="fw-bold ps-3">TOTAL PENDAPATAN</td>
                                <td class="text-end fw-bold text-success">{{ number_format($compiled['shu']['totalPendapatan'], 0, ',', '.') }}</td>
                            </tr>

                            <tr class="table-warning"><td colspan="2" class="fw-bold" style="font-size: 12px;">BEBAN / BIAYA</td></tr>
                            @forelse($compiled['shu']['bebanBalances'] as $beb)
                            <tr>
                                <td class="ps-4">{{ $beb['name'] }}</td>
                                <td class="text-end fw-bold text-danger">{{ number_format($beb['saldo'], 0, ',', '.') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td class="ps-4 text-muted fst-italic">Belum ada beban terinput</td>
                                <td class="text-end">0</td>
                            </tr>
                            @endforelse
                            <tr class="table-light border-top">
                                <td class="fw-bold ps-3">TOTAL BEBAN</td>
                                <td class="text-end fw-bold text-danger">{{ number_format($compiled['shu']['totalBeban'], 0, ',', '.') }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="table-dark fs-6">
                                <td class="fw-bold">SISA HASIL USAHA (SHU)</td>
                                <td class="text-end fw-bold">{{ number_format($compiled['shu']['shu'], 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            
            <!-- TAB 3: PERUBAHAN EKUITAS -->
            <div class="tab-pane fade" id="ekuitas" role="tabpanel" aria-labelledby="ekuitas-tab">
                <div class="text-center mb-4">
                    <h5 class="fw-bold mb-1">KOPERASI KONSUMEN BUDI UTAMA</h5>
                    <h6 class="text-muted fw-bold">LAPORAN PERUBAHAN EKUITAS (MODAL)</h6>
                    <p class="text-secondary mb-0" style="font-size: 13px;">
                        Periode Tahun {{ $selectedYear }} {{ isset($selectedMonth) && $selectedMonth ? '(s.d ' . [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'][$selectedMonth] . ')' : '' }}
                    </p>
                </div>

                <div class="table-responsive border rounded-3 p-3 bg-white">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>KETERANGAN</th>
                                <th class="text-end" width="30%">NOMINAL (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="table-light fw-bold">
                                <td>MODAL AWAL (Per awal tahun buku)</td>
                                <td class="text-end">{{ number_format($compiled['ekuitas']['modalAwal'], 0, ',', '.') }}</td>
                            </tr>
                            
                            <tr class="table-primary"><td colspan="2" class="fw-bold" style="font-size: 12px;">PENAMBAHAN / PENGURANGAN MODAL TAHUN BERJALAN</td></tr>
                            @forelse($compiled['ekuitas']['ekuitasBalances'] as $eku)
                            <tr>
                                <td class="ps-4">{{ $eku['name'] }}</td>
                                <td class="text-end fw-bold {{ $eku['saldo'] < 0 ? 'text-danger' : '' }}">{{ number_format($eku['saldo'], 0, ',', '.') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td class="ps-4 text-muted fst-italic">Tidak ada penambahan modal lain</td>
                                <td class="text-end">0</td>
                            </tr>
                            @endforelse
                            <tr>
                                <td class="ps-4">Sisa Hasil Usaha (SHU) Berjalan</td>
                                <td class="text-end fw-bold text-success">{{ number_format($compiled['ekuitas']['shu'], 0, ',', '.') }}</td>
                            </tr>
                            <tr class="table-light border-top fw-bold">
                                <td>TOTAL PERUBAHAN MODAL</td>
                                <td class="text-end">{{ number_format($compiled['ekuitas']['penambahanModal'] + $compiled['ekuitas']['shu'], 0, ',', '.') }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="table-dark fs-6">
                                <td class="fw-bold">MODAL AKHIR PER {{ isset($selectedMonth) && $selectedMonth ? 'AKHIR ' . strtoupper([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'][$selectedMonth]) : '31 DESEMBER' }} {{ $selectedYear }}</td>
                                <td class="text-end fw-bold text-warning">{{ number_format($compiled['ekuitas']['modalAkhir'], 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            
            <!-- TAB 4: NERACA SALDO -->
            <div class="tab-pane fade" id="neraca-saldo" role="tabpanel" aria-labelledby="neraca-saldo-tab">
                <div class="text-center mb-4">
                    <h5 class="fw-bold mb-1">KOPERASI KONSUMEN BUDI UTAMA</h5>
                    <h6 class="text-muted fw-bold">NERACA SALDO (TRIAL BALANCE)</h6>
                    <p class="text-secondary mb-0" style="font-size: 13px;">
                        Periode Tahun {{ $selectedYear }} {{ isset($selectedMonth) && $selectedMonth ? '(s.d ' . [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'][$selectedMonth] . ')' : '' }}
                    </p>
                </div>

                <div class="table-responsive border rounded-3 p-3 bg-white">
                    <table class="table table-hover align-middle table-sm">
                        <thead class="table-light">
                            <tr>
                                <th width="15%">KODE AKUN</th>
                                <th>NAMA AKUN</th>
                                <th class="text-end" width="20%">DEBIT (Rp)</th>
                                <th class="text-end" width="20%">KREDIT (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($compiled['neraca_saldo']['accountBalances'] as $acc)
                            <tr>
                                <td class="text-center text-muted fw-bold" style="font-size: 13px;">{{ $acc['code'] }}</td>
                                <td>{{ $acc['name'] }}</td>
                                <td class="text-end text-success fw-bold">{{ $acc['saldo_debit'] > 0 ? number_format($acc['saldo_debit'], 0, ',', '.') : '-' }}</td>
                                <td class="text-end text-danger fw-bold">{{ $acc['saldo_kredit'] > 0 ? number_format($acc['saldo_kredit'], 0, ',', '.') : '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted fst-italic py-3">Belum ada saldo terinput atau transaksi jurnal</td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="table-dark">
                                <td colspan="2" class="text-center fw-bold">TOTAL</td>
                                <td class="text-end fw-bold">{{ number_format($compiled['neraca_saldo']['totalDebit'], 0, ',', '.') }}</td>
                                <td class="text-end fw-bold">{{ number_format($compiled['neraca_saldo']['totalKredit'], 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @if($compiled['neraca_saldo']['totalDebit'] != $compiled['neraca_saldo']['totalKredit'])
                <div class="alert alert-danger d-flex align-items-center mt-3">
                    <i class="fa-solid fa-triangle-exclamation fs-4 me-3"></i>
                    <div>
                        <strong>Peringatan Neraca Saldo Tidak Seimbang!</strong> Total debit tidak sama dengan total kredit. Harap teliti kembali seluruh jurnal transaksi Anda.
                    </div>
                </div>
                @endif
            </div>

        </div>
    </div>
</div>
@endsection
