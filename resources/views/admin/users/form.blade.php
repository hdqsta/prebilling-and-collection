@extends('admin.layout')

@section('title', $user ? 'Ubah User' : 'Tambah User')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header fw-semibold">{{ $user ? "Ubah User: {$user->name}" : 'Tambah User' }}</div>
            <div class="card-body">
                <form action="{{ $user ? route('admin.users.update', $user) : route('admin.users.store') }}" method="POST">
                    @csrf
                    @if ($user) @method('PUT') @endif

                    <div class="mb-3">
                        <label for="name" class="form-label">Nama</label>
                        <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $user?->name) }}" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" value="{{ old('email', $user?->email) }}" required>
                    </div>
                    <div class="mb-3">
                        <label for="role" class="form-label">Role</label>
                        <select class="form-select" id="role" name="role" required>
                            @foreach (['sales' => 'Sales', 'collection' => 'Collection', 'admin' => 'Admin'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('role', $user?->role ?? 'collection') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">{{ $user ? 'Password Baru' : 'Password' }}</label>
                            <input type="password" class="form-control" id="password" name="password" autocomplete="new-password" @required(! $user)>
                            @if ($user)
                                <div class="form-text">Kosongkan kalau tidak ingin mengganti password.</div>
                            @endif
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
                            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" autocomplete="new-password" @required(! $user)>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">{{ $user ? 'Simpan Perubahan' : 'Tambah User' }}</button>
                        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Kembali</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
