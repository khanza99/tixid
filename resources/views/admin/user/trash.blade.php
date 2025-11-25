@extends('templates.app')

@section('content')
<div class="container mt-3">
    <div class="d-flex justify-content-end mb-3">
        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Kembali</a>
    </div>

    <h3>Data Pengguna Terhapus</h3>

    @if (Session::get('success'))
        <div class="alert alert-success">{{ Session::get('success') }}</div>
    @endif

    <table class="table table-bordered mt-3">
        <tr>
            <th>#</th>
            <th>Nama Lengkap</th>
            <th>Email</th>
            <th>Role</th>
            <th>Aksi</th>
        </tr>
        @foreach ($userTrash as $key => $item)
        <tr>
            <td>{{ $key + 1 }}</td>
            <td>{{ $item['name'] }}</td>
            <td>{{ $item['email'] }}</td>
            <td>
                @if ($item->role == 'admin')
                    <span class="badge bg-primary">{{ $item->role }}</span>
                @else
                    <span class="badge bg-success">{{ $item->role }}</span>
                @endif
            </td>
            <td class="d-flex">
                <form action="{{ route('admin.users.restore', $item->id) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn-success me-2">Kembalikan</button>
                </form>
                <form action="{{ route('admin.users.delete_permanent', $item->id) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-danger">Hapus Permanen</button>
                </form>
            </td>
        </tr>
        @endforeach
    </table>
</div>
@endsection
