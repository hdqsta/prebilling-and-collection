<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\ExtensionRequest;
use App\Models\Task;
use App\Models\TaskFile;
use App\Models\TaskLog;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $tasks = $this->filteredTasks($request)->paginate(10)->withQueryString();

        $collectionUsers = User::where('role', 'collection')->orderBy('name')->get();

        $extensionRequests = ExtensionRequest::where('status', 'Pending')
            ->whereHas('task', fn ($query) => $query->where('created_by', Auth::id()))
            ->get();

        return view('sales.dashboard', compact('tasks', 'extensionRequests', 'collectionUsers'));
    }

    /**
     * Laporan PDF dengan filter yang sama seperti dashboard.
     */
    public function exportPdf(Request $request)
    {
        $tasks = $this->filteredTasks($request)->get();

        $pdf = Pdf::loadView('sales.report-pdf', [
            'tasks' => $tasks,
            'summary' => $tasks->countBy('status'),
            'overdue' => $tasks->where('status', '!=', 'Selesai')->filter(fn ($t) => Carbon::parse($t->deadline)->isBefore(today()))->count(),
            'filters' => array_filter([
                'Nama pelanggan' => $request->input('search'),
                'Status' => $request->input('status'),
                'PIC' => $request->filled('assigned_to') ? User::find($request->input('assigned_to'))?->name : null,
            ]),
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('laporan-pekerjaan-'.now()->format('Y-m-d').'.pdf');
    }

    public function create()
    {
        $collectionUsers = User::where('role', 'collection')->where('is_active', true)->get();

        return view('sales.create-task', [
            'collectionUsers' => $collectionUsers,
            'recommendedPic' => $this->nextPicRoundRobin($collectionUsers),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->taskRules() + [
            'sales_files' => 'nullable|array',
            'sales_files.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,docx,xlsx,pptx|max:10240',
        ]);

        $task = Task::create([
            ...collect($validated)->except('sales_files')->all(),
            'created_by' => Auth::id(),
        ]);

        foreach ($request->file('sales_files', []) as $file) {
            TaskFile::create([
                'task_id' => $task->id,
                'file_path' => $file->store('documents/sales', 'public'),
                'file_name' => $file->getClientOriginalName(),
                'uploaded_by_role' => 'sales',
            ]);
        }

        return redirect()->route('sales.dashboard')->with('success', 'Pekerjaan berhasil ditambahkan!');
    }

    public function show(Task $task)
    {
        Gate::authorize('manage', $task);

        return view('sales.task-detail', compact('task'));
    }

    public function edit(Task $task)
    {
        Gate::authorize('manage', $task);

        return view('sales.create-task', [
            'task' => $task,
            'collectionUsers' => User::where('role', 'collection')
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $task->assigned_to))
                ->get(),
            'recommendedPic' => null,
        ]);
    }

    public function update(Request $request, Task $task)
    {
        Gate::authorize('manage', $task);

        $task->fill($request->validate($this->taskRules($task)));
        $changed = array_keys($task->getDirty());
        $task->save();

        if ($changed) {
            TaskLog::create([
                'task_id' => $task->id,
                'user_id' => Auth::id(),
                'action' => 'Perbarui Data Pekerjaan',
                'details' => 'Kolom diubah: '.implode(', ', $changed),
            ]);
        }

        return redirect()->route('sales.tasks.show', $task->id)->with('success', 'Pekerjaan berhasil diperbarui!');
    }

    public function destroy(Task $task)
    {
        Gate::authorize('manage', $task);

        $filePaths = $task->files()->pluck('file_path')->all();

        DB::transaction(function () use ($task) {
            $task->extensionRequests()->delete();
            $task->files()->delete();
            $task->delete();
        });

        // File fisik dihapus setelah transaksi DB berhasil, supaya tidak ada data yang menunjuk file hilang
        Storage::disk('public')->delete($filePaths);

        return redirect()->route('sales.dashboard')->with('success', 'Pekerjaan berhasil dihapus!');
    }

    public function approveExtension(ExtensionRequest $extension)
    {
        Gate::authorize('decide', $extension);

        DB::transaction(function () use ($extension) {
            $extension->task->update(['deadline' => $extension->new_deadline]);

            $extension->status = 'Approved';
            $extension->approved_by = Auth::id();
            $extension->save();

            TaskLog::create([
                'task_id' => $extension->task_id,
                'user_id' => Auth::id(),
                'action' => 'Perpanjangan Disetujui',
                'details' => "Deadline baru: {$extension->new_deadline}",
            ]);
        });

        return redirect()->route('sales.dashboard')->with('success', 'Permintaan perpanjangan waktu berhasil disetujui!');
    }

    public function rejectExtension(ExtensionRequest $extension)
    {
        Gate::authorize('decide', $extension);

        $extension->status = 'Rejected';
        $extension->approved_by = Auth::id();
        $extension->save();

        TaskLog::create([
            'task_id' => $extension->task_id,
            'user_id' => Auth::id(),
            'action' => 'Perpanjangan Ditolak',
            'details' => "Permintaan deadline {$extension->new_deadline} ditolak.",
        ]);

        return redirect()->route('sales.dashboard')->with('success', 'Permintaan perpanjangan waktu berhasil ditolak!');
    }

    public function downloadFile(TaskFile $file)
    {
        Gate::authorize('manage', $file->task);

        return Storage::disk('public')->download($file->file_path, $file->file_name);
    }

    private function filteredTasks(Request $request)
    {
        return Task::with('assignedTo')
            ->where('created_by', Auth::id())
            ->when($request->filled('search'), fn ($q) => $q->where('customer_name', 'like', '%'.$request->input('search').'%'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('assigned_to'), fn ($q) => $q->where('assigned_to', $request->input('assigned_to')))
            ->orderBy('deadline');
    }

    private function taskRules(?Task $task = null): array
    {
        return [
            'customer_name' => 'required|string|max:255',
            'service_type' => 'required|string|max:255',
            'payment_term' => 'required|in:PERBULAN,OTC,TRIWULAN,PERSEMESTER,1X BAYAR DI AKHIR TAHUN',
            'province' => 'required|string',
            'level' => 'required|in:Easy,Normal,Hard',
            // PIC harus collection yang aktif; PIC lama tetap boleh dipertahankan saat edit
            'assigned_to' => ['required', Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', 'collection')
                ->where(fn ($q) => $q->where('is_active', true)->when($task, fn ($q) => $q->orWhere('id', $task->assigned_to))))],
            'deadline' => 'required|date',
            'notes' => 'nullable|string',
        ];
    }

    /**
     * PIC berikutnya setelah PIC task terakhir, supaya beban kerja merata.
     */
    private function nextPicRoundRobin($collectionUsers): ?User
    {
        $ids = $collectionUsers->pluck('id')->all();
        $lastPicId = Task::latest('id')->value('assigned_to');
        $index = array_search($lastPicId, $ids);

        return $index === false ? null : $collectionUsers[($index + 1) % count($ids)];
    }
}
