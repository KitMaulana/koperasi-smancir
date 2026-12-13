@extends('pdf.layout', ['title' => 'JURNAL UMUM', 'subtitle' => \App\Support\PeriodeLaporan::rentang($startDate ?? null, $endDate ?? null)])

@section('content')
<table>
    <thead>
        <tr>
            <th width="12%">TANGGAL</th>
            <th width="10%">REF</th>
            <th>KETERANGAN / NAMA AKUN</th>
            <th width="10%">REF AKUN</th>
            <th width="15%">DEBIT (Rp)</th>
            <th width="15%">KREDIT (Rp)</th>
        </tr>
    </thead>
    <tbody>
        @foreach($journals as $journal)
            @foreach($journal->details as $index => $detail)
            <tr>
                @if($index === 0)
                <td rowspan="{{ $journal->details->count() }}" class="text-center" style="vertical-align: top;">
                    {{ date('d-m-Y', strtotime($journal->transaction_date)) }}
                </td>
                <td rowspan="{{ $journal->details->count() }}" class="text-center" style="vertical-align: top;">
                    {{ $journal->reference_code }}
                </td>
                @endif
                
                <td style="{{ $detail->credit > 0 ? 'padding-left: 30px;' : '' }}">
                    <div class="fw-bold">{{ $detail->account->name }}</div>
                    @if($index === 0)
                        <small style="font-size: 10px; color: #666;">({{ $journal->description }})</small>
                    @endif
                </td>
                <td class="text-center">{{ $detail->account->code }}</td>
                <td class="text-end fw-bold text-success">{{ $detail->debit > 0 ? number_format($detail->debit, 0, ',', '.') : '-' }}</td>
                <td class="text-end fw-bold text-danger">{{ $detail->credit > 0 ? number_format($detail->credit, 0, ',', '.') : '-' }}</td>
            </tr>
            @endforeach
        @endforeach
    </tbody>
    <tfoot style="background-color: #f1f2f6;">
        <tr>
            <td colspan="4" class="text-end fw-bold" style="padding-right: 15px; border-top: 2px solid #333;">TOTAL KESELURUHAN</td>
            <td class="text-end fw-bold text-success" style="border-top: 2px solid #333;">Rp {{ number_format($totalDebit, 0, ',', '.') }}</td>
            <td class="text-end fw-bold text-danger" style="border-top: 2px solid #333;">Rp {{ number_format($totalCredit, 0, ',', '.') }}</td>
        </tr>
    </tfoot>
</table>
@endsection
