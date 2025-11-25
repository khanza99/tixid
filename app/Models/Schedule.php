<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Schedule extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'cinema_id',
        'movie_id',
        'hours',
        'price',
    ];

     // array : [], json : {}/"[]"
    // di migration support json, biar isi data jsonnya menggunakan format array, tambahkan:
    protected function casts(): array
    {
        return [
            'hours' => 'array',
        ];
    }

    // karna cinema itu posisi one, jadi tunggal aja (no S)
    public function cinema()
    {
        // karna schdule itu ada di posisi kedua, gunakan belongsTo untuk menyambungkan
        return $this->belongsTo(Cinema::class);
    }
    public function movie()
    {
        return $this->belongsTo(Movie::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }
}
