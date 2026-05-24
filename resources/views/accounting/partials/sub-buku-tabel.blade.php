{{-- Partial: Sub Buku Besar Pembantu Tabel --}}
{{-- Variables: $entries, $judul, $icon, $iconColor --}}

<div class="p-3">
    <h6 class="fw-bold mb-3">
        <i class="fa-solid {{ $icon }} {{ $iconColor }} me-2"></i>{{ $judul }}
    </h6>
</div>

<div class="table-responsive">
    <table class="table table-bordered mb-0 align-middle">
        <thead class="table-light text-center align-middle" style="font-size: 13px;">
            <tr>
                <th rowspan="2" width="12%">TANGGAL</th>
                <th rowspan="2" width="30%">KETERANGAN</th>
                <th rowspan="2" width="10%">REF</th>
                <th rowspan="2" width="14%">DEBIT (Rp)</th>
                <th rowspan="2" width="14%">KREDIT (Rp)</th>
                <th colspan="2" width="20%">SALDO (Rp)</th>
            </tr>
            <tr>
                <th width="10%">DEBIT</th>
                <th width="10%">KREDIT</th>
            </tr>
        </thead>
        <tbody style="font-size: 13px;">
            @php
                $runningBalance = 0;
                $runningDebit = 0;
                $runningCredit = 0;
            @endphp

            @forelse($entries as $entry)
                @php
                    $runningBalance += $entry['debit'] - $entry['credit'];

                    if ($runningBalance < 0) {
                        $runningCredit = abs($runningBalance);
                        $runningDebit = 0;
                    } elseif ($runningBalance > 0) {
                        $runningDebit = $runningBalance;
                        $runningCredit = 0;
                    } else {
                        $runningDebit = 0;
                        $runningCredit = 0;
                    }
                @endphp
                <tr>
                    <td class="text-center">{{ date('d-m-Y', strtotime($entry['tanggal'])) }}</td>
                    <td>{{ $entry['keterangan'] }}</td>
                    <td class="text-center text-muted">{{ $entry['ref'] }}</td>
                    <td class="text-end {{ $entry['debit'] > 0 ? 'text-success' : '' }}">{{ $entry['debit'] > 0 ? number_format($entry['debit'], 0, ',', '.') : '-' }}</td>
                    <td class="text-end {{ $entry['credit'] > 0 ? 'text-danger' : '' }}">{{ $entry['credit'] > 0 ? number_format($entry['credit'], 0, ',', '.') : '-' }}</td>
                    <td class="text-end fw-bold bg-light">{{ $runningDebit > 0 ? number_format($runningDebit, 0, ',', '.') : '-' }}</td>
                    <td class="text-end fw-bold bg-light">{{ $runningCredit > 0 ? number_format($runningCredit, 0, ',', '.') : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center py-4 text-muted">
                        <i class="fa-solid fa-inbox fs-4 d-block mb-2"></i>
                        Belum ada transaksi {{ $judul }} untuk anggota ini.
                    </td>
                </tr>
            @endforelse

            @if($entries->count() > 0)
            <tr class="table-secondary fw-bold" style="font-size: 13px;">
                <td colspan="3" class="text-end">Total</td>
                <td class="text-end text-success">{{ number_format($entries->sum('debit'), 0, ',', '.') }}</td>
                <td class="text-end text-danger">{{ number_format($entries->sum('credit'), 0, ',', '.') }}</td>
                <td class="text-end bg-light">{{ $runningDebit > 0 ? number_format($runningDebit, 0, ',', '.') : '-' }}</td>
                <td class="text-end bg-light">{{ $runningCredit > 0 ? number_format($runningCredit, 0, ',', '.') : '-' }}</td>
            </tr>
            @endif
        </tbody>
    </table>
</div>
