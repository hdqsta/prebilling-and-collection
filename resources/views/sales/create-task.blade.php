<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Pekerjaan Baru</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0 text-center">Buat Pekerjaan Baru</h3>
                </div>
                <div class="card-body">
                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif

                    <form action="{{ route('sales.tasks.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        
                        <div class="mb-3">
                            <label for="customer_name" class="form-label">Nama Pelanggan</label>
                            <input type="text" class="form-control" id="customer_name" name="customer_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="service_type" class="form-label">Jenis Layanan</label>
                            <input type="text" class="form-control" id="service_type" name="service_type" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="payment_term" class="form-label">Jenis Termin</label>
                                <select class="form-select" id="payment_term" name="payment_term" required>
                                    <option value="PERBULAN">PERBULAN</option>
                                    <option value="OTC">OTC</option>
                                    <option value="TRIWULAN">TRIWULAN</option>
                                    <option value="PERSEMESTER">PERSEMESTER</option>
                                    <option value="1X BAYAR DI AKHIR TAHUN">1X BAYAR DI AKHIR TAHUN</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="province" class="form-label">Provinsi</label>
                                <select class="form-select" id="province" name="province" required>
                                    <option value="SUMSEL">SUMSEL</option>
                                    <option value="BABEL">BABEL</option>
                                    <option value="JAMBI">JAMBI</option>
                                    <option value="LAMPUNG">LAMPUNG</option>
                                    <option value="BENGKULU">BENGKULU</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="level" class="form-label">Level</label>
                                <select class="form-select" id="level" name="level" required>
                                    <option value="Easy">Easy</option>
                                    <option value="Normal">Normal</option>
                                    <option value="Hard">Hard</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
    <label for="assigned_to" class="form-label">PIC</label>
    <select class="form-select" id="assigned_to" name="assigned_to" required>
        @foreach($collectionUsers as $user)
            <option value="{{ $user->id }}" {{ ($recommendedPic && $recommendedPic->id == $user->id) ? 'selected' : '' }}>
                {{ $user->name }}
            </option>
        @endforeach
    </select>
</div>
                            <div class="col-md-4 mb-3">
                                <label for="deadline" class="form-label">Batas Waktu</label>
                                <input type="date" class="form-control" id="deadline" name="deadline" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="notes" class="form-label">Keterangan</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                        </div>
                        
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

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">Simpan Pekerjaan</button>
                            <a href="{{ route('sales.dashboard') }}" class="btn btn-secondary">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>