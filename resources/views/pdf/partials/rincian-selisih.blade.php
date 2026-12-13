{{-- Rincian tiap temuan penyebab selisih; dipakai PDF dan sheet Excel "Keterangan Selisih". --}}
@php
    $rp = fn ($v) => \App\Support\KeteranganSelisih::rupiah((float) $v);
    // Nilai saldo tanpa tanda plus; tanda hanya dipakai untuk selisih.
    $saldo = fn ($v) => ltrim($rp($v), '+');
    $sel = 'border: 1px solid #ccc; padding: 3px 4px; vertical-align: top;';
    $kepala = $sel . ' background-color: #f0f2f5; font-weight: bold; text-align: center;';
    $temuanPerAkun = collect($audit['items'])->groupBy('account_code');
@endphp

@forelse($reconciliationSummary as $code => $row)
    @continue(abs($row['diff_vs_all']) < 0.01 && !$temuanPerAkun->has($code))

    {{-- Dipecah per 100 baris karena DomPDF melambat tajam pada tabel panjang. --}}
    @php $potongan = $temuanPerAkun->get($code, collect())->values()->chunk(100); @endphp
    @if($potongan->isEmpty())
        @php $potongan = collect([collect()]); @endphp
    @endif

    @foreach($potongan as $bagian)
    <table style="width: 100%; border-collapse: collapse; font-size: 8.5px; {{ $loop->last ? 'margin-bottom: 10px;' : 'margin-bottom: 0;' }}">
        <thead>
            <tr>
                <th colspan="5" style="{{ $sel }} background-color: #dde3ec; text-align: left;">
                    Akun {{ $code }} - {{ $row['account_name'] }} &mdash; Selisih (Neraca Lajur - Anggota): {{ $rp($row['diff_vs_all']) }}
                </th>
            </tr>
            <tr>
                <th width="5%" style="{{ $kepala }}">No</th>
                <th width="56%" style="{{ $kepala }}">Temuan dan Penjelasan</th>
                <th width="13%" style="{{ $kepala }}">Di Neraca Lajur</th>
                <th width="13%" style="{{ $kepala }}">Di Rekap Anggota</th>
                <th width="13%" style="{{ $kepala }}">Dampak Selisih</th>
            </tr>
        </thead>
        <tbody>
            @foreach($bagian as $item)
            <tr>
                <td style="{{ $sel }} text-align: center;">{{ $loop->parent->index * 100 + $loop->iteration }}</td>
                <td style="{{ $sel }}"><strong>{{ $item['title'] }}</strong><br>{{ $item['description'] }}</td>
                <td style="{{ $sel }} text-align: right;">{{ $saldo($item['gl_amount']) }}</td>
                <td style="{{ $sel }} text-align: right;">{{ $saldo($item['member_amount']) }}</td>
                <td style="{{ $sel }} text-align: right; font-weight: bold;">{{ $rp($item['impact']) }}</td>
            </tr>
            @endforeach

            @if($loop->last)
            <tr>
                <td colspan="4" style="{{ $sel }} text-align: right; font-weight: bold;">Jumlah terjelaskan</td>
                <td style="{{ $sel }} text-align: right; font-weight: bold;">{{ $rp($row['explained_diff']) }}</td>
            </tr>
            <tr>
                <td colspan="4" style="{{ $sel }} text-align: right; font-weight: bold;">Sisa belum terjelaskan{{ abs($row['residual_diff']) >= 0.01 ? ' (perlu ditinjau manual)' : '' }}</td>
                <td style="{{ $sel }} text-align: right; font-weight: bold;">{{ $rp($row['residual_diff']) }}</td>
            </tr>
            @endif
        </tbody>
    </table>
    @endforeach
@empty
@endforelse

@if(empty($audit['items']) && collect($reconciliationSummary)->every(fn ($r) => abs($r['diff_vs_all']) < 0.01))
    <p style="font-size: 9px;">Tidak ada selisih antara Neraca Lajur dan rekapitulasi anggota pada periode ini.</p>
@endif
