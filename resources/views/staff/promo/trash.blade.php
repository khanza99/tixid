@extends('templates.app')

@section('content')
    <div class="container mt-3">
        <div class="container my-3">
            <div class="d-flex justify-content-end">
                <a href="{{ route('staff.promos.index') }}" class="btn btn-secondary">Kembali</a>
            </div>
        </div>

        <h3 class="my-3">Data Promo Terhapus</h3>

        @if (Session::get('success'))
            <div class="alert alert-success">{{ Session::get('success') }}</div>
        @endif

        <table class="table table-bordered">
            <tr class="text-center">
                <th>#</th>
                <th>Kode Promo</th>
                <th>Total Potongan</th>
                <th>Aksi</th>
            </tr>

            @foreach ($promoTrash as $key => $promo)
                <tr class="text-center">
                    <td>{{ $key + 1 }}</td>
                    <td>{{ $promo['promo_code'] }}</td>
                    <td>
                        @if ($promo['type'] == 'percent')
                            <p>{{ $promo['discount'] }}%</p>
                        @else
                            <p>Rp {{ number_format($promo['discount'], 0, ',', '.') }}</p>
                        @endif
                    </td>
                    <td class="d-flex justify-content-center">
                        <form action="{{ route('staff.promos.restore', $promo->id) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn-success mx-2">Kembalikan</button>
                        </form>

                        <form action="{{ route('staff.promos.delete_permanent', $promo->id) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-danger mx-2">Hapus Permanen</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </table>
    </div>
@endsection
