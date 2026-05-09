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
        <div class="card-header bg-primary text-white">
            <h3 class="mb-0">Detail Pekerjaan: {{ $task->customer_name }}</h3>
        </div>
        <div class="card-body">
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
                <a href="{{ route('sales.dashboard') }}" class="btn btn-secondary mt-4">Kembali ke Dashboard</a>
            </div>
            
        </div>
    </div>
</div>

</body>
</html>