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
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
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
            </div>

            <div class="card bg-light mb-4">
                <div class="card-body">
                    <h5 class="card-title">Tahap Pekerjaan</h5>
                    <div class="progress mb-3" role="progressbar" aria-label="Tahap pekerjaan" aria-valuenow="{{ $task->current_stage }}" aria-valuemin="1" aria-valuemax="4">
                        <div class="progress-bar" style="width: {{ $task->current_stage * 25 }}%">Tahap {{ $task->current_stage }} dari 4</div>
                    </div>
                    @if ($task->status === 'Selesai')
                        <p class="text-muted mb-0">Pekerjaan sudah selesai. Ubah status ke "Dalam Proses" untuk mengubah tahap.</p>
                    @else
                        <form method="POST" class="row g-2 align-items-center">
                            @csrf
                            <div class="col-md">
                                <label for="stage-details" class="visually-hidden">Catatan tahap (opsional)</label>
                                <input type="text" class="form-control" id="stage-details" name="details" placeholder="Catatan tahap (opsional)">
                            </div>
                            <div class="col-auto">
                                <button type="submit" class="btn btn-outline-secondary" formaction="{{ route('collection.tasks.revertStage', $task->id) }}" @disabled($task->current_stage <= 1)>&larr; Tahap Sebelumnya</button>
                                <button type="submit" class="btn btn-primary" formaction="{{ route('collection.tasks.updateStage', $task->id) }}" @disabled($task->current_stage >= 4)>Tahap Berikutnya &rarr;</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>

            <hr>

            <div class="row">
                <div class="col-md-6">
                    <div class="card bg-light mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Ubah Status Pekerjaan</h5>
                            <form action="{{ route('collection.tasks.updateStatus', $task->id) }}" method="POST">
                                @csrf
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status Baru</label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="Dalam Proses" {{ $task->status == 'Dalam Proses' ? 'selected' : '' }}>Dalam Proses</option>
                                        <option value="Selesai" {{ $task->status == 'Selesai' ? 'selected' : '' }} {{ $task->current_stage < 4 ? 'disabled' : '' }}>Selesai{{ $task->current_stage < 4 ? ' (butuh Tahap 4)' : '' }}</option>
                                    </select>
                                    <div class="mb-3">
    <label for="details" class="form-label">Catatan Tambahan (Opsional)</label>
    <textarea class="form-control" id="details" name="details" rows="2"></textarea>
</div>
                                </div>
                                <button type="submit" class="btn btn-primary">Ubah Status</button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h5 class="card-title">Ajukan Perpanjangan Waktu</h5>
                            <form action="{{ route('collection.tasks.requestExtension', $task->id) }}" method="POST">
                                @csrf
                                <div class="mb-3">
                                    <label for="new_deadline" class="form-label">Batas Waktu Baru</label>
                                    <input type="date" class="form-control" id="new_deadline" name="new_deadline" required>
                                </div>
                                <div class="mb-3">
                                    <label for="reason" class="form-label">Alasan</label>
                                    <textarea class="form-control" id="reason" name="reason" rows="3" required></textarea>
                                </div>
                                <button type="submit" class="btn btn-warning">Ajukan Perpanjangan</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-md-6">
                    <h5>Dokumen dari Sales</h5>
                    <ul class="list-group list-group-flush">
                        @if($task->files->where('uploaded_by_role', 'sales')->isEmpty())
                            <li class="list-group-item text-muted">Tidak ada dokumen yang diunggah oleh Sales.</li>
                        @else
                            @foreach($task->files->where('uploaded_by_role', 'sales') as $file)
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    {{ $file->file_name }}
                                    <a href="{{ route('collection.files.download', $file->id) }}" class="btn btn-sm btn-outline-primary">Unduh</a>
                                </li>
                            @endforeach
                        @endif
                    </ul>
                </div>
                <div class="col-md-6">
                    <h5>Dokumen dari Collection</h5>
@if($task->files->where('uploaded_by_role', 'sales')->isNotEmpty() && $task->status !== 'Selesai')
    @if($task->files->where('uploaded_by_role', 'collection')->isEmpty())
        <form id="upload-form" action="{{ route('collection.tasks.uploadFile', $task->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="mb-3">
                <label for="collection_files" class="form-label">Unggah Dokumen yang Sudah Ditandatangani</label>
                <input type="file" class="form-control" id="collection_files" name="collection_files[]" multiple required>
                <div class="form-text">Unggah dokumen yang sudah discan dan ditandatangani.</div>
            </div>
            <button type="submit" class="btn btn-success">Unggah Dokumen</button>
        </form>
    @else
        <div id="file-list-section">
            <ul class="list-group list-group-flush mb-3">
                @foreach($task->files->where('uploaded_by_role', 'collection') as $file)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        {{ $file->file_name }}
                        <a href="{{ route('collection.files.download', $file->id) }}" class="btn btn-sm btn-outline-primary">Unduh</a>
                    </li>
                @endforeach
            </ul>
            <button type="button" class="btn btn-warning" id="replace-file-button">Ganti Dokumen</button>
        </div>

        <form id="replace-form" style="display: none;" action="{{ route('collection.tasks.replaceFile', $task->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="mb-3">
                <label for="new_collection_files" class="form-label">Unggah Dokumen Pengganti</label>
                <input type="file" class="form-control" id="new_collection_files" name="new_collection_files[]" multiple required>
            </div>
            <button type="submit" class="btn btn-success">Unggah Dokumen</button>
        </form>
    @endif
@else
    <div class="alert alert-info">Menunggu dokumen dari Sales sebelum bisa mengunggah.</div>
@endif

<script>
    document.getElementById('replace-file-button').addEventListener('click', function() {
        document.getElementById('file-list-section').style.display = 'none';
        document.getElementById('replace-form').style.display = 'block';
    });
</script>
                </div>
            </div>
<hr>
<div class="row mt-4">
    <div class="col-12">
        <h5>Riwayat Catatan</h5>
        <div class="list-group">
            @foreach($task->logs as $log)
                <div class="list-group-item list-group-item-action flex-column align-items-start">
                    <div class="d-flex w-100 justify-content-between">
                        <h6 class="mb-1">{{ $log->action }}</h6>
                        <small class="text-muted">{{ $log->created_at->format('d-m-Y H:i') }}</small>
                    </div>
                    <p class="mb-1">{{ $log->details }}</p>
                    <small class="text-muted">Oleh: {{ $log->user->name ?? 'User Tidak Diketahui' }}</small>
                </div>
            @endforeach
        </div>
    </div>
</div>
            <a href="{{ route('collection.dashboard') }}" class="btn btn-secondary mt-4">Kembali ke Dashboard</a>
        </div>
    </div>
</div>

</body>
</html>