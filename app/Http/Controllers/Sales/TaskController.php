<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use App\Models\ExtensionRequest; // Pastikan ini sudah ada
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB; // Tambahkan ini di bagian atas
use Illuminate\Support\Facades\Storage;
use App\Models\TaskFile;
use App\Models\TaskLog;
use Illuminate\Validation\Rule;


class TaskController extends Controller
{
    // Menampilkan daftar pekerjaan untuk Sales
    public function index()
    {
        $tasks = Task::where('created_by', Auth::id())->get();
         // Ambil permintaan perpanjangan yang tertunda
        $extensionRequests = ExtensionRequest::where('status', 'Pending')
            ->whereHas('task', function ($query) {
                $query->where('created_by', Auth::id());
            })
            ->get();
            
        return view('sales.dashboard', compact('tasks', 'extensionRequests'));
    }

    // Menampilkan formulir untuk membuat task baru
       public function create()
    {
        $collectionUsers = User::where('role', 'collection')->get();
        $lastAssignedPicId = null;
        $recommendedPic = null;

        // Ambil PIC yang ditugaskan terakhir
        $lastTask = Task::latest()->first();
        if ($lastTask) {
            $lastAssignedPicId = $lastTask->assigned_to;
        }

        // Tentukan PIC selanjutnya
        if ($lastAssignedPicId) {
            $collectionUserIds = $collectionUsers->pluck('id')->toArray();
            $lastAssignedPicIndex = array_search($lastAssignedPicId, $collectionUserIds);
            
            if ($lastAssignedPicIndex !== false) {
                $nextIndex = ($lastAssignedPicIndex + 1) % count($collectionUserIds);
                $recommendedPicId = $collectionUserIds[$nextIndex];
                $recommendedPic = User::find($recommendedPicId);
            }
        }
        
        return view('sales.create-task', compact('collectionUsers', 'recommendedPic'));
    }
    // Memproses data dari formulir dan menyimpan task ke database
    private function taskRules(): array
    {
        return [
            'customer_name' => 'required|string|max:255',
            'service_type' => 'required|string|max:255',
            'payment_term' => 'required|in:PERBULAN,OTC,TRIWULAN,PERSEMESTER,1X BAYAR DI AKHIR TAHUN',
            'province' => 'required|string',
            'level' => 'required|in:Easy,Normal,Hard',
            // PIC harus user collection, bukan sembarang user
            'assigned_to' => ['required', Rule::exists('users', 'id')->where('role', 'collection')],
            'deadline' => 'required|date',
            'notes' => 'nullable|string',
        ];
    }

