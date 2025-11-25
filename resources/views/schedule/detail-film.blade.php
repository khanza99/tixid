@extends('templates.app')

@section('content')
    <div class="container pt-5">
        <div class="w-75 d-block m-auto">
            <div class="d-flex">
                <div style="width: 150px height: 200px">
                    <img src="{{ asset('storage/' . $movie->poster) }}" alt="poster" class="img-fluid mx-auto d-block"
                        style="max-width:250px; border-radius:12px;">
                </div>
                <div class="ms-5 mt-4">
                    <h5>{{ $movie['title'] }}</h5>
                    <table>
                        <tr>
                            <td><b class="text-seondary">Genre</b></td>
                            <td class="px-3"></td>
                            <td>{{ $movie['genre'] }}</td>
                        </tr>
                        <tr>
                            <td><b class="text-seondary">Durasi</b></td>
                            <td class="px-3"></td>
                            <td>{{ $movie['duration'] }}</td>
                        </tr>
                        <tr>
                            <td><b class="text-seondary">Sutradara</b></td>
                            <td class="px-3"></td>
                            <td>{{ $movie['director'] }}</td>
                        </tr>
                        <tr>
                            <td><b class="text-seondary">Rating Usia</b></td>
                            <td class="px-3"></td>
                            <td><span class="badge badge-danger">{{ $movie['age_rating'] }}+</span></td>
                        </tr>
                    </table>
                </div>
            </div>
            <div class="w-100 row mt-5">
                <div class="col-6 pe-5">
                    <div class="d-flex flex-column justify-content-end align-items-end">
                        <div class="d-flex align-items-center">
                            <h3 class="text-warning me-2">9.2</h3>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                        </div>
                        <small>4.414 Vote</small>
                    </div>
                </div>
                <div class="col-6 ps-5" style="border-left: 2px solid #c7c7c7">
                    <div class="d-flex align-items-center">
                        <div class="fas fa-heart text-danger me-2"></div>
                        <b>Masukan Watchlist</b>
                    </div>
                    <small>9.000 Orang</small>
                </div>
                <div class="d-flex w-100 bg-light mt-3">
                    <div class="dropdown">
                        <button class="btn btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown"
                            aria-expanded="false">
                            Bioskop
                        </button>
                        <ul class="dropdown-menu">
                            <li><a href="" class="dropdown-item">Bogor</a></li>
                            <li><a href="" class="dropdown-item">Jakarta Timur</a></li>
                            <li><a href="" class="dropdown-item">Jakarta Barat</a></li>
                        </ul>
                    </div>
                    @php
                        // ambil query params : request()->get('namaquery')
                        // kalau di url ada ?sortirHarga dan nilainya ASC ganti jadi DESC
                        if (request()->get('sortirHarga') == 'ASC') {
                            $sortirHarga = 'DESC';
                        } elseif (request()->get('sortirHarga') == 'DESC') {
                            // kalau di url ada ?sortirHarga dan nilainta DESC ganti jadi ASC
                            $sortirHarga = 'ASC';
                        } else {
                            // kalau baru pertama kali sortir, pake ASC
                            $sortirHarga = 'ASC';
                        }

                        if (request()->get('sortirAlfabet') == 'ASC') {
                            $sortirAlfabet = 'DESC';
                        } elseif (request()->get('sortirAlfabet') == 'DESC') {
                            $sortirAlfabet = 'ASC';
                        } else {
                            $sortirAlfabet = 'ASC';
                        }
                    @endphp
                    <div class="dropdown">
                        <button class="btn btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown"
                            aria-expanded="false">
                            Sortir
                        </button>
                        <ul class="dropdown-menu">
                            {{-- query params (?) di url : search, sortir, limit form method="get" atau href="?" --}}
                            <li><a href="?sortirHarga={{ $sortirHarga }}" class="dropdown-item">Harga</a></li>
                            <li><a href="?sortirAlfabet={{ $sortirAlfabet }}" class="dropdown-item">Alfabet</a></li>
                        </ul>
                    </div>
                </div>
                <div class="mb-5">
                    @foreach ($movie['schedules'] as $schedule)
                        <div class="w-100 my-3">
                            <div class="d-flex justify-content-between">
                                {{-- kiri --}}
                                <div>
                                    <i class="fa-solid fa-building"></i><b
                                        class="ms-2">{{ $schedule['cinema']['name'] }}</b>
                                    <br>
                                    <small class="ms-3">{{ $schedule['cinema']['location'] }}</small>
                                </div>
                                {{-- kanan --}}
                                <div>
                                    <b>Rp. {{ number_format($schedule['price'], 0, ',', '.') }} </b>
                                </div>
                            </div>

                            <div class="d-flex gap-3 ps-3 my-2">
                                @foreach ($schedule['hours'] as $index => $hours)
                                    {{-- this: mengirim element html yg diklik ke jsnya --}}
                                    <div class="btn btn-outline-secondary"
                                        onclick="selectedHour('{{ $schedule->id }}', '{{ $index }}', this)">
                                        {{ $hours }}</div>
                                @endforeach
                            </div>
                        </div>
                        <hr>
                    @endforeach
                    <div class="w-100 p-2 text-center fixed-bottom" id="wrapper-btn">
                        <a href="" id="btn-ticket"><i class="fa-solid fa-ticket"> Beli Tiket</i></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>
        let selectedHours = null;
        let selectedSchedule = null;
        let lastClickedElement = null;

        function selectedHour(scheduleId, hourId, el) {
            // memindahkan data dari parameter ke var luar
            selectedHours = hourId;
            selectedSchedule = scheduleId;

            // memberikan styling warna ke kotak jam (element yang di klik)
            if (lastClickedElement) {
                // kalau ada jam sebelumnya yang dipilih, jam sebelumnya dikeambilkan ke tanpa warna
                lastClickedElement.style.background = "";
                lastClickedElement.style.color = "";
                lastClickedElement.style.borderColor = "";
            }
            // beri warna ke element yang baru diklik
            el.style.background = "#112646"; //warna biru
            el.style.color = "white";
            el.style.borderColor = "112646";
            // update lasClickedElement ke el baru
            lastClickedElement = el;

            let btnWrapper = document.querySelector("#wrapper-btn");
            let btnTicket = document.querySelector("#btn-ticket");
            // update href btn tiket
            btnWrapper.style.background = "#112646";
            btnTicket.style.color = "white";    
            btnWrapper.style.borderColor = "#112646";

            // set route
            let url = "{{ route('schedules.show_seats', ['scheduleId' => ':schedule', 'hourId' => ':hour']) }}"
            .replace(':schedule', scheduleId)
            .replace(':hour', hourId);
            // replace -> mengganti :schedule dan :hour menjadi data yang sebenarnya
            // isi href pada a beli tiket
            btnTicket.href = url;
        }
    </script>
@endpush
