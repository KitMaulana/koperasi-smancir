@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Neraca (Balance Sheet)</h4>
    <div class="d-flex align-items-center gap-2">
        <form action="{{ route('accounting.neraca') }}" method="GET" class="d-inline-flex align-items-center m-0">
            <span class="me-2 fw-bold text-secondary">Awal s/d. Tahun:</span>
            <select name="year" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto;">
                @foreach($availableYears as $y)
                    <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
        </form>
        <div style="height: 24px; width: 1px; background-color: #dee2e6;" class="mx-1"></div>
        <a href="{{ route('accounting.neraca.export', ['format' => 'pdf', 'year' => $selectedYear]) }}" class="btn btn-outline-danger btn-sm fw-bold"><i class="fa-solid fa-file-pdf"></i> PDF</a>
        <a href="{{ route('accounting.neraca.export', ['format' => 'excel', 'year' => $selectedYear]) }}" class="btn btn-outline-success btn-sm fw-bold"><i class="fa-solid fa-file-excel"></i> Excel</a>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3" style="max-width: 1000px; margin: 0 auto;">
    <div class="card-header bg-white text-center py-4 border-bottom-0">
        <h5 class="fw-bold mb-1">KOPERASI BUDI UTAMA</h5>
        <h6 class="text-muted fw-bold">NERACA LAPORAN KEUANGAN</h6>
    </div>
    
    <div class="card-body p-0">
        <div class="row g-0">
            <!-- SISI KIRI: ASET -->
            <div class="col-md-6 border-end">
                <div class="p-4">
                    <h6 class="fw-bold text-primary mb-3 align-items-center d-flex"><i class="fa-solid fa-building-columns me-2"></i> ASET (AKTIVA)</h6>
                    
                    <table class="table table-borderless mb-0 table-sm">
                        @forelse($asetBalances as $aset)
                        <tr>
                            <td>{{ $aset['name'] }}</td>
                            <td class="text-end fw-bold">{{ number_format($aset['saldo'], 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td class="text-muted fst-italic">Belum ada aset</td>
                            <td class="text-end">0</td>
                        </tr>
                        @endforelse
                    </table>
                </div>
            </div>

            <!-- SISI KANAN: KEWAJIBAN & EKUITAS -->
            <div class="col-md-6 border-end">
                <div class="p-4">
                    <h6 class="fw-bold text-warning mb-3 align-items-center d-flex"><i class="fa-solid fa-hand-holding-dollar me-2"></i> KEWAJIBAN (PASIVA)</h6>
                    
                    <table class="table table-borderless mb-4 table-sm">
                        @forelse($kewajibanBalances as $kew)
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

                    <h6 class="fw-bold text-success mb-3 align-items-center d-flex"><i class="fa-solid fa-wallet me-2"></i> EKUITAS (MODAL)</h6>
                    
                    <table class="table table-borderless mb-0 table-sm">
                        @forelse($ekuitasBalances as $eku)
                        <tr>
                            <td>{{ $eku['name'] }}</td>
                            <td class="text-end fw-bold">{{ number_format($eku['saldo'], 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td class="text-muted fst-italic">Belum ada ekuitas terinput</td>
                            <td class="text-end">0</td>
                        </tr>
                        @endforelse
                        <!-- SHU is part of equity in neraca -->
                        <tr>
                            <td class="text-muted">SHU Berjalan</td>
                            <td class="text-end fw-bold {{ $shu >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ number_format($shu, 0, ',', '.') }}
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

        </div>

        <!-- TOTAL FOOTER -->
        <div class="row g-0 table-light border-top">
            <div class="col-md-6 border-end py-3 px-4 d-flex justify-content-between align-items-center">
                <div class="fw-bold fs-6">TOTAL ASET</div>
                <div class="fw-bold fs-5 text-primary">{{ number_format($totalAset, 0, ',', '.') }}</div>
            </div>
            <div class="col-md-6 border-end py-3 px-4 d-flex justify-content-between align-items-center bg-light">
                <div class="fw-bold fs-6">TOTAL KEWAJIBAN & EKUITAS</div>
                <div class="fw-bold fs-5 {{ $totalAset == ($totalKewajiban + $totalEkuitas) ? 'text-success' : 'text-danger' }}">
                    {{ number_format($totalKewajiban + $totalEkuitas, 0, ',', '.') }}
                </div>
            </div>
        </div>

    </div>
</div>

@if($totalAset != ($totalKewajiban + $totalEkuitas))
<div class="mt-4 px-3" style="max-width: 1000px; margin: 0 auto;">
    <div class="alert alert-danger d-flex align-items-center">
        <i class="fa-solid fa-triangle-exclamation fs-4 me-3"></i>
        <div>
            <strong>Peringatan Neraca Tidak Seimbang (Unbalanced)!</strong><br>
            Total Aset (Aktiva) tidak sama dengan Total Kewajiban & Ekuitas (Pasiva). Hal ini dapat terjadi bila ada jurnal manual atau perubahan skema akun yang tidak seimbang.
        </div>
    </div>
</div>
@endif

@endsection
