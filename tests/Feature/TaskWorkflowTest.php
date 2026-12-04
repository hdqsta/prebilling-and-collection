<?php

namespace Tests\Feature;

use App\Events\DeadlineApproaching;
use App\Models\ExtensionRequest;
use App\Models\Task;
use App\Models\TaskFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class TaskWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $sales;

    private User $collector;

    private User $otherCollector;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->withoutVite();

        $this->sales = User::factory()->create(['role' => 'sales']);
        $this->collector = User::factory()->create(['role' => 'collection']);
        $this->otherCollector = User::factory()->create(['role' => 'collection']);
    }

    private function makeTask(array $overrides = []): Task
    {
        return Task::factory()->create([
            'customer_name' => 'PT Contoh',
            'assigned_to' => $this->collector->id,
            'created_by' => $this->sales->id,
            ...$overrides,
        ]);
    }

    public function test_sales_can_create_task_with_files(): void
    {
        $this->actingAs($this->sales)->post('/sales/tasks', [
            'customer_name' => 'PT Baru',
            'service_type' => 'Internet',
            'payment_term' => 'OTC',
            'province' => 'SUMSEL',
            'level' => 'Easy',
            'assigned_to' => $this->collector->id,
            'deadline' => now()->addDays(5)->toDateString(),
            'sales_files' => [UploadedFile::fake()->create('kontrak.pdf', 10, 'application/pdf')],
        ])->assertRedirect('/sales/dashboard');

        $task = Task::where('customer_name', 'PT Baru')->firstOrFail();
        $this->assertSame($this->sales->id, (int) $task->created_by);
        $this->assertNull($task->notes);
        $file = $task->files()->firstOrFail();
        $this->assertSame('kontrak.pdf', $file->file_name);
        Storage::disk('public')->assertExists($file->file_path);
    }

    public function test_login_redirects_by_role(): void
    {
        $this->post('/login', ['email' => $this->sales->email, 'password' => 'password'])
            ->assertRedirect('/sales/dashboard');

        auth()->logout();

        $this->post('/login', ['email' => $this->collector->email, 'password' => 'password'])
            ->assertRedirect('/collection/dashboard');
    }

    public function test_role_middleware_blocks_other_role(): void
    {
        $this->actingAs($this->collector)->get('/sales/dashboard')->assertForbidden();
        $this->actingAs($this->sales)->get('/collection/dashboard')->assertForbidden();
    }

    public function test_create_form_recommends_next_pic_round_robin(): void
    {
        $this->makeTask(['assigned_to' => $this->collector->id]);

        $this->actingAs($this->sales)->get('/sales/tasks/create')
            ->assertOk()
            ->assertViewHas('recommendedPic', fn ($pic) => $pic->is($this->otherCollector));
    }

    public function test_extension_request_and_approval_flow(): void
    {
        $task = $this->makeTask();
        $newDeadline = now()->addDays(20)->toDateString();

        $this->actingAs($this->collector)
            ->post("/collection/tasks/{$task->id}/request-extension", [
                'new_deadline' => $newDeadline,
                'reason' => 'Dokumen customer belum lengkap',
            ])->assertSessionHas('success');

        $extension = ExtensionRequest::firstOrFail();
        $this->assertSame('Pending', $extension->fresh()->status);

        $this->actingAs($this->sales)
            ->post("/sales/extensions/{$extension->id}/approve")
            ->assertRedirect('/sales/dashboard');

        $this->assertSame('Approved', $extension->fresh()->status);
        $this->assertSame($newDeadline, $task->fresh()->deadline);

        // Sudah diproses, tidak boleh diproses ulang
        $this->actingAs($this->sales)
            ->post("/sales/extensions/{$extension->id}/reject")
            ->assertStatus(409);
    }

    public function test_extension_request_rejects_earlier_deadline_and_other_collectors(): void
    {
        $task = $this->makeTask();

        $this->actingAs($this->collector)
            ->post("/collection/tasks/{$task->id}/request-extension", [
                'new_deadline' => now()->toDateString(),
                'reason' => 'x',
            ])->assertSessionHasErrors('new_deadline');

        $this->actingAs($this->otherCollector)
            ->post("/collection/tasks/{$task->id}/request-extension", [
                'new_deadline' => now()->addDays(20)->toDateString(),
                'reason' => 'x',
            ])->assertForbidden();

        $this->assertSame(0, ExtensionRequest::count());
    }

    public function test_other_sales_cannot_decide_extension(): void
    {
        $task = $this->makeTask();
        $extension = $task->extensionRequests()->create([
            'requested_by' => $this->collector->id,
            'new_deadline' => now()->addDays(20)->toDateString(),
            'reason' => 'x',
        ]);
        $otherSales = User::factory()->create(['role' => 'sales']);

        $this->actingAs($otherSales)->post("/sales/extensions/{$extension->id}/approve")->assertForbidden();
        $this->actingAs($otherSales)->post("/sales/extensions/{$extension->id}/reject")->assertForbidden();
    }

    public function test_only_assigned_collector_can_access_task_files(): void
    {
        $task = $this->makeTask();
        Storage::disk('public')->put('documents/sales/a.pdf', 'content');
        $file = TaskFile::create([
            'task_id' => $task->id,
            'file_path' => 'documents/sales/a.pdf',
            'file_name' => 'a.pdf',
            'uploaded_by_role' => 'sales',
        ]);
        $upload = ['collection_files' => [UploadedFile::fake()->create('b.pdf', 10, 'application/pdf')]];
        $replace = ['new_collection_files' => [UploadedFile::fake()->create('c.pdf', 10, 'application/pdf')]];

        $this->actingAs($this->otherCollector)->get("/collection/files/{$file->id}/download")->assertForbidden();
        $this->actingAs($this->otherCollector)->post("/collection/tasks/{$task->id}/upload-file", $upload)->assertForbidden();
        $this->actingAs($this->otherCollector)->post("/collection/tasks/{$task->id}/replace-file", $replace)->assertForbidden();

        $this->actingAs($this->collector)->get("/collection/files/{$file->id}/download")->assertOk();
        $this->actingAs($this->collector)->post("/collection/tasks/{$task->id}/upload-file", $upload)->assertSessionHas('success');
        $this->assertSame(1, $task->files()->where('uploaded_by_role', 'collection')->count());
    }

    public function test_task_can_only_be_finished_at_stage_four(): void
    {
        $task = $this->makeTask();

        $this->actingAs($this->collector)
            ->post("/collection/tasks/{$task->id}/update-status", ['status' => 'Selesai'])
            ->assertSessionHas('error');
        $this->assertNotSame('Selesai', $task->fresh()->status);

        $task->forceFill(['current_stage' => 4])->save();

        $this->actingAs($this->collector)
            ->post("/collection/tasks/{$task->id}/update-status", ['status' => 'Selesai'])
            ->assertSessionHas('success');
        $this->assertSame('Selesai', $task->fresh()->status);

        // Task selesai tidak bisa mundur tahap
        $this->actingAs($this->collector)
            ->post("/collection/tasks/{$task->id}/revert-stage")
            ->assertSessionHas('error');
        $this->assertSame(4, (int) $task->fresh()->current_stage);
    }

    public function test_dashboard_highlights_overdue_and_upcoming_tasks_and_scopes_filters(): void
    {
        $overdue = $this->makeTask(['customer_name' => 'Overdue', 'deadline' => now()->subDay()->toDateString()]);
        $inTwoDays = $this->makeTask(['customer_name' => 'Soon', 'deadline' => now()->addDays(2)->toDateString()]);
        $this->makeTask(['customer_name' => 'Later', 'deadline' => now()->addDays(30)->toDateString()]);
        $this->makeTask(['assigned_to' => $this->otherCollector->id, 'province' => 'Rahasia Lain']);

        $this->actingAs($this->collector)->get('/collection/dashboard')
            ->assertOk()
            ->assertViewHas('highPriorityTasks', fn ($tasks) => $tasks->pluck('id')->all() === [$overdue->id, $inTwoDays->id])
            ->assertViewHas('provinces', fn ($provinces) => ! $provinces->contains('Rahasia Lain'));
    }

    public function test_sales_can_edit_own_task_and_change_is_logged(): void
    {
        $task = $this->makeTask(['province' => 'JAMBI']);
        $payload = [
            'customer_name' => 'PT Baru',
            'service_type' => 'Internet',
            'payment_term' => 'OTC',
            'province' => 'JAMBI',
            'level' => 'Hard',
            'assigned_to' => $this->otherCollector->id,
            'deadline' => $task->deadline,
        ];

        $this->actingAs($this->sales)->get("/sales/tasks/{$task->id}/edit")
            ->assertOk()
            ->assertSee('value="PT Contoh"', false);

        $this->actingAs($this->sales)->put("/sales/tasks/{$task->id}", $payload)
            ->assertRedirect("/sales/tasks/{$task->id}");

        $task->refresh();
        $this->assertSame('PT Baru', $task->customer_name);
        $this->assertSame($this->otherCollector->id, (int) $task->assigned_to);
        $this->assertStringContainsString('customer_name', $task->logs()->first()->details);

        // PIC harus user collection
        $this->actingAs($this->sales)->put("/sales/tasks/{$task->id}", ['assigned_to' => $this->sales->id] + $payload)
            ->assertSessionHasErrors('assigned_to');

        // Sales lain tidak boleh mengubah
        $otherSales = User::factory()->create(['role' => 'sales']);
        $this->actingAs($otherSales)->get("/sales/tasks/{$task->id}/edit")->assertForbidden();
        $this->actingAs($otherSales)->put("/sales/tasks/{$task->id}", $payload)->assertForbidden();
    }

    public function test_sales_detail_shows_activity_and_extension_history(): void
    {
        $task = $this->makeTask();
        $task->extensionRequests()->create([
            'requested_by' => $this->collector->id,
            'new_deadline' => now()->addDays(20)->toDateString(),
            'reason' => 'Menunggu tanda tangan direksi',
        ]);
        $task->logs()->create(['user_id' => $this->collector->id, 'action' => 'Lanjut ke Tahap Berikutnya', 'details' => 'ok']);

        $this->actingAs($this->sales)->get("/sales/tasks/{$task->id}")
            ->assertOk()
            ->assertSee('Menunggu tanda tangan direksi')
            ->assertSee('Lanjut ke Tahap Berikutnya');

        $this->actingAs($this->sales)->get('/sales/tasks/create')->assertOk();
        $this->actingAs($this->sales)->get('/sales/dashboard')->assertOk()->assertSee("/sales/tasks/{$task->id}/edit", false);
    }

    public function test_collector_can_walk_task_through_stages_to_finished(): void
    {
        $task = $this->makeTask();

        $this->actingAs($this->collector)->get("/collection/tasks/{$task->id}")
            ->assertOk()
            ->assertSee(route('collection.tasks.updateStage', $task->id), false)
            ->assertSee(route('collection.tasks.revertStage', $task->id), false);

        foreach (range(2, 4) as $stage) {
            $this->post("/collection/tasks/{$task->id}/update-stage", ['details' => ''])->assertSessionHas('success');
            $this->assertSame($stage, (int) $task->fresh()->current_stage);
        }
        $this->post("/collection/tasks/{$task->id}/update-stage")->assertSessionHas('error');

        $this->post("/collection/tasks/{$task->id}/update-status", ['status' => 'Selesai'])->assertSessionHas('success');
        $this->assertSame('Selesai', $task->fresh()->status);
        $this->assertSame('Tidak ada catatan.', $task->logs()->where('action', 'Lanjut ke Tahap Berikutnya')->first()->details);
    }

    public function test_extension_decisions_are_logged(): void
    {
        $approved = $this->makeTask();
        $rejected = $this->makeTask();
        foreach ([$approved, $rejected] as $task) {
            $task->extensionRequests()->create([
                'requested_by' => $this->collector->id,
                'new_deadline' => now()->addDays(20)->toDateString(),
                'reason' => 'x',
            ]);
        }

        $this->actingAs($this->sales)->post('/sales/extensions/'.$approved->extensionRequests()->first()->id.'/approve');
        $this->actingAs($this->sales)->post('/sales/extensions/'.$rejected->extensionRequests()->first()->id.'/reject');

        $this->assertTrue($approved->logs()->where('action', 'Perpanjangan Disetujui')->exists());
        $this->assertTrue($rejected->logs()->where('action', 'Perpanjangan Ditolak')->exists());
    }

    public function test_failed_login_shows_error_and_keeps_email(): void
    {
        $this->from('/')->post('/login', ['email' => $this->sales->email, 'password' => 'salah'])
            ->assertRedirect('/')
            ->assertSessionHasErrors('email');

        $this->get('/')->assertSee('Email atau password salah.')->assertSee('value="'.$this->sales->email.'"', false);
    }

    public function test_sales_dashboard_filters_and_paginates_own_tasks(): void
    {
        $this->makeTask(['customer_name' => 'PT Cari Saya', 'status' => 'Dalam Proses']);
        Task::factory()->count(11)->create(['created_by' => $this->sales->id, 'assigned_to' => $this->otherCollector->id]);
        Task::factory()->create(['customer_name' => 'PT Cari Punya Sales Lain']);

        $this->actingAs($this->sales)->get('/sales/dashboard')
            ->assertOk()
            ->assertViewHas('tasks', fn ($tasks) => $tasks->total() === 12 && $tasks->count() === 10)
            ->assertSee('page-link', false);

        $this->get('/sales/dashboard?search=Cari')
            ->assertSee('PT Cari Saya')
            ->assertDontSee('PT Cari Punya Sales Lain');

        $this->get('/sales/dashboard?status=Dalam+Proses&assigned_to='.$this->collector->id)
            ->assertViewHas('tasks', fn ($tasks) => $tasks->pluck('customer_name')->all() === ['PT Cari Saya']);

        $this->get('/sales/dashboard?search=TidakAda')->assertSee('Tidak ada pekerjaan yang cocok dengan filter.');
    }

    public function test_deadline_check_broadcasts_reminders_for_h7_h3_h1(): void
    {
        Event::fake([DeadlineApproaching::class]);

        $h7 = $this->makeTask(['deadline' => now()->addDays(7)->toDateString()]);
        $h1 = $this->makeTask(['deadline' => now()->addDay()->toDateString()]);
        $this->makeTask(['deadline' => now()->addDays(3)->toDateString(), 'status' => 'Selesai']);
        $this->makeTask(['deadline' => now()->addDays(5)->toDateString()]);

        $this->artisan('deadlines:check')->assertSuccessful();

        Event::assertDispatchedTimes(DeadlineApproaching::class, 2);
        Event::assertDispatched(DeadlineApproaching::class, fn ($e) => $e->task->is($h7) && $e->daysLeft === 7);
        Event::assertDispatched(DeadlineApproaching::class, fn ($e) => $e->task->is($h1)
            && $e->broadcastOn()->name === 'private-user.'.$this->collector->id
            && $e->broadcastWith()['customer_name'] === 'PT Contoh');
    }

    public function test_user_can_only_join_own_private_channel(): void
    {
        $this->actingAs($this->collector)
            ->post('/broadcasting/auth', ['channel_name' => 'private-user.'.$this->collector->id, 'socket_id' => '1.1'])
            ->assertOk();

        $this->actingAs($this->collector)
            ->post('/broadcasting/auth', ['channel_name' => 'private-user.'.$this->otherCollector->id, 'socket_id' => '1.1'])
            ->assertForbidden();
    }

    public function test_admin_manages_users_and_only_admin_can(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin/users');
        $this->get('/admin/users')->assertOk()->assertSee($this->collector->email);

        $this->post('/admin/users', [
            'name' => 'Collection Baru', 'email' => 'baru@example.com', 'role' => 'collection',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/admin/users');
        $baru = User::where('email', 'baru@example.com')->firstOrFail();
        $this->assertSame('collection', $baru->role);
        $this->assertTrue(Hash::check('rahasia123', $baru->password));

        // Edit tanpa password tidak mengganti password; dengan password = reset
        $this->put("/admin/users/{$baru->id}", ['name' => 'Collection Ganti', 'email' => 'baru@example.com', 'role' => 'collection'])
            ->assertRedirect('/admin/users');
        $this->assertTrue(Hash::check('rahasia123', $baru->fresh()->password));
        $this->put("/admin/users/{$baru->id}", [
            'name' => 'Collection Ganti', 'email' => 'baru@example.com', 'role' => 'collection',
            'password' => 'passwordbaru', 'password_confirmation' => 'passwordbaru',
        ]);
        $this->assertTrue(Hash::check('passwordbaru', $baru->fresh()->password));

        // Tidak bisa menonaktifkan atau menurunkan role diri sendiri
        $this->post("/admin/users/{$admin->id}/toggle-active")->assertSessionHasErrors('user');
        $this->put("/admin/users/{$admin->id}", ['name' => 'A', 'email' => $admin->email, 'role' => 'sales'])->assertSessionHasErrors('role');
        $this->assertTrue($admin->fresh()->is_active);
        $this->assertSame('admin', $admin->fresh()->role);

        $this->actingAs($this->sales)->get('/admin/users')->assertForbidden();
    }

    public function test_deactivated_user_cannot_login_is_kicked_out_and_is_not_a_pic_option(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $task = $this->makeTask(['assigned_to' => $this->otherCollector->id]);

        $this->actingAs($admin)->post("/admin/users/{$this->otherCollector->id}/toggle-active")->assertSessionHas('success');
        $this->assertFalse($this->otherCollector->fresh()->is_active);

        // Sesi yang masih aktif langsung dikeluarkan
        $this->actingAs($this->otherCollector->fresh())->get('/collection/dashboard')->assertRedirect('/');
        $this->assertGuest();

        // Login ditolak
        $this->post('/login', ['email' => $this->otherCollector->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Tidak bisa dipilih sebagai PIC baru, tapi PIC lama di task tetap bisa dipertahankan saat edit
        $this->actingAs($this->sales)->get('/sales/tasks/create')
            ->assertViewHas('collectionUsers', fn ($users) => ! $users->contains($this->otherCollector));
        $this->post('/sales/tasks', [
            'customer_name' => 'X', 'service_type' => 'X', 'payment_term' => 'OTC', 'province' => 'SUMSEL',
            'level' => 'Easy', 'assigned_to' => $this->otherCollector->id, 'deadline' => now()->addDays(5)->toDateString(),
        ])->assertSessionHasErrors('assigned_to');
        $this->put("/sales/tasks/{$task->id}", [
            'customer_name' => 'PT Contoh', 'service_type' => $task->service_type, 'payment_term' => $task->payment_term,
            'province' => $task->province, 'level' => $task->level, 'assigned_to' => $this->otherCollector->id, 'deadline' => $task->deadline,
        ])->assertSessionHasNoErrors();
    }

    public function test_make_admin_command_promotes_existing_or_creates_new_admin(): void
    {
        $this->artisan('user:make-admin', ['email' => $this->sales->email])->assertSuccessful();
        $this->assertSame('admin', $this->sales->fresh()->role);

        $this->artisan('user:make-admin', ['email' => 'bos@example.com'])
            ->expectsQuestion('Nama', 'Bos')
            ->expectsQuestion('Password (min. 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi password', 'rahasia123')
            ->assertSuccessful();
        $admin = User::where('email', 'bos@example.com')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('rahasia123', $admin->password));

        // Password beda / terlalu pendek ditolak dan tidak membuat user
        $this->artisan('user:make-admin', ['email' => 'gagal@example.com'])
            ->expectsQuestion('Nama', 'Gagal')
            ->expectsQuestion('Password (min. 8 karakter)', 'pendek')
            ->expectsQuestion('Ulangi password', 'beda')
            ->assertFailed();
        $this->assertDatabaseMissing('users', ['email' => 'gagal@example.com']);
    }

    public function test_sales_can_export_filtered_tasks_as_pdf(): void
    {
        $this->makeTask(['customer_name' => 'PT Masuk Laporan', 'status' => 'Dalam Proses']);
        $this->makeTask(['customer_name' => 'PT Tidak Masuk', 'status' => 'Selesai']);
        Task::factory()->create(['customer_name' => 'PT Milik Sales Lain', 'status' => 'Dalam Proses']);

        // Tangkap data yang benar-benar dikirim controller ke template PDF
        $rendered = null;
        View::composer('sales.report-pdf', function ($view) use (&$rendered) {
            $rendered = $view->getData();
        });

        $this->actingAs($this->sales);
        $this->get('/sales/dashboard?status=Dalam+Proses')->assertSee('/sales/tasks/export-pdf?status=Dalam%20Proses', false);

        $response = $this->get('/sales/tasks/export-pdf?status=Dalam+Proses');
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString('laporan-pekerjaan-', $response->headers->get('content-disposition'));

        $this->assertSame(['PT Masuk Laporan'], $rendered['tasks']->pluck('customer_name')->all());
        $this->assertSame(['Status' => 'Dalam Proses'], $rendered['filters']);

        $this->actingAs($this->collector)->get('/sales/tasks/export-pdf')->assertForbidden();
    }

    public function test_deleting_task_removes_stored_files(): void
    {
        $task = $this->makeTask();
        Storage::disk('public')->put('documents/sales/a.pdf', 'content');
        TaskFile::create([
            'task_id' => $task->id,
            'file_path' => 'documents/sales/a.pdf',
            'file_name' => 'a.pdf',
            'uploaded_by_role' => 'sales',
        ]);

        $this->actingAs($this->sales)->delete("/sales/tasks/{$task->id}")->assertRedirect('/sales/dashboard');

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
        Storage::disk('public')->assertMissing('documents/sales/a.pdf');
    }
}
