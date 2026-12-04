<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --primary-color: #00acc1;
            --secondary-color: #00838f;
            --bg-light: #f8f9fa;
        }
        body {
            background-color: var(--bg-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        }
        .table {
            vertical-align: middle;
        }
        .table thead th {
            background-color: #f1f5f9;
            border-bottom: 2px solid var(--primary-color);
            color: #334155;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }
        .table tbody tr:hover {
            background-color: #f8fafc;
        }
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 172, 193, 0.4);
        }
        .badge.bg-success {
            background-color: #10b981 !important;
        }
        .badge.bg-warning {
            background-color: #f59e0b !important;
            color: #1f2937 !important;
        }
        .page-title {
            color: #1e293b;
            font-weight: 700;
            margin-bottom: 1.5rem;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark mb-4">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="#">
            <i class="bi bi-briefcase-fill me-2"></i>Dashboard Sales
        </a>
        <div class="collapse navbar-collapse justify-content-end">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <span class="nav-link text-white me-3">
                        <i class="bi bi-person-circle me-1"></i>{{ Auth::user()->name }}
                    </span>
                </li>
                <li class="nav-item">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button class="btn btn-outline-light btn-sm" type="submit">
                            <i class="bi bi-box-arrow-right me-1"></i>Logout
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="page-title">
            <i class="bi bi-list-task me-2"></i>Daftar Pekerjaan
        </h2>
       <a href="{{ route('sales.tasks.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle me-2"></i>Buat Pekerjaan Baru
        </a>
     </div>

    @if (session('success'))
        <div class="alert alert-success d-flex align-items-center" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        </div>
    @endif

    <form method="GET" action="{{ route('sales.dashboard') }}" class="row g-2 align-items-end mb-3">
        <div class="col-md-5">
            <label for="search" class="form-label">Cari Nama Pelanggan</label>
            <input type="text" class="form-control" id="search" name="search" value="{{ request('search') }}" placeholder="Nama pelanggan...">
        </div>
        <div class="col-md-2">
            <label for="status" class="form-label">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">Semua</option>
                @foreach (['Belum Dimulai', 'Dalam Proses', 'Selesai'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label for="assigned_to" class="form-label">PIC</label>
            <select class="form-select" id="assigned_to" name="assigned_to">
                <option value="">Semua</option>
                @foreach ($collectionUsers as $user)
                    <option value="{{ $user->id }}" @selected(request('assigned_to') == $user->id)>{{ $user->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-fill">Filter</button>
            <a href="{{ route('sales.dashboard') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
    <div class="text-end mb-3">
        {{-- Membawa filter yang sedang aktif ke laporan --}}
        <a href="{{ route('sales.tasks.exportPdf', request()->only(['search', 'status', 'assigned_to'])) }}" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i>Export PDF
        </a>
    </div>

    <div class="card mb-5">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th class="px-4">No.</th>
                            <th>Nama Pelanggan</th>
                            <th>Jenis Layanan</th>
                            <th>PIC</th>
                            <th>Batas Waktu</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
    @if ($tasks->isEmpty())
        <tr>
            <td colspan="7" class="text-center py-4 text-muted">
                <i class="bi bi-inbox fs-1 d-block mb-2"></i>{{ request()->hasAny(['search', 'status', 'assigned_to']) ? 'Tidak ada pekerjaan yang cocok dengan filter.' : 'Belum ada pekerjaan.' }}
            </td>
        </tr>
    @else
        @foreach($tasks as $task)
            <tr>
                <td class="px-4">{{ $tasks->firstItem() + $loop->index }}</td>
                <td class="fw-semibold">{{ $task->customer_name }}</td>
                <td>{{ $task->service_type }}</td>
                <td><span class="badge bg-info text-dark">{{ $task->assignedTo->name }}</span></td>
                <td>{{ \Carbon\Carbon::parse($task->deadline)->format('d-m-Y') }}</td>
                <td>
                    @if ($task->status == 'Selesai')
                        <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>{{ $task->status }}</span>
                    @elseif ($task->status == 'Dalam Proses')
                        <span class="badge bg-warning"><i class="bi bi-clock me-1"></i>{{ $task->status }}</span>
                    @else
                        <span class="badge bg-secondary">{{ $task->status }}</span>
                    @endif
                </td>
                <td>
                    <a href="{{ route('sales.tasks.show', $task->id) }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-eye"></i> Lihat
                    </a>
                    <a href="{{ route('sales.tasks.edit', $task->id) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-pencil"></i> Ubah
                    </a>
    <form action="{{ route('sales.tasks.destroy', $task->id) }}" method="POST" style="display:inline;">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('{{ ($task->status == 'Dalam Proses') ? 'Pekerjaan ini sedang dikerjakan. Apakah Anda yakin ingin menghapusnya?' : 'Apakah Anda yakin ingin menghapus pekerjaan ini?' }}');">
        <i class="bi bi-trash"></i> Hapus
    </button>
</form>
</td>

            </tr>
        @endforeach
    @endif
</tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="d-flex justify-content-center mt-n4 mb-5">
        {{ $tasks->links() }}
    </div>
</div>

<div class="container mb-5">
    <h2 class="page-title">
        <i class="bi bi-clock-history me-2"></i>Permintaan Perpanjangan Waktu
    </h2>
    <p class="text-muted mb-4">Daftar permintaan yang menunggu persetujuan Anda.</p>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th class="px-4">No.</th>
                            <th>Nama Pelanggan</th>
                            <th>PIC</th>
                            <th>Batas Waktu Lama</th>
                            <th>Batas Waktu Baru</th>
                            <th>Alasan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($extensionRequests->isEmpty())
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>Tidak ada permintaan perpanjangan waktu.
                                </td>
                            </tr>
                        @else
                            @foreach($extensionRequests as $request)
                                <tr>
                                    <td class="px-4">{{ $loop->iteration }}</td>
                                    <td class="fw-semibold">{{ $request->task->customer_name }}</td>
                                    <td>{{ $request->task->assignedTo->name }}</td>
                                    <td><span class="text-danger">{{ \Carbon\Carbon::parse($request->task->deadline)->format('d-m-Y') }}</span></td>
                                    <td><span class="text-success">{{ \Carbon\Carbon::parse($request->new_deadline)->format('d-m-Y') }}</span></td>
                                    <td>{{ $request->reason }}</td>
                                    <td>
                                        <form action="{{ route('sales.extensions.approve', $request->id) }}" method="POST" style="display:inline;">
    @csrf
    <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Apakah Anda yakin ingin menyetujui permintaan ini?');">
        <i class="bi bi-check-lg me-1"></i>Setuju
    </button>
</form>

<form action="{{ route('sales.extensions.reject', $request->id) }}" method="POST" style="display:inline;">
    @csrf
    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Apakah Anda yakin ingin menolak permintaan ini?');">
        <i class="bi bi-x-lg me-1"></i>Tolak
    </button>
</form>
                                        </td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>