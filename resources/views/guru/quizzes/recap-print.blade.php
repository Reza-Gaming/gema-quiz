<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Laporan Nilai - {{ $quiz->title }}</title>
    <style nonce="{{ Vite::cspNonce() }}">
        :root {
            color-scheme: light;
            font-family: Arial, Helvetica, sans-serif;
            color: #172b24;
            background: #edf2ef;
            font-synthesis: none;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #edf2ef;
            color: #172b24;
            font-size: 12px;
            line-height: 1.45;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .toolbar {
            display: flex;
            justify-content: center;
            gap: 10px;
            padding: 18px;
        }

        .toolbar a, .toolbar button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 38px;
            padding: 0 16px;
            border: 1px solid #d5e0d9;
            border-radius: 8px;
            background: #fff;
            color: #315044;
            font: inherit;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .toolbar .primary {
            border-color: #17664e;
            background: #17664e;
            color: #fff;
        }

        .report {
            width: min(1120px, calc(100% - 32px));
            margin: 0 auto 32px;
            padding: 34px 38px;
            border: 1px solid #dce5df;
            background: #fff;
            box-shadow: 0 12px 35px rgb(23 43 36 / 8%);
        }

        .report-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid #17664e;
        }

        .eyebrow {
            margin: 0 0 5px;
            color: #17664e;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .16em;
            text-transform: uppercase;
        }

        h1 {
            margin: 0;
            color: #143e32;
            font-size: 26px;
            line-height: 1.2;
        }

        .quiz-title {
            margin: 7px 0 0;
            color: #43574e;
            font-size: 15px;
            font-weight: 700;
        }

        .report-date {
            min-width: 190px;
            color: #64746c;
            text-align: right;
            font-size: 10px;
        }

        .report-date strong {
            display: block;
            margin-bottom: 4px;
            color: #31483d;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            padding: 16px 0 18px;
            border-bottom: 1px solid #e5ebe7;
        }

        .meta-label {
            display: block;
            margin-bottom: 3px;
            color: #738178;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .meta-value {
            color: #263d32;
            font-weight: 700;
        }

        .section-title {
            margin: 0;
            color: #1c3e30;
            font-size: 14px;
            font-weight: 800;
        }

        .section-caption {
            margin: 3px 0 0;
            color: #738178;
            font-size: 10px;
        }

        .kpis {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin: 18px 0;
        }

        .kpi {
            min-height: 84px;
            padding: 13px 15px;
            border: 1px solid #dfe9e2;
            border-radius: 8px;
            background: #fbfdfb;
        }

        .kpi-label {
            color: #687970;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .kpi-value {
            display: block;
            margin-top: 5px;
            color: #17664e;
            font-size: 23px;
            font-weight: 800;
            line-height: 1.1;
        }

        .kpi-note {
            display: block;
            margin-top: 4px;
            color: #78867e;
            font-size: 9px;
        }

        .analysis-grid {
            display: grid;
            grid-template-columns: 1.1fr .9fr;
            gap: 18px;
            margin: 18px 0 22px;
        }

        .analysis-card {
            min-width: 0;
            padding: 16px;
            border: 1px solid #e1e8e3;
            border-radius: 8px;
        }

        .distribution-list {
            display: grid;
            gap: 11px;
            margin-top: 15px;
        }

        .distribution-row {
            display: grid;
            grid-template-columns: 60px 1fr 30px;
            align-items: center;
            gap: 9px;
            color: #52635a;
            font-size: 10px;
        }

        .bar-track {
            height: 9px;
            overflow: hidden;
            border-radius: 99px;
            background: #edf1ee;
        }

        .bar-fill {
            display: block;
            width: 100%;
            height: 100%;
        }

        .section-caption-spaced {
            margin-top: 12px;
        }

        .empty-state {
            padding: 24px;
            text-align: center;
        }

        .distribution-count {
            color: #31483d;
            font-weight: 800;
            text-align: right;
        }

        .trend-list {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 7px;
            margin-top: 15px;
        }

        .trend-item {
            min-width: 0;
            padding: 10px 7px;
            border: 1px solid #e4ebe6;
            border-radius: 7px;
            text-align: center;
        }

        .trend-item.current {
            border-color: #a8c9ae;
            background: #f0f7f1;
        }

        .trend-name {
            display: block;
            overflow: hidden;
            color: #718078;
            font-size: 8px;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .trend-score {
            display: block;
            margin-top: 5px;
            color: #17664e;
            font-size: 15px;
            font-weight: 800;
        }

        .component-summary {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 12px;
        }

        .component-pill {
            padding: 5px 9px;
            border-radius: 5px;
            background: #f1f5f2;
            color: #40564a;
            font-size: 9px;
            font-weight: 700;
        }

        .table-section {
            break-before: page;
            page-break-before: always;
        }

        .table-heading {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 10px;
        }

        .table-note {
            color: #748178;
            font-size: 9px;
            text-align: right;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        thead { display: table-header-group; }

        th {
            padding: 9px 8px;
            border-top: 1px solid #17664e;
            border-bottom: 1px solid #17664e;
            background: #edf4ef;
            color: #294638;
            font-size: 9px;
            font-weight: 800;
            text-align: left;
            text-transform: uppercase;
            letter-spacing: .04em;
        }

        td {
            padding: 8px;
            border-bottom: 1px solid #e4eae6;
            color: #35483e;
            font-size: 9px;
            vertical-align: middle;
            overflow-wrap: anywhere;
        }

        tbody tr:nth-child(even) { background: #fafcfb; }
        tbody tr { break-inside: avoid; page-break-inside: avoid; }

        .col-no { width: 34px; }
        .col-name { width: 21%; }
        .col-nis { width: 11%; }
        .col-score { width: 10%; text-align: center; }
        .col-final { width: 12%; text-align: center; }
        .col-result { width: 14%; }
        .col-status { width: 14%; }
        .numeric { text-align: center; white-space: nowrap; }
        .student-name { color: #203a2e; font-weight: 700; }
        .nis { color: #728078; font-family: Consolas, monospace; }
        .final-score { color: #17664e; font-size: 11px; font-weight: 800; }
        .tag { display: inline-block; padding: 3px 7px; border-radius: 99px; font-size: 8px; font-weight: 800; white-space: nowrap; }
        .tag-pass { background: #e6f3e8; color: #17664e; }
        .tag-followup { background: #fff3df; color: #9a5b08; }
        .tag-pending { background: #edf2f7; color: #526579; }
        .tag-status { color: #52635a; }

        .report-footer {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            margin-top: 14px;
            padding-top: 9px;
            border-top: 1px solid #e4eae6;
            color: #829087;
            font-size: 8px;
        }

        @page {
            size: A4 landscape;
            margin: 12mm;
        }

        @media (max-width: 720px) {
            .report { width: 100%; margin: 0; padding: 22px 16px; }
            .report-header { flex-direction: column; }
            .report-date { text-align: left; }
            .meta-grid, .kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .analysis-grid { grid-template-columns: 1fr; }
            .table-section { overflow-x: auto; }
            table { min-width: 780px; }
        }

        @media print {
            body { background: #fff; font-size: 10px; }
            .toolbar { display: none !important; }
            .report {
                width: auto;
                max-width: none;
                margin: 0;
                padding: 0;
                border: 0;
                box-shadow: none;
            }
            .report-header, .meta-grid, .kpis, .analysis-grid, .analysis-card, .table-heading {
                break-inside: avoid;
                page-break-inside: avoid;
            }
            .table-section { overflow: visible; }
            table { min-width: 0; }
            .report-footer { break-inside: avoid; }
        }
    </style>
</head>
<body>
    @php
        $rangeColors = [
            '0–59' => 'rgb(247, 251, 36)',
            '60–74' => 'rgb(194, 245, 11)',
            '75–84' => '#10b981',
            '85–100' => '#17664e',
        ];
    @endphp

    <div class="toolbar" aria-label="Aksi laporan">
        <a href="{{ route('guru.quizzes.recap', $quiz) }}">Kembali ke statistik</a>
        <button type="button" class="primary" data-print>Cetak / Simpan PDF</button>
    </div>

    <main class="report">
        <div class="report-header">
            <div>
                <p class="eyebrow">Laporan akademik • SMKS GEMA BANGSA</p>
                <h1>Statistik Hasil Penilaian</h1>
                <p class="quiz-title">{{ $quiz->title }}</p>
            </div>
            <div class="report-date">
                <strong>Dokumen laporan</strong>
                <span>Diterbitkan {{ now()->translatedFormat('d F Y, H:i') }}</span><br>
                <span>GemaQuiz • Statistik kelas</span><br>
                <span>{{ $includeUnattempted ? 'Termasuk siswa yang belum ujian (dihitung 0)' : 'Hanya siswa yang sudah ujian' }}</span>
            </div>
        </div>

        <section class="meta-grid" aria-label="Informasi ujian">
            <div><span class="meta-label">Kelas</span><span class="meta-value">{{ $quiz->schoolClass->name }}</span></div>
            <div><span class="meta-label">Mata pelajaran</span><span class="meta-value">{{ $quiz->subject->name }}</span></div>
            <div><span class="meta-label">Tahun ajaran • Semester</span><span class="meta-value">{{ $periodLabel }}</span></div>
            <div><span class="meta-label">Waktu pelaksanaan</span><span class="meta-value">{{ $quiz->start_time?->translatedFormat('d M Y, H:i') ?? 'Jadwal belum tersedia' }}</span></div>
            <div><span class="meta-label">Komposisi nilai • KKM</span><span class="meta-value">PG {{ $quiz->weight_mc }}% • Esai {{ $quiz->weight_essay }}% • {{ $kkm }}</span></div>
        </section>

        <section class="kpis" aria-label="Ringkasan nilai">
            <div class="kpi">
                <span class="kpi-label">Rata-rata kelas</span>
                <strong class="kpi-value">{{ $averageFinal !== null ? number_format($averageFinal, 1, ',', '.') : '—' }}</strong>
                <span class="kpi-note">{{ $includeUnattempted ? $classStudentCount . ' siswa kelas, nilai belum ada dihitung 0' : $statStudentCount . ' siswa sudah ujian, ' . $unscoredCount . ' belum dihitung' }}</span>
            </div>
            <div class="kpi">
                <span class="kpi-label">Nilai tertinggi</span>
                <strong class="kpi-value">{{ $maxFinal !== null ? number_format($maxFinal, 1, ',', '.') : '—' }}</strong>
                <span class="kpi-note">Nilai akhir terbaik</span>
            </div>
            <div class="kpi">
                <span class="kpi-label">Nilai terendah</span>
                <strong class="kpi-value">{{ $minFinal !== null ? number_format($minFinal, 1, ',', '.') : '—' }}</strong>
                <span class="kpi-note">Nilai akhir terendah</span>
            </div>
            <div class="kpi">
                <span class="kpi-label">Ketuntasan</span>
                <strong class="kpi-value">{{ $passRate !== null ? number_format($passRate, 1, ',', '.') . '%' : '—' }}</strong>
                <span class="kpi-note">{{ $passedCount }} dari {{ $includeUnattempted ? $classStudentCount . ' siswa kelas' : $statStudentCount . ' siswa yang sudah ujian' }} • KKM {{ $kkm }}</span>
            </div>
        </section>

        <section class="analysis-grid" aria-label="Analisis hasil">
            <div class="analysis-card">
                <h2 class="section-title">Sebaran nilai akhir</h2>
                <p class="section-caption">Jumlah peserta pada setiap rentang nilai.</p>
                <div class="distribution-list">
                    @foreach($scoreDistribution as $range => $count)
                        @php $barWidth = $statStudentCount > 0 ? ($count / $statStudentCount) * 100 : 0; @endphp
                        <div class="distribution-row">
                            <span>{{ $range }}</span>
                            <div class="bar-track">
                                <svg class="bar-fill" viewBox="0 0 100 9" preserveAspectRatio="none" aria-hidden="true">
                                    <rect width="{{ $barWidth }}" height="9" fill="{{ $rangeColors[$range] ?? '#17664e' }}" />
                                </svg>
                            </div>
                            <strong class="distribution-count">{{ $count }}</strong>
                        </div>
                    @endforeach
                </div>
                <div class="component-summary">
                    <span class="component-pill">Rata-rata PG: {{ $averageMcScore !== null ? number_format($averageMcScore, 1, ',', '.') : '—' }}</span>
                    <span class="component-pill">Rata-rata esai: {{ $averageEssayScore !== null ? number_format($averageEssayScore, 1, ',', '.') : '—' }}</span>
                </div>
            </div>

            <div class="analysis-card">
                <h2 class="section-title">Tren rata-rata kelas</h2>
                <p class="section-caption">Perbandingan rata-rata hingga lima kuis terakhir pada kelas dan mata pelajaran yang sama.</p>
                <div class="trend-list">
                    @foreach($trendData as $index => $trend)
                        <div class="trend-item {{ $trend['is_current'] ? 'current' : '' }}" title="{{ $trend['title'] }}">
                            <span class="trend-name">{{ $trend['title'] }}</span>
                            <strong class="trend-score">{{ $trend['avg'] !== null ? number_format($trend['avg'], 1, ',', '.') : '—' }}</strong>
                        </div>
                    @endforeach
                </div>
                <p class="section-caption section-caption-spaced">
                    {{ $diffFromPrev !== null ? 'Perubahan dari kuis sebelumnya: ' . ($diffFromPrev >= 0 ? '+' : '') . number_format($diffFromPrev, 1, ',', '.') . ' poin.' : 'Belum tersedia data pembanding dari kuis sebelumnya.' }}
                </p>
            </div>
        </section>

        <section class="table-section">
            <div class="table-heading">
                <div>
                    <h2 class="section-title">Rincian nilai peserta</h2>
                    <p class="section-caption">{{ $includeUnattempted ? 'Daftar seluruh siswa kelas ' . $quiz->schoolClass->name : 'Daftar siswa yang sudah mengerjakan kuis ini' }}. Nilai akhir dihitung setelah seluruh penilaian esai selesai.</p>
                </div>
                <span class="table-note">{{ $tableStudents->count() }} {{ $includeUnattempted ? 'peserta terdaftar' : 'peserta sudah ujian' }} • {{ $completedCount }} nilai selesai • {{ $includeUnattempted ? 'semua dihitung' : 'belum ujian tidak dihitung' }}</span>
            </div>

            <table>
                <thead>
                    <tr>
                        <th class="col-no">No.</th>
                        <th class="col-name">Nama siswa</th>
                        <th class="col-nis">NIS</th>
                        <th class="col-score">Pilihan ganda</th>
                        <th class="col-score">Esai</th>
                        <th class="col-final">Nilai akhir</th>
                        <th class="col-result">Ketuntasan</th>
                        <th class="col-status">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tableStudents as $student)
                        @php $attempt = $attempts->get($student->id); @endphp
                        <tr class="@include('partials.remedial-row-class', ['attempt' => $attempt])">
                            <td>{{ $loop->iteration }}</td>
                            <td class="student-name">
                                {{ $student->name }}
                                @if($attempt?->isRemedial())
                                    <div class="tag tag-status mt-1">
                                        {{ $attempt->remedialCode?->typeLabel ?? 'Remedial / Susulan' }}
                                    </div>
                                @endif
                            </td>
                            <td class="nis">{{ $student->nis ?: '—' }}</td>
                            <td class="numeric">{{ $attempt?->mc_score !== null ? number_format($attempt->mc_score, 1, ',', '.') . ' / ' . $quiz->weight_mc : '—' }}</td>
                            <td class="numeric">{{ $attempt?->essay_score !== null ? number_format($attempt->essay_score, 1, ',', '.') . ' / ' . $quiz->weight_essay : '—' }}</td>
                            <td class="numeric final-score">{{ $attempt?->final_score !== null ? number_format($attempt->final_score, 1, ',', '.') : '—' }}</td>
                            <td>
                                @if($attempt?->final_score !== null)
                                    @if((float) $attempt->final_score >= $kkm)
                                        <span class="tag tag-pass">Tuntas</span>
                                    @else
                                        <span class="tag tag-followup">Perlu tindak lanjut</span>
                                    @endif
                                @else
                                    <span class="tag tag-pending">Belum tersedia</span>
                                @endif
                            </td>
                            <td>
                                @if(!$attempt)
                                    <span class="tag tag-status">Belum mulai</span>
                                @elseif($attempt->status === 'completed')
                                    <span class="tag tag-pass">Selesai</span>
                                @elseif($attempt->status === 'grading_pending')
                                    <span class="tag tag-pending">Menunggu penilaian</span>
                                @elseif($attempt->status === 'in_progress')
                                    <span class="tag tag-pending">Mengerjakan</span>
                                @else
                                    <span class="tag tag-status">Dikumpulkan</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-state">{{ $includeUnattempted ? 'Belum ada siswa yang terdaftar di kelas ini.' : 'Belum ada siswa yang sudah mengerjakan kuis ini.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <div class="report-footer">
            <span>Dokumen dibuat otomatis oleh GemaQuiz • SMKS GEMA BANGSA</span>
            <span>Nilai akhir dihitung berdasarkan bobot PG dan esai pada kuis ini.</span>
        </div>
    </main>

    <script nonce="{{ Vite::cspNonce() }}">
        document.querySelector('[data-print]')?.addEventListener('click', function () {
            window.print();
        });

        window.addEventListener('load', function () {
            window.setTimeout(function () {
                window.print();
            }, 350);
        });
    </script>
</body>
</html>
