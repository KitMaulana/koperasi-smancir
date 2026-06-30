@extends('pdf.layout')

@section('content')
    <style>
        table { font-size: 10px; width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 4px 6px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; text-align: center; }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .fw-bold { font-weight: bold; }
        .text-success { color: green; }
        .text-danger { color: red; }
    </style>
    <table>
        <thead>
            <tr>
                <th width="4%">No</th>
                <th width="14%">Nama Siswa</th>
                <th width="9%">NISN</th>
                <th width="12%">Asal SMP</th>
                <th width="10%">Jalur Masuk</th>
                <th width="6%">Kelas</th>
                <th width="3%">L/P</th>
                @foreach($jenisList as $jenis)
                    <th>{{ strtoupper($jenis) }}</th>
                @endforeach
                <th width="6%">Paket?</th>
                <th width="8%">Target (Rp)</th>
                <th width="8%">Bayar (Rp)</th>
                <th width="8%">Sisa (Rp)</th>
                <th width="7%">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($seragams as $index => $s)
                @php
                    $targetTagihan = $s->getTargetTagihan();
                    $totalBayar = $s->totalTerbayar();
                    $sisaHutang = $s->getSisaHutang();
                    $isLunas = $s->isLunas();
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="fw-bold">{{ $s->nama_siswa }}</td>
                    <td class="text-center">{{ $s->nisn ?: '-' }}</td>
                    <td>{{ $s->asal_smp ?: '-' }}</td>
                    <td class="text-center">{{ $s->jalur_masuk ?: '-' }}</td>
                    <td class="text-center">{{ $s->kelas ?: '-' }}</td>
                    <td class="text-center">{{ $s->jenis_kelamin ?: '-' }}</td>
                    @foreach($jenisList as $jenis)
                        @php
                            $detail = $s->getSeragamDetail($jenis);
                            $ukuran = $detail['ukuran'] ?? '';
                            $status = ($detail['status'] ?? false) ? '✓' : '';
                        @endphp
                        <td class="text-center">
                            {{ $ukuran }} @if($status) <span class="text-success">{{ $status }}</span> @endif
                        </td>
                    @endforeach
                    <td class="text-center" style="font-size: 8.5px;">{{ $s->beli_paket ? 'PAKET' : 'SATUAN' }}</td>
                    <td class="text-end">{{ number_format($targetTagihan, 0, ',', '.') }}</td>
                    <td class="text-end fw-bold text-success">{{ number_format($totalBayar, 0, ',', '.') }}</td>
                    <td class="text-end fw-bold {{ $isLunas ? 'text-success' : 'text-danger' }}">{{ number_format($sisaHutang, 0, ',', '.') }}</td>
                    <td class="text-center fw-bold {{ $isLunas ? 'text-success' : 'text-danger' }}" style="font-size: 9px;">
                        {{ $targetTagihan > 0 ? ($isLunas ? 'LUNAS' : 'HUTANG') : '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 11 + count($jenisList) }}" class="text-center">Belum ada data siswa.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
