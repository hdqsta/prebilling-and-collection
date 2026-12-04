<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pekerjaan</title>
    <style>
        /* dompdf hanya mendukung CSS sederhana: tanpa flex/grid */
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
        h1 { font-size: 16px; margin: 0 0 2px; color: #00838f; }
        .meta { color: #666; margin-bottom: 10px; }
        .summary td { padding: 4px 10px 4px 0; }
        .summary strong { font-size: 13px; }
        table.tasks { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.tasks th { background: #00838f; color: #fff; text-align: left; padding: 5px; }
        table.tasks td { padding: 5px; border-bottom: 1px solid #ddd; }
        table.tasks tr:nth-child(even) td { background: #f5f5f5; }
        .overdue { color: #c62828; font-weight: bold; }
        .footer { margin-top: 12px; color: #888; font-size: 9px; }
    </style>
</head>
<body>
    <h1>Laporan Pekerjaan Prebilling &amp; Collection</h1>
    <div class="meta">
        Sales: {{ Auth::user()->name }} &middot; Dibuat: {{ $generatedAt->format('d-m-Y H:i') }} WIB
        @if ($filters)
            <br>Filter:
            @foreach ($filters as $label => $value)
                {{ $label }} = "{{ $value }}"@if (! $loop->last), @endif
            @endforeach
        @endif
    </div>

    <table class="summary">
        <tr>
            <td>Total<br><strong>{{ $tasks->count() }}</strong></td>
            <td>Belum Dimulai<br><strong>{{ $summary['Belum Dimulai'] ?? 0 }}</strong></td>
            <td>Dalam Proses<br><strong>{{ $summary['Dalam Proses'] ?? 0 }}</strong></td>
            <td>Selesai<br><strong>{{ $summary['Selesai'] ?? 0 }}</strong></td>
            <td>Lewat Jatuh Tempo<br><strong class="overdue">{{ $overdue }}</strong></td>
        </tr>
    </table>

    <table class="tasks">
        <thead>
            <tr>
                <th>No.</th>
                <th>Nama Pelanggan</th>
                <th>Layanan</th>
                <th>Termin</th>
                <th>Provinsi</th>
                <th>PIC</th>
                <th>Batas Waktu</th>
                <th>Tahap</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tasks as $task)
                @php $deadline = \Carbon\Carbon::parse($task->deadline); @endphp
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $task->customer_name }}</td>
                    <td>{{ $task->service_type }}</td>
                    <td>{{ $task->payment_term }}</td>
                    <td>{{ $task->province }}</td>
                    <td>{{ $task->assignedTo->name }}</td>
                    <td class="{{ $task->status !== 'Selesai' && $deadline->isBefore(today()) ? 'overdue' : '' }}">{{ $deadline->format('d-m-Y') }}</td>
                    <td>{{ $task->current_stage }}/4</td>
                    <td>{{ $task->status }}</td>
                </tr>
            @empty
                <tr><td colspan="9">Tidak ada pekerjaan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Batas waktu berwarna merah = sudah lewat dan belum selesai.</div>
</body>
</html>