   public function store(Request $request)
{
    $validatedData = $request->validate($this->taskRules() + [
        'sales_files' => 'nullable|array',
        'sales_files.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,docx,xlsx,pptx|max:10240',
    ]);

    $task = new Task();
    $task->customer_name = $validatedData['customer_name'];
    $task->service_type = $validatedData['service_type'];
    $task->payment_term = $validatedData['payment_term'];
    $task->province = $validatedData['province'];
    $task->level = $validatedData['level'];
    $task->assigned_to = $validatedData['assigned_to'];
    $task->created_by = Auth::id();
    $task->deadline = $validatedData['deadline'];
    $task->notes = $validatedData['notes'];
    $task->save();

    // Simpan setiap file jika ada
    if ($request->hasFile('sales_files')) {
        foreach ($request->file('sales_files') as $file) {
            $filePath = $file->store('documents/sales', 'public');
            $fileName = $file->getClientOriginalName();

            $taskFile = new TaskFile();
            $taskFile->task_id = $task->id;
            $taskFile->file_path = $filePath;
            $taskFile->file_name = $fileName;
            $taskFile->uploaded_by_role = 'sales';
            $taskFile->save();
        }
    }

    return redirect()->route('sales.dashboard')->with('success', 'Pekerjaan berhasil ditambahkan!');
}
public function edit(Task $task)
{
    if (Auth::id() !== $task->created_by) {
        abort(403, 'Anda tidak diizinkan mengubah pekerjaan ini.');
    }

    $collectionUsers = User::where('role', 'collection')->get();
    $recommendedPic = null;

    return view('sales.create-task', compact('task', 'collectionUsers', 'recommendedPic'));
}

public function update(Request $request, Task $task)
{
    if (Auth::id() !== $task->created_by) {
        abort(403, 'Anda tidak diizinkan mengubah pekerjaan ini.');
    }

    $task->fill($request->validate($this->taskRules()));
    $changed = array_keys($task->getDirty());
    $task->save();

    if ($changed) {
        TaskLog::create([
            'task_id' => $task->id,
            'user_id' => Auth::id(),
            'action' => 'Perbarui Data Pekerjaan',
            'details' => 'Kolom diubah: ' . implode(', ', $changed),
        ]);
    }

    return redirect()->route('sales.tasks.show', $task->id)->with('success', 'Pekerjaan berhasil diperbarui!');
}

public function destroy(Task $task)
{
    // Memastikan user yang menghapus adalah pembuat pekerjaan
    if (Auth::id() !== $task->created_by) {
        abort(403, 'Anda tidak diizinkan menghapus pekerjaan ini.');
    }

    $filePaths = $task->files()->pluck('file_path')->all();

    DB::transaction(function () use ($task) {
        // Hapus semua permintaan perpanjangan waktu yang terkait
        $task->extensionRequests()->delete();

        // Hapus semua file yang terkait
        $task->files()->delete();

        // Hapus pekerjaan utama
        $task->delete();
    });

    // Hapus file fisik setelah data di DB berhasil terhapus
    Storage::disk('public')->delete($filePaths);

    return redirect()->route('sales.dashboard')->with('success', 'Pekerjaan berhasil dihapus!');
}
public function approveExtension(ExtensionRequest $request)
{
    $this->ensureCanDecideExtension($request);

    DB::transaction(function () use ($request) {
        // 1. Perbarui deadline di tabel 'tasks'
        $task = $request->task;
        $task->deadline = $request->new_deadline;
        $task->save();
        
        // 2. Perbarui status permintaan perpanjangan
        $request->status = 'Approved';
        $request->approved_by = Auth::id();
        $request->save();

        TaskLog::create([
            'task_id' => $task->id,
            'user_id' => Auth::id(),
            'action' => 'Perpanjangan Disetujui',
            'details' => "Deadline baru: {$request->new_deadline}",
        ]);
    });

    return redirect()->route('sales.dashboard')->with('success', 'Permintaan perpanjangan waktu berhasil disetujui!');
}

public function rejectExtension(ExtensionRequest $request)
{
    $this->ensureCanDecideExtension($request);

    // 1. Perbarui status permintaan perpanjangan menjadi 'Rejected'
    $request->status = 'Rejected';
    $request->approved_by = Auth::id();
    $request->save();

    TaskLog::create([
        'task_id' => $request->task_id,
        'user_id' => Auth::id(),
        'action' => 'Perpanjangan Ditolak',
        'details' => "Permintaan deadline {$request->new_deadline} ditolak.",
    ]);

    return redirect()->route('sales.dashboard')->with('success', 'Permintaan perpanjangan waktu berhasil ditolak!');
}
// Hanya pembuat task yang boleh memutuskan, dan hanya untuk permintaan yang masih Pending
private function ensureCanDecideExtension(ExtensionRequest $extension)
{
    if (Auth::id() !== $extension->task->created_by) {
        abort(403, 'Anda tidak diizinkan memproses permintaan ini.');
    }
    if ($extension->status !== 'Pending') {
        abort(409, 'Permintaan ini sudah diproses.');
    }
}

public function show(Task $task)
{
    // Memastikan user Sales hanya bisa melihat tugas yang mereka buat
    if (Auth::id() !== $task->created_by) {
        abort(403, 'Anda tidak diizinkan melihat pekerjaan ini.');
    }
    
    // Perbaikan: Tidak perlu perubahan di sini karena relasi sudah otomatis dimuat
    // namun kita perlu method download
    return view('sales.task-detail', compact('task'));
}

public function downloadFile(TaskFile $file)
{
    // Pastikan file ini terkait dengan task yang dibuat oleh sales yang sedang login
    if (Auth::id() !== $file->task->created_by) {
        abort(403, 'Anda tidak diizinkan mengunduh file ini.');
    }
    
    return Storage::disk('public')->download($file->file_path, $file->file_name);
}
}