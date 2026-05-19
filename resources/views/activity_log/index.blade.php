@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0 text-dark">History Akun</h4>
        <p class="text-muted mb-0">Catatan aktivitas admin, penginputan, penghapusan, dll.</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <form method="GET" action="{{ route('history-akun.index') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="role" class="form-label fw-bold text-secondary">Status Admin / Role</label>
                <select name="role" id="role" class="form-select">
                    <option value="">Semua Status/Role</option>
                    <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admin Utama</option>
                    <option value="admin_ksp" {{ request('role') == 'admin_ksp' ? 'selected' : '' }}>Admin KSP</option>
                    <option value="admin_tabsis" {{ request('role') == 'admin_tabsis' ? 'selected' : '' }}>Admin Tabsis</option>
                    <option value="admin_kopmart" {{ request('role') == 'admin_kopmart' ? 'selected' : '' }}>Admin Kopmart</option>
                    <option value="admin_psas" {{ request('role') == 'admin_psas' ? 'selected' : '' }}>Admin PSAS</option>
                    <option value="guru" {{ request('role') == 'guru' ? 'selected' : '' }}>Guru</option>
                    <option value="siswa" {{ request('role') == 'siswa' ? 'selected' : '' }}>Siswa</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="start_date" class="form-label fw-bold text-secondary">Tanggal Mulai</label>
                <input type="date" name="start_date" id="start_date" class="form-control" value="{{ request('start_date') }}">
            </div>
            <div class="col-md-3">
                <label for="end_date" class="form-label fw-bold text-secondary">Tanggal Selesai</label>
                <input type="date" name="end_date" id="end_date" class="form-control" value="{{ request('end_date') }}">
            </div>
            <div class="col-md-2">
                <label for="sort" class="form-label fw-bold text-secondary">Urutkan Tanggal</label>
                <select name="sort" id="sort" class="form-select">
                    <option value="desc" {{ request('sort') == 'desc' ? 'selected' : '' }}>Terbaru</option>
                    <option value="asc" {{ request('sort') == 'asc' ? 'selected' : '' }}>Terlama</option>
                </select>
            </div>
            <div class="col-md-1 d-grid">
                <button type="submit" class="btn btn-primary-custom fw-bold">Cari</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="text-secondary fw-semibold">Waktu</th>
                        <th class="text-secondary fw-semibold">Pengguna</th>
                        <th class="text-secondary fw-semibold">Aksi</th>
                        <th class="text-secondary fw-semibold">Terkait</th>
                        <th class="text-secondary fw-semibold">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    <tr>
                        <td>{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td>
                            @if($log->causer)
                                <div class="fw-bold text-dark">{{ $log->causer->name }}</div>
                                <div class="small text-muted">{{ $log->causer->role }}</div>
                            @else
                                <span class="text-muted fst-italic">Sistem</span>
                            @endif
                        </td>
                        <td>
                            @if($log->description == 'created')
                                <span class="badge bg-success-subtle text-success">Dibuat</span>
                            @elseif($log->description == 'updated')
                                <span class="badge bg-warning-subtle text-warning">Diperbarui</span>
                            @elseif($log->description == 'deleted')
                                <span class="badge bg-danger-subtle text-danger">Dihapus</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">{{ ucfirst($log->description) }}</span>
                            @endif
                        </td>
                        <td>
                            @if($log->subject_type)
                                {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#logModal{{ $log->id }}">
                                Lihat
                            </button>

                            <!-- Modal -->
                            <div class="modal fade" id="logModal{{ $log->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Detail Perubahan</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <strong>Oleh:</strong> {{ $log->causer ? $log->causer->name . ' (' . ucfirst(str_replace('_', ' ', $log->causer->role)) . ')' : 'Sistem' }}<br>
                                                <strong>Waktu:</strong> {{ $log->created_at->format('d/m/Y H:i:s') }}<br>
                                                <strong>Aksi:</strong> 
                                                @if($log->description == 'created')
                                                    <span class="badge bg-success">Dibuat</span>
                                                @elseif($log->description == 'updated')
                                                    <span class="badge bg-warning text-dark">Diperbarui</span>
                                                @elseif($log->description == 'deleted')
                                                    <span class="badge bg-danger">Dihapus</span>
                                                @else
                                                    <span class="badge bg-secondary">{{ ucfirst($log->description) }}</span>
                                                @endif
                                            </div>
                                            <hr>
                                            <h6 class="fw-bold">Rincian Perubahan:</h6>
                                            <ul class="list-group list-group-flush mb-0" style="font-size: 13px;">
                                                @php
                                                    $details = \App\Http\Controllers\ActivityLogController::formatLogDetails($log);
                                                @endphp
                                                @forelse($details as $detail)
                                                    <li class="list-group-item px-0 py-2 border-bottom-0">{!! $detail !!}</li>
                                                @empty
                                                    <li class="list-group-item px-0 py-2 border-bottom-0 text-muted fst-italic">Tidak ada detail field yang dicatat.</li>
                                                @endforelse
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">Belum ada history akun.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="mt-4">
            {{ $logs->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
@endsection
