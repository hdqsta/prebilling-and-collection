<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Collection</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .priority-star {
            color: red;
        }
          .toggle-icon {
            width: 20px;
            height: 20px;
            opacity: 0.6;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="#">Dashboard Collection</a>
        <div class="collapse navbar-collapse justify-content-end">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button class="btn btn-danger" type="submit">Logout</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container mt-4 ">
    <div class="container mt-4 d-flex align-items-center gap-2">
    <button class="btn btn-primary mb-3" type="button" data-bs-toggle="collapse" data-bs-target="#filterCollapse" aria-expanded="false" aria-controls="filterCollapse">
        <img id="dropdown-filter" src="{{ asset('images/arrow-down-sign-to-navigate.png') }}" class="toggle-icon">
      
    </button>
 <h1 class=" h3 mb-2">Filter</h1>
</div>
    
    <div class="collapse" id="filterCollapse">
        <div class="card shadow mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('collection.dashboard') }}">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="search" class="form-label">Cari Nama Pelanggan</label>
                            <input type="text" class="form-control" id="search" name="search" placeholder="Nama pelanggan..." value="{{ request('search') }}">
                        </div>
                        <div class="col-md-4">
                            <label for="deadline_start" class="form-label">Batas Waktu Mulai</label>
                            <input type="date" class="form-control" id="deadline_start" name="deadline_start" value="{{ request('deadline_start') }}">
                        </div>
                        <div class="col-md-4">
                            <label for="deadline_end" class="form-label">Batas Waktu Akhir</label>
                            <input type="date" class="form-control" id="deadline_end" name="deadline_end" value="{{ request('deadline_end') }}">
                        </div>
                        <div class="col-md-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">Semua</option>
                                @foreach ($statuses as $status)
                                    <option value="{{ $status }}" {{ request('status') == $status ? 'selected' : '' }}>{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="service_type" class="form-label">Jenis Layanan</label>
                            <select class="form-select" id="service_type" name="service_type">
                                <option value="">Semua</option>
                                @foreach ($serviceTypes as $serviceType)
                                    <option value="{{ $serviceType }}" {{ request('service_type') == $serviceType ? 'selected' : '' }}>{{ $serviceType }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="payment_term" class="form-label">Jenis Termin</label>
                            <select class="form-select" id="payment_term" name="payment_term">
                                <option value="">Semua</option>
                                @foreach ($paymentTermTypes as $paymentTermType)
                                    <option value="{{ $paymentTermType }}" {{ request('payment_term') == $paymentTermType ? 'selected' : '' }}>{{ $paymentTermType }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="province" class="form-label">Provinsi</label>
                            <select class="form-select" id="province" name="province">
                                <option value="">Semua</option>
                                @foreach ($provinces as $province)
                                    <option value="{{ $province }}" {{ request('province') == $province ? 'selected' : '' }}>{{ $province }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="level" class="form-label">Level</label>
                            <select class="form-select" id="level" name="level">
                                <option value="">Semua</option>
                                @foreach ($levels as $level)
                                    <option value="{{ $level }}" {{ request('level') == $level ? 'selected' : '' }}>{{ $level }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="current_stage" class="form-label">Tahap Saat Ini</label>
                            <select class="form-select" id="current_stage" name="current_stage">
                                <option value="">Semua</option>
                                @foreach ($currentStages as $currentStage)
                                    <option value="{{ $currentStage }}" {{ request('current_stage') == $currentStage ? 'selected' : '' }}>{{ $currentStage }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 mt-4">
                            <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                            <a href="{{ route('collection.dashboard') }}" class="btn btn-secondary">Reset Filter</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @if ($highPriorityTasks->isNotEmpty())
        <div class="alert alert-warning mb-4" role="alert">
            <h4 class="alert-heading">Peringatan Batas Waktu!</h4>
            <p>Pekerjaan berikut sudah lewat atau jatuh tempo dalam 7 hari ke depan:</p>
            <ul class="mb-0">
                @foreach ($highPriorityTasks as $task)
                @php $deadline = \Carbon\Carbon::parse($task->deadline); @endphp
                <li>
                    <a href="{{ route('collection.tasks.show', $task->id) }}"><strong>{{ $task->customer_name }}</strong></a>
                    {{ $deadline->isPast() && !$deadline->isToday() ? 'sudah lewat jatuh tempo sejak' : 'jatuh tempo pada' }}
                    <strong>{{ $deadline->format('d-m-Y') }}</strong>
                </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Daftar Pekerjaan Saya</h6>
            <span class="badge bg-primary text-white">Total Pekerjaan: {{ $tasks->total() }}</span>
        </div>
        <div class="card-body">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Prioritas</th>
                            <th>Nama Pelanggan</th>
                            <th>Batas Waktu</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($tasks->isEmpty())
                            <tr>
                                <td colspan="6" class="text-center">Belum ada pekerjaan yang ditugaskan.</td>
                            </tr>
                        @else
                            @foreach($tasks as $task)
                                <tr class="{{ $task->is_manual_priority ? 'bg-warning' : '' }}">
                                    <td>{{ $loop->iteration + ($tasks->currentPage() - 1) * $tasks->perPage() }}</td>
                                    <td>
                                        @if($task->is_manual_priority)
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="red" class="bi bi-star-fill" viewBox="0 0 16 16">
                                                <path d="M3.612 15.429c-.386.198-.824-.149-.746-.534L4.017 9.8 1.488 6.467c-.309-.395-.12-.953.375-.985l4.63-.332L8 1.95a.5.5 0 0 1 .955 0l2.503 3.197 4.63.332c.495.032.684.59.375.985L12.983 9.8l1.143 5.095c.078.385-.36.732-.746.534L8 13.117l-4.388 2.312z"/>
                                            </svg>
                                        @endif
                                    </td>
                                    <td>{{ $task->customer_name }}</td>
                                    <td>{{ \Carbon\Carbon::parse($task->deadline)->format('d-m-Y') }}</td>
                                    <td>
                                        @if ($task->status == 'Selesai')
                                            <span class="badge bg-success">{{ $task->status }}</span>
                                        @elseif ($task->status == 'Dalam Proses')
                                            <span class="badge bg-warning text-dark">{{ $task->status }}</span>
                                        @else
                                            <span class="badge bg-secondary">{{ $task->status }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('collection.tasks.show', $task->id) }}" class="btn btn-sm btn-info">Lihat Detail</a>
                                        <form action="{{ route('collection.tasks.togglePriority', $task->id) }}" method="POST" style="display:inline;">
                                            @csrf
                                            <button type="submit" class="btn btn-sm {{ $task->is_manual_priority ? 'btn-secondary' : 'btn-warning' }}">
                                                {{ $task->is_manual_priority ? 'Hapus Prioritas' : 'Set Prioritas' }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-center">
                {{ $tasks->appends(request()->query())->links() }}
            </div>
        </div>
    </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3">
</div>

@vite('resources/js/app.js')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (!window.Echo) return;

        Echo.private('user.{{ Auth::id() }}')
            .listen('DeadlineApproaching', (e) => {
                const toastEl = document.createElement('div');
                toastEl.className = 'toast';
                toastEl.setAttribute('role', 'alert');
                toastEl.setAttribute('aria-live', 'assertive');
                toastEl.setAttribute('aria-atomic', 'true');
                toastEl.innerHTML = `
                    <div class="toast-header bg-warning text-dark">
                        <strong class="me-auto">Peringatan Batas Waktu!</strong>
                        <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Tutup"></button>
                    </div>
                    <div class="toast-body"><a class="fw-bold"></a> <span></span></div>
                `;
                // textContent, bukan innerHTML, supaya nama pelanggan tidak bisa menyisipkan HTML
                const link = toastEl.querySelector('a');
                link.href = e.url;
                link.textContent = e.customer_name;
                toastEl.querySelector('span').textContent =
                    e.days_left === 1 ? 'jatuh tempo besok!' : `jatuh tempo dalam ${e.days_left} hari.`;

                document.querySelector('.toast-container').appendChild(toastEl);
                new bootstrap.Toast(toastEl, { autohide: false }).show();
            });
    });
</script>

</body>
</html>