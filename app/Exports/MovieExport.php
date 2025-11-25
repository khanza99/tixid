<?php

namespace App\Exports;

use App\Models\Movie;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class MovieExport implements FromCollection, WithHeadings, WithMapping
{
    private $key = 0;
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        // memanggil data yang bakal dimunculin di excel
        return Movie::all();
    }

    public function headings(): array
    {
        return ['No', 'Judul Film', 'Durasi', 'Genre', 'Sutradara', 'Usia Minimal', 'Poster', 'Sinopsis'];
    }

    public function map($movie): array 
    {
        return [
        ++$this->key,
        $movie->title,
        // format yang diinginkan itu 01 jam 30 menit, dari asalnya 01:30:00
        // parse() itu buat ngambil data tanggal/jam yang akan dimanipulasi
        // format() itu buat nentuin format tanggal/jam
        Carbon::parse($movie->duration)->format("H") . ' Jam ' . Carbon::parse($movie->duration)->format("i") . ' Menit',
        $movie->genre,
        $movie->director,
        // format untuk usia itu usia+ -> 17+
        $movie->age_rating . '+',
        // asset() itu buat link buat tampilin gambar
        asset('storage/') . '/' . $movie->poster,
        $movie->description
        ];
    }
}
