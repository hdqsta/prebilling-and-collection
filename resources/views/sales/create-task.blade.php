<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php($task = $task ?? null)
    <title>{{ $task ? 'Ubah Pekerjaan' : 'Buat Pekerjaan Baru' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0 text-center">{{ $task ? 'Ubah Pekerjaan' : 'Buat Pekerjaan Baru' }}</h3>
                </div>
                <div class="card-body">
                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif

                    <form action="{{ $task ? route('sales.tasks.update', $task->id) : route('sales.tasks.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @if ($task) @method('PUT') @endif
                        
                        <div class="mb-3">
                            <label for="customer_name" class="form-label">Nama Pelanggan</label>
                            <input type="text" class="form-control" id="customer_name" name="customer_name" value="{{ old('customer_name', $task?->customer_name) }}" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="service_type" class="form-label">Jenis Layanan</label>
                            <input type="text" class="form-control" id="service_type" name="service_type" value="{{ old('service_type', $task?->service_type) }}" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="payment_term" class="form-label">Jenis Termin</label>
                                <select class="form-select" id="payment_term" name="payment_term" required>
                                    <option value="PERBULAN" @selected(old('payment_term', $task?->payment_term) == 'PERBULAN')>PERBULAN</option>
                                    <option value="OTC" @selected(old('payment_term', $task?->payment_term) == 'OTC')>OTC</option>
                                    <option value="TRIWULAN" @selected(old('payment_term', $task?->payment_term) == 'TRIWULAN')>TRIWULAN</option>
                                    <option value="PERSEMESTER" @selected(old('payment_term', $task?->payment_term) == 'PERSEMESTER')>PERSEMESTER</option>
                                    <option value="1X BAYAR DI AKHIR TAHUN" @selected(old('payment_term', $task?->payment_term) == '1X BAYAR DI AKHIR TAHUN')>1X BAYAR DI AKHIR TAHUN</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="province" class="form-label">Provinsi</label>
                                <select class="form-select" id="province" name="province" required>
                                    <option value="SUMSEL" @selected(old('province', $task?->province) == 'SUMSEL')>SUMSEL</option>
                                    <option value="BABEL" @selected(old('province', $task?->province) == 'BABEL')>BABEL</option>
                                    <option value="JAMBI" @selected(old('province', $task?->province) == 'JAMBI')>JAMBI</option>
                                    <option value="LAMPUNG" @selected(old('province', $task?->province) == 'LAMPUNG')>LAMPUNG</option>
                                    <option value="BENGKULU" @selected(old('province', $task?->province) == 'BENGKULU')>BENGKULU</option>
                                    @if ($task && !in_array($task->province, ['SUMSEL', 'BABEL', 'JAMBI', 'LAMPUNG', 'BENGKULU']))
                                        <option value="{{ $task->province }}" selected>{{ $task->province }}</option>
                                    @endif
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="level" class="form-label">Level</label>
                                <select class="form-select" id="level" name="level" required>
                                    <option value="Easy" @selected(old('level', $task?->level) == 'Easy')>Easy</option>
                                    <option value="Normal" @selected(old('level', $task?->level) == 'Normal')>Normal</option>
                                    <option value="Hard" @selected(old('level', $task?->level) == 'Hard')>Hard</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
    <label for="assigned_to" class="form-label">PIC</label>
    <select class="form-select" id="assigned_to" name="assigned_to" required>
        @foreach($collectionUsers as $user)
            <option value="{{ $user->id }}" @selected(old('assigned_to', $task?->assigned_to ?? $recommendedPic?->id) == $user->id)>
                {{ $user->name }}
            </option>
        @endforeach
    </select>
</div>
                            <div class="col-md-4 mb-3">
                                <label for="deadline" class="form-label">Batas Waktu</label>
                                <input type="date" class="form-control" id="deadline" name="deadline" value="{{ old('deadline', $task?->deadline) }}" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="notes" class="form-label">Keterangan</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3">{{ old('notes', $task?->notes) }}</textarea>
                        </div>
                        
                        @unless ($task)
                        <div class="mb-3">
    <label for="sales_files" class="form-label">Unggah Dokumen (Bisa lebih dari 1 file)</label>
    <input type="file" class="form-control" id="sales_files" name="sales_files[]" multiple>
 @error('sales_files')
            <div class="text-danger">{{ $message }}</div>
        @enderror
        @error('sales_files.*')
            <div class="text-danger">{{ $message }}</div>
        @enderror
</div>
                        @endunless

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">{{ $task ? 'Simpan Perubahan' : 'Simpan Pekerjaan' }}</button>
                            <a href="{{ $task ? route('sales.tasks.show', $task->id) : route('sales.dashboard') }}" class="btn btn-secondary">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>