<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\MovieExport;
use Yajra\DataTables\Facades\DataTables;

class MovieController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $movies = Movie::all();
        return view('admin.movie.index', compact('movies'));
    }

    public function datatables()
    {
        // jika data yang diambil tidak ada relasi gunakan query(), jika ada relasi gunakan with([]) : Movie::with(['schedules])
        // query() : menyiapkan query eloquent model untuk dipakai di datatables
        $movies = Movie::query()->get();
        // of() : mengambil query eloquent dari model yang akan diproses datanya
        return DataTables::of($movies)
            // memunculkan angka 1-dst di table
            ->addIndexColumn()
            // addColumn(' ', function) : membuat column, menyajikan data selain data asli dari db
            ->addColumn('imgPoster', function ($movie) {
                $imgUrl = asset('storage/' . $movie['poster']);
                return '<img src="' . $imgUrl . '"width="120">';
            })
            ->addColumn('activeBadge', function ($movie) {
                if ($movie['actived'] == 1) {
                    return '<span class="badge bg-success">Aktif</span>';
                } else {
                    return '<span class="badge badge-secondary">Non-Aktif</span>';
                }
            })
            ->addColumn('btnActions', function ($movie) {
                $btnDetail = '<button class="btn btn-secondary me-2" onclick=\'showModal(' . json_encode($movie) . ')\'>Detail</button>';

                $btnEdit = '<a href="' . route('admin.movies.edit', $movie['id']) . '" class="btn btn-primary me-2">Edit</a>';

                $btnDelete = '<form action="' . route('admin.movies.delete', $movie['id']) . '" method="POST">' .
                    csrf_field() .
                    method_field('DELETE') . '
                <button type="submit" class="btn btn-danger me-2">Hapus</button>
            </form>';
                if ($movie['actived'] == 1) {
                    $btnNonAktif = '<form action="' . route('admin.movies.toggle', $movie['id']) . '" method="POST">' .
                        csrf_field() .
                        method_field('PATCH') . '
                <button type="submit" class="btn btn-danger me-2">Non-Aktif</button>
            </form>';
                } else {
                    $btnNonAktif = '';
                }
                return '<div class="d-flex">' . $btnDetail . $btnEdit . $btnDelete . $btnNonAktif . '</div>';
            })->rawColumns(['imgPoster', 'btnActions', 'activeBadge'])->make(true);
    }

    public function home()
    {
        // where() -> untuk mencari data. format yang digunakan where('field', 'operator', 'value')
        // get() -> mengambil semua data hasil filter
        // first() -> mengambil satu data hasil filter
        // paginate() -> membagi data menjadi beberapa halaman
        // orderBy() -> untuk mengurutkan data. formatnya orderBy('field', 'type')
        // type ASC -> mengurutkan dari A-Z atau 0-9 atau terlama ke terbaru
        // type DESC -> mengurutkan dari Z-A atau 9-0 atau terbaru ke terlama
        // limit() -> mengambil data dengan jumlah tertentu
        $movies = Movie::where('actived', 1)->orderBy('created_at', 'desc')->limit(4)->get();
        return view('home', compact('movies'));
    }

    public function homeMovies(Request $request)
    {
        // pengambilan data dari input form search
        $nameMovie = $request->search_movie;

        if ($nameMovie != "") {
            // LIKE : mencari data yang mirip/mengandung teks yang diminta
            // % depan: mencari kata belakang, % belakang: mencari kata depan, % depan belakang: mencari dari kata depan dan belakang
            $movies = Movie::where('title', 'LIKE', '%' . $nameMovie . '%')->where('actived', 1)->orderBy('created_at', 'desc')->get();
        } else {
            $movies = Movie::where('actived', 1)->orderBy('created_at', 'DESC')->get();
        }

        return view('movies', compact('movies'));
    }
    public function movieSchedule($movie_id, Request $request)
    {
        // mengambil ? bisa dengan Request $request
        $sortirHarga = $request->sortirHarga;

        if ($sortirHarga) {
            $movie = Movie::where('id', $movie_id)->with(['schedules' => function ($q) use ($sortirHarga) {
                // $q mewakilkan query yg artinya model schedule
                // karna $sortirarga ada di luar function($q) jadi import pake use()
                $q->orderBy('price', $sortirHarga);
            }, 'schedules.cinema'])->first();
        } else {
            $movie = Movie::where('id', $movie_id)->with(['schedules', 'schedules.cinema'])->first();
        }

        $sortirAlfabet = $request->sortirAlfabet;
        if ($sortirAlfabet == 'ASC') {
            // karena alfabet dari name di cinema, cinema di 'schedules.cinema' (cinema relasi ke dua) jadi gunakan collection untuk urutkannya
            // $movie->schedules : mengambil dari $movie di atas bagian data schedulesnya
            $movie->schedules = $movie->schedules->sortBy(function ($schedule) {
                // sortBy : mengurutkan collection (hasil pengambilan data) secara ASC
                // diurutkan berdasarkan data di return (data name dari cinema, cinema dari relasi schedule)
                return $schedule->cinema->name;
            })->values(); // ambil ulang data hasil sortir : values()
        } elseif ($sortirAlfabet == 'DESC') {
            $movie->schedules = $movie->schedules->sortByDesc(function ($schedule) {
                // sortByDesc : mengurutkan collection (hasil prngambilan data) secara DESC
                return $schedule->cinema->name;
            })->values();
        }

        return view('schedule.detail-film', compact('movie'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.movie.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // dd() : pengecekan data
        // $request->all() : semua data
        // dd($request->all());

        $request->validate([
            'title' => 'required',
            'duration' => 'required',
            'genre' => 'required',
            'director' => 'required',
            'age_rating' => 'required',
            // mimes :  memastikan ekstensi file (bentuk file yang boleh diupload)
            'poster' => 'required|mimes:jpg,jpeg,png,svg,webp',
            'description' => 'required|min:10'
        ], [
            'title.required' => 'Judul film harus diisi',
            'duration.required' => 'Durasi film harus diisi',
            'genre.required' => 'genre film harus diisi',
            'director.required' => 'Sutradara harus diisi',
            'age_rating.required' => 'Usia minimal harus diisi',
            'poster.required' => 'Poster harus diisi',
            'poster.mimes' => 'Poster harus berbentuk JPG/JPEG/PNG/SVG/WEBP',
            'description.required' => 'Sinopsis harus diisi',
            'description.min' => 'Sinopsis diisi minimal 10 karakter'
        ]);

        // ambil file dari input
        $poster = $request->file('poster');
        // buat nama file yang akan disimpan di folder public/storage
        // bana dibuat baru dan unik untuk menghindari duplikasi file : <acak>-poster.jpg contoh nama barunya
        $namaFile = rand(1, 10) . "-poster." . $poster->getClientOriginalExtension();
        // simpan file ke folder public/storage
        // storeAs("namafolder", namafile, "visibility")
        $path = $poster->storeAs("poster", $namaFile, "public");

        $createData = Movie::create([
            'title' => $request->title,
            'duration' => $request->duration,
            'genre' => $request->genre,
            'director' => $request->director,
            'age_rating' => $request->age_rating,
            // yang disimpan di DB bukan filenya, hanya lokasi file dari storeAs() -> $path
            'poster' => $path,
            'description' => $request->description,
            'actived' => 1
        ]);
        if ($createData) {
            return redirect()->route('admin.movies.index')->with('success', 'Berhasil membuat data!');
        } else {
            return redirect()->back()->with('error', 'Gagal menambahkan data!');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Movie $movie)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $movie = Movie::find($id);
        return view('admin.movie.edit', compact('movie'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        // dd() : pengecekan data
        // $request->all() : semua data
        // dd($request->all());

        $request->validate([
            'title' => 'required',
            'duration' => 'required',
            'genre' => 'required',
            'director' => 'required',
            'age_rating' => 'required',
            // mimes :  memastikan ekstensi file (bentuk file yang boleh diupload)
            'poster' => 'mimes:jpg,jpeg,png,svg,webp',
            'description' => 'required|min:10'
        ], [
            'title.required' => 'Judul film harus diisi',
            'duration.required' => 'Durasi film harus diisi',
            'genre.required' => 'genre film harus diisi',
            'director.required' => 'Sutradara harus diisi',
            'age_rating.required' => 'Usia minimal harus diisi',
            'poster.required' => 'Poster harus diisi',
            'poster.mimes' => 'Poster harus berbentuk JPG/JPEG/PNG/SVG/WEBP',
            'description.required' => 'Sinopsis harus diisi',
            'description.min' => 'Sinopsis diisi minimal 10 karakter'
        ]);
        // ambil data sebelumnya
        $movie = Movie::find($id);
        // cek jika ada poster baru
        if ($request->file('poster')) {
            // ambil file dari input
            $poster = $request->file('poster');
            // buat nama file yang akan disimpan di folder public/storage
            // bana dibuat baru dan unik untuk menghindari duplikasi file : <acak>-poster.jpg contoh nama barunya
            $namaFile = rand(1, 10) . "-poster." . $poster->getClientOriginalExtension();
            // simpan file ke folder public/storage
            // storeAs("namafolder", namafile, "visibility")
            $path = $poster->storeAs("poster", $namaFile, "public");
            // ambil lokasi poster lama : storage_path()
            $posterSebelumnya = storage_path('app/public/' . $movie['poster']);
            // cek jika file ada di folder storage : file_exists()
            if (file_exists($posterSebelumnya)) {
                // hapus file lama : unlink()
                unlink($posterSebelumnya);
            }
        }

        $createData = Movie::where('id', $id)->update([
            'title' => $request->title,
            'duration' => $request->duration,
            'genre' => $request->genre,
            'director' => $request->director,
            'age_rating' => $request->age_rating,
            // yang disimpan di DB bukan filenya, hanya lokasi file dari storeAs() -> $path
            'poster' => $path ?? $movie['poster'],
            'description' => $request->description,
            'actived' => 1
        ]);
        if ($createData) {
            return redirect()->route('admin.movies.index')->with('success', 'Berhasil mengubah data!');
        } else {
            return redirect()->back()->with('error', 'Gagal mengubah data!');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $schedules = Schedule::withTrashed()->where('movie_id', $id)->first();

        if ($schedules) {
            return redirect()->route('admin.movies.index')->with('error', 'Tidak dapat menghapus data bioskop! Data tertaut dengan jadwal tayang');
        }

        $movie = Movie::find($id);
        // if ($movie->poster && Storage::disk('public')->exists($movie->poster)) {
        //     Storage::disk('public')->delete($movie->poster);
        // }
        $movie->delete();
        return redirect()->route('admin.movies.index')->with('success', 'Berhasil Menghapus Data!');
        // $deleteData = Movie::where('id', $id)->delete();
        // if ($deleteData) {
        //     return redirect()->route('admin.movies.index')->with('success', 'Berhasil menghapus Data film');
        // } else {
        //     return redirect()->back()->with('failed', 'Gagal menghapus Data Film');
        // }

    }

    public function trash()
    {
        $movieTrash = Movie::onlyTrashed()->get();
        return view('admin.movie.trash', compact('movieTrash'));
    }

    public function restore($id)
    {
        $movie = Movie::onlyTrashed()->findOrFail($id);
        $movie->restore();
        return redirect()->route('admin.movies.index')->with('success', 'Berhasil mengembalikan data!');
    }

    public function deletePermanent($id)
    {
        $movie = Movie::onlyTrashed()->find($id);
        $movie->forceDelete();
        return redirect()->back()->with('success', 'Berhasil menghapus data secara permanen!');
    }

    public function toggle($id)
    {
        $movie = Movie::findOrfail($id);
        $movie->actived = $movie->actived == 1 ? 0 : 1;
        $movie->save();

        return redirect()->route('admin.movies.index')->with('success', 'Status Film berhasil di ubah');
    }

    public function exportExcel()
    {
        // nama file yang akan terunduh
        $fileName = 'data-film.xlsx';
        // proses download
        return Excel::download(new MovieExport, $fileName);
    }

    public function chart()
    {
        $movieActive = Movie::where('actived', 1)->count();
        $movieNonActive = Movie::where('actived', 0)->count();
        $data = [$movieActive, $movieNonActive];
        return response()->json([
            'data' => $data
        ]);
    }
}
