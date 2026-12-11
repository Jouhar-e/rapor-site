@extends('pdf.rapot.master')

@section('content')

    <style>
        /* ==========================================
                   HEADER RAPOR
                ========================================== */

        .header {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8mm;
        }

        .header td {
            border: none;
            vertical-align: top;
        }

        .header-left {
            width: 67%;
            padding-right: 6mm;
        }

        .header-right {
            width: 33%;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table td {
            border: none;
            padding: 2px 0;
            font-size: 10pt;
            vertical-align: top;
        }

        .header-table .label {
            width: 40mm;
        }

        .header-right .label {
            width: 29mm;
            white-space: nowrap;
        }

        .header-table .colon {
            width: 4mm;
            text-align: center;
        }

        .header-right .colon {
            width: 3mm;
        }

        .header-table .value {
            width: auto;
        }

        .header-right .value {
            white-space: nowrap;
        }

        .section-title {
            font-size: 11pt;
            font-weight: bold;
            margin: 5mm 0 3mm;
        }

        /* ==========================================
                   TABEL NILAI
                ========================================== */

        .nilai {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }

        .nilai th,
        .nilai td {
            border: 1px solid #000;
            padding: 5px;
            vertical-align: top;
        }

        .nilai .no {
            width: 8mm;
        }

        .nilai td.no {
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
        }

        .nilai .mapel {
            width: 70mm;
        }

        .nilai td.mapel {
            vertical-align: middle;
            text-align: left;
        }

        .nilai .nilai-akhir {
            width: 20mm;
        }

        .nilai td.nilai-akhir {
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
            font-size: 11pt;
        }

        .nilai .deskripsi {
            width: auto;
        }

        .group-title td {
            font-weight: bold;
            background: #f5f5f5;
            text-align: left;
        }

        /* ==========================================
                   EKSTRAKURIKULER
                ========================================== */

        .ekskul-title {
            margin-top: 8mm;
            margin-bottom: 3mm;
            font-size: 11pt;
            font-weight: bold;
        }

        .ekskul {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }

        .ekskul th,
        .ekskul td {
            border: 1px solid #000;
            padding: 5px;
            vertical-align: top;
        }

        .ekskul .no {
            width: 8mm;
        }

        .ekskul td.no {
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
        }

        .ekskul .nama {
            width: 70mm;
        }

        .ekskul td.nama {
            vertical-align: middle;
        }

        .ekskul .predikat {
            width: 22mm;
        }

        .ekskul td.predikat {
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
            font-size: 11pt;
        }

        .ekskul .keterangan {
            width: auto;
        }

        /* ==========================================
                   ABSENSI
                ========================================== */

        .absensi-title {
            margin-top: 8mm;
            margin-bottom: 3mm;
            font-size: 11pt;
            font-weight: bold;
        }

        .absensi {
            width: 85mm;
            border-collapse: collapse;
            font-size: 9pt;
        }

        .absensi th,
        .absensi td {
            border: 1px solid #000;
            padding: 5px;
        }

        .absensi .label {
            width: 60mm;
        }

        .absensi .jumlah {
            width: 25mm;
        }

        .absensi td.jumlah {
            text-align: center;
        }

        .nilai th,
        .ekskul th,
        .absensi th {
            font-size: 10pt;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            padding: 6px 8px;
            line-height: 1.3;
        }

        /* ==========================================
                   CATATAN WALI KELAS
                ========================================== */

        .catatan-title {
            margin-top: 8mm;
            margin-bottom: 3mm;
            font-size: 11pt;
            font-weight: bold;
        }

        .catatan-box {
            width: 100%;
            box-sizing: border-box;
            min-height: 27mm;
            border: 1px solid #000;
            padding: 5mm;
            font-size: 10pt;
            line-height: 1.5;
            text-align: justify;
        }

        /* ==========================================
                   TANDA TANGAN
                ========================================== */

        .signature {
            width: 100%;
            table-layout: fixed;
            margin-top: 12mm;
            border-collapse: collapse;
        }

        .signature td {
            padding: 0;
            border: none;
            vertical-align: top;
            font-size: 10pt;
        }

        .signature td.parent {
            width: 30%;
            text-align: left;
        }

        .signature td.headmaster {
            width: 35%;
            text-align: center;
        }

        .signature td.homeroom {
            width: 35%;
            text-align: right;
        }

        .signature-block {
            display: inline-block;
            text-align: left;
            vertical-align: top;
        }

        .signature-title {
            line-height: 1.35;
        }

        .signature-space {
            height: 25mm;
        }

        .signature-name {
            display: inline-block;
            white-space: nowrap;
            font-size: 10pt;
            font-weight: bold;
            text-decoration: underline;
        }

        .signature-name--long {
            font-size: 9.5pt;
        }

        .signature-name--xlong {
            font-size: 8.5pt;
        }

        .signature-nip {
            display: block;
            margin-top: 2px;
            font-size: 9pt;
            text-align: left;
        }

        /* ==========================================
                   SERAGAMKAN HEADER KOLOM (TH)
                ========================================== */

        .nilai th,
        .ekskul th,
        .absensi th {
            font-size: 9.5pt !important;
            font-weight: bold !important;
            text-align: center !important;
            vertical-align: middle !important;
            padding: 6px 5px !important;
            line-height: 1.3 !important;
        }
    </style>

    <div class="page">

        <table class="header">

            <tr>

                <td class="header-left">

                    <table class="header-table">

                        <tr>
                            <td class="label">Nama Satuan Pendidikan</td>
                            <td class="colon">:</td>
                            <td class="value"><strong>{{ strtoupper($school->name) }}</strong></td>
                        </tr>

                        <tr>
                            <td class="label">Alamat</td>
                            <td class="colon">:</td>
                            <td class="value">{{ $school->address }}, Kec. {{ $school->district }}, Kab.
                                {{ $school->city }}</td>
                        </tr>

                        <tr>
                            <td class="label">Nama Peserta Didik</td>
                            <td class="colon">:</td>
                            <td class="value"><strong>{{ strtoupper($learner->name) }}</strong></td>
                        </tr>

                        <tr>
                            <td class="label">Nomor Induk / NISN</td>
                            <td class="colon">:</td>
                            <td class="value">{{ $learner->nis }} / {{ $learner->nisn }}</td>
                        </tr>

                    </table>

                </td>

                <td class="header-right">

                    <table class="header-table">

                        <tr>
                            <td class="label">Kelas</td>
                            <td class="colon">:</td>
                            <td class="value">{{ $class?->name ?? '-' }}</td>
                        </tr>

                        <tr>
                            <td class="label">Semester</td>
                            <td class="colon">:</td>
                            <td class="value">{{ $semester->name }}</td>
                        </tr>

                        <tr>
                            <td class="label">Fase</td>
                            <td class="colon">:</td>
                            <td class="value">{{ $phaseName }}</td>
                        </tr>

                        <tr>
                            <td class="label">Tahun Pelajaran</td>
                            <td class="colon">:</td>
                            <td class="value">{{ $academicYear->name }}</td>
                        </tr>

                    </table>

                </td>

            </tr>

        </table>

        <div class="section-title">
            A. Nilai Akademik
        </div>

        {{-- ===========================
        TABEL NILAI
    =========================== --}}

        <table class="nilai">

            <thead>

                <tr>

                    <th class="no">
                        No
                    </th>

                    <th class="mapel">
                        Mata Pelajaran/Muatan Pemberdayaan dan Keterampilan
                    </th>

                    <th class="nilai-akhir">
                        Nilai
                    </th>

                    <th class="deskripsi">
                        Capaian Kompetensi
                    </th>

                </tr>

            </thead>

            <tbody>

                @php
                    $no = 1;
                @endphp

                @forelse($groupedGrades as $groupName => $grades)
                    @if ($groupName !== '_ungrouped')
                        <tr class="group-title">

                            <td colspan="4">

                                {{ $groupName }}

                            </td>

                        </tr>
                    @endif

                    @foreach ($grades as $grade)
                        <tr>

                            <td class="no">

                                {{ $no++ }}

                            </td>

                            <td class="mapel">

                                {{ $grade->subject?->name }}

                            </td>

                            <td class="nilai-akhir">

                                {{ $grade->final_score !== null ? number_format($grade->final_score, 0) : '-' }}

                            </td>

                            <td>

                                {{ $grade->competency_description ?: '-' }}

                            </td>

                        </tr>
                    @endforeach

                @empty

                    <tr>

                        <td colspan="4" style="text-align:center">

                            Belum ada data nilai

                        </td>

                    </tr>
                @endforelse

            </tbody>

        </table>

        {{-- ==========================================
        B. EKSTRAKURIKULER
    ========================================== --}}
        <div class="ekskul-title" style="page-break-before: always;">

            B. Ekstrakurikuler

        </div>

        <table class="ekskul">

            <thead>

                <tr>

                    <th class="no">
                        No
                    </th>

                    <th class="nama">
                        Kegiatan Ekstrakurikuler
                    </th>

                    <th class="predikat">
                        Predikat
                    </th>

                    <th class="keterangan">
                        Keterangan
                    </th>

                </tr>

            </thead>

            <tbody>

                @forelse($extracurriculars as $ekskul)
                    <tr>

                        <td class="no">

                            {{ $loop->iteration }}

                        </td>

                        <td class="nama">

                            {{ $ekskul->extracurricular?->name ?? '-' }}

                        </td>

                        <td class="predikat">

                            {{ $ekskul->predicate ?? '-' }}

                        </td>

                        <td>

                            {{ $ekskul->description ?? '-' }}

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="4" style="text-align:center">

                            Tidak ada data ekstrakurikuler

                        </td>

                    </tr>
                @endforelse

            </tbody>

        </table>

        {{-- ==========================================
     C. KETIDAKHADIRAN
========================================== --}}

        <div class="absensi-title">

            C. Ketidakhadiran

        </div>

        <table class="absensi">

            <thead>

                <tr>

                    <th class="label">
                        Keterangan
                    </th>

                    <th class="jumlah">
                        Hari
                    </th>

                </tr>

            </thead>

            <tbody>

                <tr>

                    <td>Sakit</td>

                    <td class="jumlah">

                        {{ $attendance?->total_sick ?? 0 }}

                    </td>

                </tr>

                <tr>

                    <td>Izin</td>

                    <td class="jumlah">

                        {{ $attendance?->total_permission ?? 0 }}

                    </td>

                </tr>

                <tr>

                    <td>Tanpa Keterangan</td>

                    <td class="jumlah">

                        {{ $attendance?->total_absent ?? 0 }}

                    </td>

                </tr>

            </tbody>

        </table>

        {{-- ==========================================
        D. CATATAN WALI KELAS
    ========================================== --}}

        <div class="catatan-title">

            D. Catatan Wali Kelas

        </div>

        <div class="catatan-box">

            @if (!empty($homeroomNote?->note))
                {{ $homeroomNote->note }}
            @else
                &nbsp;
            @endif

        </div>

        {{-- ==========================================
     TANDA TANGAN
========================================== --}}

        @php
            $headmasterName = (string) ($school->headmaster_name ?? '');
            $homeroomName = (string) ($homeroomTeacher?->user?->name ?? '-');

            $signatureNameClass = static function (string $name): string {
                $length = mb_strlen(trim($name));

                return match (true) {
                    $length > 36 => 'signature-name signature-name--xlong',
                    $length > 28 => 'signature-name signature-name--long',
                    default => 'signature-name',
                };
            };
        @endphp

        <table class="signature">

            <tr>

                <td class="parent">
                    <div class="signature-block" style="display: inline-block; text-align: left;">
                        <div class="signature-title">
                            Mengetahui,
                            <br>
                            Orang Tua / Wali
                        </div>

                        <div class="signature-space"></div>

                        <span class="signature-name">
                            (................................)
                        </span>
                    </div>
                </td>

                <td class="headmaster">
                    <div class="signature-block" style="display: inline-block; text-align: left;">
                        <div class="signature-title">
                            &nbsp;
                            <br>
                            Kepala {{ $school->name }}
                        </div>

                        <div class="signature-space"></div>

                        <div class="{{ $signatureNameClass($headmasterName) }}">
                            {{ $headmasterName }}
                        </div>

                        <div class="signature-nip">
                            NIP : {{ $school->headmaster_nip ?: '-' }}
                        </div>
                    </div>
                </td>

                <td class="homeroom">
                    <div class="signature-block" style="display: inline-block; text-align: left;">
                        <div class="signature-title">
                            {{ $school->city }},
                            {{ \Carbon\Carbon::parse($printDate)->translatedFormat('d F Y') }}
                            <br>
                            Wali Kelas
                        </div>

                        <div class="signature-space"></div>

                        <div class="{{ $signatureNameClass($homeroomName) }}">
                            {{ $homeroomName }}
                        </div>

                        <div class="signature-nip">
                            NIP : {{ $homeroomTeacherNip ?: '-' }}
                        </div>
                    </div>
                </td>

            </tr>

        </table>

    </div>

@endsection
