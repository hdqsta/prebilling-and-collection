<?php

namespace App\Http\Controllers\Collection;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Task;
use App\Models\User;
use App\Models\TaskFile;
use App\Models\TaskLog;
use App\Models\ExtensionRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class TaskController extends Controller
{
    // Menampilkan daftar pekerjaan yang ditugaskan kepada user
    public function index(Request $request)
    {
        $user = Auth::user();
        $today = Carbon::today();

        $query = Task::where('assigned_to', $user->id);

        // --- Logika Pencarian dan Filter ---
        if ($request->filled('search')) {
            $query->where('customer_name', 'like', '%' . $request->input('search') . '%');
        }
        if ($request->filled('deadline_start') && $request->filled('deadline_end')) {
            $startDate = Carbon::parse($request->input('deadline_start'))->startOfDay();
            $endDate = Carbon::parse($request->input('deadline_end'))->endOfDay();
            $query->whereBetween('deadline', [$startDate, $endDate]);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('service_type')) {
            $query->where('service_type', $request->input('service_type'));
        }
        if ($request->filled('payment_term')) {
            $query->where('payment_term', $request->input('payment_term'));
        }
        if ($request->filled('province')) {
            $query->where('province', $request->input('province'));
        }
        if ($request->filled('level')) {
            $query->where('level', $request->input('level'));
        }
        if ($request->filled('current_stage')) {
            $query->where('current_stage', $request->input('current_stage'));
        }

        $tasks = $query->orderBy('is_manual_priority', 'desc')
                       ->orderBy('deadline', 'asc')
                       ->paginate(10);

        // Opsi filter hanya dari task milik user ini, supaya data user lain tidak bocor
        $myTasks = fn () => Task::where('assigned_to', $user->id)->distinct();
        $statuses = $myTasks()->pluck('status');
        $serviceTypes = $myTasks()->pluck('service_type');
        $paymentTermTypes = $myTasks()->pluck('payment_term');
        $provinces = $myTasks()->pluck('province');
        $levels = $myTasks()->pluck('level');
        $currentStages = $myTasks()->orderBy('current_stage')->pluck('current_stage');

        // Prioritas tinggi: belum selesai dan jatuh tempo dalam 7 hari atau sudah lewat
        $highPriorityTasks = Task::where('assigned_to', $user->id)
                                 ->where('status', '!=', 'Selesai')
                                 ->where('deadline', '<=', $today->copy()->addDays(7)->toDateString())
                                 ->orderBy('deadline')
                                 ->get();

        return view('collection.dashboard', compact('tasks', 'statuses', 'serviceTypes', 'paymentTermTypes', 'provinces', 'levels', 'currentStages', 'highPriorityTasks'));
    }

    public function show(Task $task)
    {
        if (Auth::id() !== $task->assigned_to) {
            abort(403, 'Anda tidak diizinkan mengakses pekerjaan ini.');
        }
        return view('collection.task-detail', compact('task'));
    }

    public function updateStatus(Request $request, Task $task)
    {
        $request->validate([
            'status' => 'required|in:Dalam Proses,Selesai',
            'details' => 'nullable|string'
        ]);

        if (Auth::id() !== $task->assigned_to) {
            abort(403, 'Anda tidak diizinkan mengubah status pekerjaan ini.');
        }

        if ($request->input('status') === 'Selesai' && $task->current_stage < 4) {
            return redirect()->route('collection.tasks.show', $task->id)->with('error', 'Pekerjaan hanya bisa diselesaikan setelah mencapai Tahap 4.');
        }

        $task->status = $request->input('status');
        $task->save();

        TaskLog::create([
            'task_id' => $task->id,
            'user_id' => Auth::id(),
            'action' => 'Perbarui Status',
            'details' => $request->input('details') ?: 'Tidak ada catatan.',
        ]);

        return redirect()->route('collection.tasks.show', $task->id)->with('success', 'Status pekerjaan berhasil diperbarui!');
    }

    public function requestExtension(Request $request, Task $task)
    {
        if (Auth::id() !== $task->assigned_to) {
            abort(403, 'Anda tidak diizinkan mengajukan perpanjangan untuk pekerjaan ini.');
        }

        $validated = $request->validate([
            'new_deadline' => 'required|date|after:' . $task->deadline,
            'reason' => 'required|string|max:1000',
        ]);

        if ($task->extensionRequests()->where('status', 'Pending')->exists()) {
            return redirect()->route('collection.tasks.show', $task->id)->with('error', 'Masih ada permintaan perpanjangan yang menunggu persetujuan.');
        }

        $task->extensionRequests()->create([
            'requested_by' => Auth::id(),
            'new_deadline' => $validated['new_deadline'],
            'reason' => $validated['reason'],
        ]);

        TaskLog::create([
            'task_id' => $task->id,
            'user_id' => Auth::id(),
            'action' => 'Ajukan Perpanjangan',
            'details' => "Deadline baru: {$validated['new_deadline']}. Alasan: {$validated['reason']}",
        ]);

        return redirect()->route('collection.tasks.show', $task->id)->with('success', 'Permintaan perpanjangan berhasil diajukan!');
    }

    public function updateStage(Request $request, Task $task)
    {
        $request->validate([
            'details' => 'nullable|string'
        ]);

        if (Auth::id() !== $task->assigned_to) {
            abort(403, 'Anda tidak diizinkan mengubah tahap pekerjaan ini.');
        }

        if ($task->current_stage < 4) {
            $task->current_stage += 1;
            $task->save();
            
            TaskLog::create([
                'task_id' => $task->id,
                'user_id' => Auth::id(),
                'action' => 'Lanjut ke Tahap Berikutnya',
                'details' => $request->input('details') ?: 'Tidak ada catatan.',
            ]);

            return redirect()->route('collection.tasks.show', $task->id)->with('success', 'Pekerjaan berhasil dilanjutkan ke tahap berikutnya!');
        }

        return redirect()->route('collection.tasks.show', $task->id)->with('error', 'Pekerjaan sudah berada di tahap terakhir.');
    }
    
    public function revertStage(Request $request, Task $task)
    {
        $request->validate([
            'details' => 'nullable|string'
        ]);
        
        if (Auth::id() !== $task->assigned_to) {
            abort(403, 'Anda tidak diizinkan mengubah tahap pekerjaan ini.');
        }

        if ($task->status === 'Selesai') {
            return redirect()->route('collection.tasks.show', $task->id)->with('error', 'Ubah status ke "Dalam Proses" dulu sebelum kembali ke tahap sebelumnya.');
        }

        if ($task->current_stage > 1) {
            $task->current_stage -= 1;
            $task->save();
            
            TaskLog::create([
                'task_id' => $task->id,
                'user_id' => Auth::id(),
                'action' => 'Kembali ke Tahap Sebelumnya',
                'details' => $request->input('details') ?: 'Tidak ada catatan.',
            ]);

            return redirect()->route('collection.tasks.show', $task->id)->with('success', 'Pekerjaan berhasil dikembalikan ke tahap sebelumnya!');
        }

        return redirect()->route('collection.tasks.show', $task->id)->with('error', 'Pekerjaan sudah berada di tahap pertama.');
    }

    public function downloadFile(TaskFile $file)
    {
        if (Auth::id() !== $file->task->assigned_to) {
            abort(403, 'Anda tidak diizinkan mengunduh file ini.');
        }

        return Storage::disk('public')->download($file->file_path, $file->file_name);
    }
    
    public function uploadFile(Request $request, Task $task)
    {
        if (Auth::id() !== $task->assigned_to) {
            abort(403, 'Anda tidak diizinkan mengunggah dokumen ke pekerjaan ini.');
        }

        $validatedData = $request->validate([
            'collection_files' => 'required|array',
            'collection_files.*' => 'required|file|mimes:pdf,jpg,jpeg,png,docx,xlsx,pptx|max:10240',
        ]);

        foreach ($request->file('collection_files') as $file) {
            $filePath = $file->store('documents/collection', 'public');
            $fileName = $file->getClientOriginalName();

            $taskFile = new TaskFile();
            $taskFile->task_id = $task->id;
            $taskFile->file_path = $filePath;
            $taskFile->file_name = $fileName;
            $taskFile->uploaded_by_role = 'collection';
            $taskFile->save();
        }

        return redirect()->route('collection.tasks.show', $task->id)->with('success', 'Dokumen berhasil diunggah!');
    }

    public function replaceFile(Request $request, Task $task)
    {
        if (Auth::id() !== $task->assigned_to) {
            abort(403, 'Anda tidak diizinkan mengganti dokumen pekerjaan ini.');
        }

        $validatedData = $request->validate([
            'new_collection_files' => 'required|array',
            'new_collection_files.*' => 'required|file|mimes:pdf,jpg,jpeg,png,docx,xlsx,pptx|max:10240',
        ]);

        $task->files->where('uploaded_by_role', 'collection')->each(function ($file) {
            Storage::disk('public')->delete($file->file_path);
            $file->delete();
        });

        foreach ($request->file('new_collection_files') as $file) {
            $filePath = $file->store('documents/collection', 'public');
            $fileName = $file->getClientOriginalName();

            $taskFile = new TaskFile();
            $taskFile->task_id = $task->id;
            $taskFile->file_path = $filePath;
            $taskFile->file_name = $fileName;
            $taskFile->uploaded_by_role = 'collection';
            $taskFile->save();
        }

        return redirect()->route('collection.tasks.show', $task->id)->with('success', 'Dokumen berhasil diganti!');
    }

    public function togglePriority(Task $task)
    {
        if (Auth::id() !== $task->assigned_to) {
            abort(403, 'Anda tidak diizinkan mengubah prioritas pekerjaan ini.');
        }

        $task->is_manual_priority = !$task->is_manual_priority;
        $task->save();

        return back()->with('success', 'Prioritas pekerjaan berhasil diubah!');
    }
}