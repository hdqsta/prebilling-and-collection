<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pekerjaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container mt-5">
    <div class="card shadow">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h3 class="mb-0">Detail Pekerjaan: {{ $task->customer_name }}</h3>
            <a href="{{ route('sales.tasks.edit', $task->id) }}" class="btn btn-light btn-sm">Ubah</a>
        </div>
        <div class="card-body">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            <div class="row mb-4">
                <div class="col-md-6">
                    <h5>Informasi Dasar</h5>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><strong>Dibuat oleh:</strong> {{ $task->createdBy->name }}</li>
                        <li class="list-group-item"><strong>PIC:</strong> {{ $task->assignedTo->name }}</li>
                        <li class="list-group-item"><strong>Status:</strong>
                            @if ($task->status == 'Selesai')
                                <span class="badge bg-success">{{ $task->status }}</span>
                            @elseif ($task->status == 'Dalam Proses')
                                <span class="badge bg-warning text-dark">{{ $task->status }}</span>
                            @else
                                <span class="badge bg-secondary">{{ $task->status }}</span>
                            @endif
                        </li>
                        <li class="list-group-item"><strong>Batas Waktu:</strong> {{ \Carbon\Carbon::parse($task->deadline)->format('d-m-Y') }}</li>
                        <li class="list-group-item"><strong>Keterangan:</strong> {{ $task->notes }}</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h5>Detail Pekerjaan</h5>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><strong>Jenis Layanan:</strong> {{ $task->service_type }}</li>
                        <li class="list-group-item"><strong>Jenis Termin:</strong> {{ $task->payment_term }}</li>
                        <li class="list-group-item"><strong>Provinsi:</strong> {{ $task->province }}</li>
                        <li class="list-group-item"><strong>Level:</strong> {{ $task->level }}</li>
                        <li class="list-group-item"><strong>Tahap Saat Ini:</strong> Tahap {{ $task->current_stage }}</li>
                    </ul>
                </div>
                <hr>
<div class="row">
    <div class="col-md-6">
        <h5>Dokumen dari Sales</h5>
        <ul class="list-group list-group-flush">
            @if($task->files->where('uploaded_by_role', 'sales')->isEmpty())
                <li class="list-group-item text-muted">Tidak ada dokumen yang Anda unggah.</li>
            @else
                @foreach($task->files->where('uploaded_by_role', 'sales') as $file)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        {{ $file->file_name }}
                        <a href="{{ route('sales.files.download', $file->id) }}" class="btn btn-sm btn-outline-primary">Unduh</a>
                    </li>
                @endforeach
            @endif
        </ul>
    </div>
    <div class="col-md-6">
        <h5>Dokumen dari Collection</h5>
        <ul class="list-group list-group-flush">
            @if($task->files->where('uploaded_by_role', 'collection')->isEmpty())
                <li class="list-group-item text-muted">Belum ada dokumen yang diunggah oleh Collection.</li>
            @else
                @foreach($task->files->where('uploaded_by_role', 'collection') as $file)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        {{ $file->file_name }}
                        <a href="{{ route('sales.files.download', $file->id) }}" class="btn btn-sm btn-outline-primary">Unduh</a>
                    </li>
                @endforeach
            @endif
        </ul>
    </div>
</div>
<hr class="mt-4">
<div class="row">
    <div class="col-12">
        <h5>Riwayat Perpanjangan Waktu</h5>
        @if ($task->extensionRequests->isEmpty())
            <p class="text-muted">Belum ada permintaan perpanjangan.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr><th>Diajukan</th><th>Oleh</th><th>Deadline Baru</th><th>Alasan</th><th>Status</th><th>Diputuskan Oleh</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($task->extensionRequests->sortByDesc('created_at') as $extension)
                            <tr>
                                <td>{{ $extension->created_at->format('d-m-Y H:i') }}</td>
                                <td>{{ $extension->requestedBy->name ?? '-' }}</td>
                                <td>{{ \Carbon\Carbon::parse($extension->new_deadline)->format('d-m-Y') }}</td>
                                <td>{{ $extension->reason }}</td>
                                <td>
                                    <span class="badge {{ ['Approved' => 'bg-success', 'Rejected' => 'bg-danger'][$extension->status] ?? 'bg-warning text-dark' }}">{{ $extension->status }}</span>
                                </td>
                                <td>{{ $extension->approvedBy->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
<div class="row mt-3">
    <div class="col-12">
        <h5>Riwayat Aktivitas</h5>
        <div class="list-group">
            @forelse ($task->logs as $log)
                <div class="list-group-item">
                    <div class="d-flex w-100 justify-content-between">
                        <h6 class="mb-1">{{ $log->action }}</h6>
                        <small class="text-muted">{{ $log->created_at->format('d-m-Y H:i') }}</small>
                    </div>
                    <p class="mb-1">{{ $log->details }}</p>
                    <small class="text-muted">Oleh: {{ $log->user->name ?? 'User Tidak Diketahui' }}</small>
                </div>
            @empty
                <p class="text-muted">Belum ada aktivitas.</p>
            @endforelse
        </div>
    </div>
</div>
                <a href="{{ route('sales.dashboard') }}" class="btn btn-secondary mt-4">Kembali ke Dashboard</a>
            </div>
            
        </div>
    </div>
</div>

</body>
</html>