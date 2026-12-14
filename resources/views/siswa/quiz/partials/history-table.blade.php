<div class="table-scroll">
    <table class="data-table quiz-history-table min-w-[760px]">
        <thead>
            <tr>
                <th class="!py-3.5 !pl-6 text-left !text-xs !font-bold">Kuis &amp; Mapel</th>
                <th class="!py-3.5 text-left !text-xs !font-bold">Kelas &amp; Periode</th>
                <th class="!py-3.5 text-left !text-xs !font-bold">Waktu pengerjaan</th>
                <th class="!py-3.5 text-left !text-xs !font-bold">Status</th>
                <th class="!py-3.5 text-right !text-xs !font-bold">Nilai</th>
                <th class="!py-3.5 !pr-6 text-right !text-xs !font-bold">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach($attemptRows as $attempt)
                @php
                    $quiz = $attempt->quiz;
                    $historyStatus = $statusLabels[$attempt->status] ?? ['label' => ucfirst($attempt->status), 'class' => 'badge-slate'];
                    $historySemester = $quiz?->classSubject?->semester;
                    $historyPeriod = $historySemester
                        ? $historySemester->academicYear->name.' • '.$historySemester->name
                        : ($quiz?->schoolClass->academic_year ?? 'Periode lama');
                    $historyTime = $attempt->submitted_at ?? $attempt->started_at ?? $attempt->created_at;
                @endphp
                <tr class="transition hover:bg-slate-50/70">
                    <td class="!py-3.5 !pl-6">
                        <p class="quiz-title">{{ $quiz?->title ?? 'Kuis' }}</p>
                        <span class="quiz-subtitle">{{ $quiz?->subject?->name ?? 'Mata pelajaran' }}</span>
                    </td>
                    <td class="!py-3.5">
                        <p class="text-xs font-semibold text-slate-700">{{ $quiz?->schoolClass?->name ?? '—' }}</p>
                        <span class="quiz-subtitle">{{ $historyPeriod }}</span>
                    </td>
                    <td class="!py-3.5 quiz-time">
                        {{ $historyTime?->translatedFormat('d M Y, H:i') ?? '—' }}
                    </td>
                    <td class="!py-3.5">
                        <span class="badge {{ $historyStatus['class'] }} !text-[11px]">{{ $historyStatus['label'] }}</span>
                    </td>
                    <td class="!py-3.5 text-right text-xs font-semibold text-slate-700">
                        {{ $quiz?->show_result && $attempt->final_score !== null ? number_format((float) $attempt->final_score, 1, ',', '.') : '—' }}
                    </td>
                    <td class="!py-3.5 !pr-6 text-right">
                        <a href="{{ route('siswa.attempts.result', $attempt) }}" class="btn btn-secondary btn-xs">
                            {{ $quiz?->show_result ? 'Lihat hasil →' : 'Lihat status →' }}
                        </a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
