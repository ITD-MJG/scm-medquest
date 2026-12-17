<div class="text-center mb-3">
        <div class="row align-items-center">
            <div class="col-5">
                <div class="row align-items-center">
                    <div class="col-4">
                        <img src="{{ public_path('assets/img/logo-black.png') }}" style="width: 120px;">
                    </div>
                    <div class="col-8 text-center">
                        <p class="mb-0" style="font-size: 12px; font-weight: bold;">PT. MITRA JAYA GEMILANG</p>
                        <p class="mb-0" style="font-size: 10px;">Jl. Kelapa Puan Timur Blok NB 2 No. 10-11</p>
                        <p class="mb-0" style="font-size: 10px;">Jakarta Utara 14250, Indonesia</p>
                        <p class="mb-0" style="font-size: 10px;">Telp : +62 21 453 2658</p>
                    </div>
                </div>
            </div>
            <div class="col-4">
                <p class="mb-0" style="font-size: 14px; font-weight: bold; font-style: italic;">TEMPERATURE AND HUMIDITY</p>
                <p class="mb-0" style="font-size: 14px; font-weight: bold; font-style: italic;">RECORD (FORM-003)</p>
            </div>
            <div class="col-3">
                <div class="row align-items-center text-start">
                    <div class="col-6 pe-0">
                        <p class="mb-0" style="font-size: 11px;">Document No.</p>
                        <p class="mb-0" style="font-size: 11px;">Effective Date</p>
                        <p class="mb-0" style="font-size: 11px;">Revision No.</p>
                    </div>
                    <div class="col-6 ps-0">
                        <p class="mb-0" style="font-size: 11px;">:&ensp;MJG-FOR-SCM.02-002-01</p>
                        <p class="mb-0" style="font-size: 11px;">:&ensp;12 JUN 2023</p>
                        <p class="mb-0" style="font-size: 11px;">:&ensp;10</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-2">
        <div class="col-6">
            <div class="row">
                <div class="col-3 pe-0">
                    <p class="mb-0" style="font-size: 11px;">Date / Month</p>
                    <p class="mb-0" style="font-size: 11px;">Location</p>
                </div>
                <div class="col-9 ps-0">
                    <p class="mb-0" style="font-size: 11px;">:&ensp;{{ $month }} {{ $year }}</p>
                    <p class="mb-0" style="font-size: 11px;">:&ensp;{{ $room->location->name ?? '-' }}</p>
                </div>
            </div>
        </div>
        <div class="col-6">
            <p class="mb-0" style="font-size: 11px; font-weight: bold; font-style: italic;">Range for Temperature and Humidity:</p>
            <div class="row">
                <div class="col-4 pe-0">
                    <p class="mb-0" style="font-size: 11px;">a.&ensp;Cold room</p>
                    <p class="mb-0" style="font-size: 11px;">b.&ensp;Cool room</p>
                    <p class="mb-0" style="font-size: 11px;">c.&ensp;Ambient room</p>
                    <p class="mb-0" style="font-size: 11px;">d.&ensp;Humidity (RH)</p>
                </div>
                <div class="col-8">
                    <p class="mb-0" style="font-size: 11px;">:&emsp;2°C to 8°C</p>
                    <p class="mb-0" style="font-size: 11px;">:&emsp;8°C to 15°C</p>
                    <p class="mb-0" style="font-size: 11px;">:&emsp;15°C to 30°C</p>
                    <p class="mb-0" style="font-size: 11px;">:&emsp;30% to 90%</p>
                </div>
            </div>
            <p class="mb-0" style="font-size: 10px;">
                *) If any deviation of temperature and humidity, please inform to Quality Assurance Dept and make a deviation report.
                <br>
                <span style="font-style: italic;">
                    (Bila terjadi penyimpangan terhadap suhu dan kelembaban, harap segera memberitahu Dept. Jaminan Mutu dan membuat laporan penyimpangan)
                </span>
            </p>
            <p class="mb-0" style="font-size: 10px;">
                **) If any deviation of temperature and humidity, please write "DR".
                <br>
                <span style="font-style: italic;">
                    (Bila terjadi penyimpangan terhadap suhu dan kelembaban, tulis "DR")
                </span>
            </p>
            <p class="mb-0" style="font-size: 10px;">
                ***) Initial name and date.
                <br>
                <span style="font-style: italic;">
                    (Inisial nama dan tanggal)
                </span>
            </p>
        </div>
    </div>
