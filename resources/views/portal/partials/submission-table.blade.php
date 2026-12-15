@php
    use App\Support\DateId;
    use App\Support\SubmissionProgress;

    // Pengajuan yang sudah Selesai (lihat App\Support\SubmissionCompletion)
    // $items dapat paginator (Daftar Pengajuan) atau collection biasa (dashboard)
    $rows = $items instanceof \Illuminate\Contracts\Pagination\Paginator ? $items->items() : $items;
    $completedIds = array_flip(\App\Support\SubmissionCompletion::completedIds(collect($rows)->pluck('id')));
    $progressMap = SubmissionProgress::forMany($rows);
    $viewerRole = auth()->user()->role;
@endphp


<div style="overflow:auto">
    <table data-col-filter>
        <thead>
            <tr>
                <th>Pengajuan</th>
                <th>Program Studi</th>
                <th>Periode</th>
                <th>Rencana Pelaksanaan</th>
                <th>Status Persetujuan</th>
                <th>Tugas Anda</th>
                <th>Praktisi</th>
                <th>Mitra</th>
                <th></th>
            </tr>
        </thead>

        <tbody>
            @forelse($items as $x)
                <tr>
                    {{-- Informasi pengajuan --}}
                    <td>
                        <strong>{{ $x->course_name }}</strong>
                        <br>
                        <small class="muted">
                            {{ $x->code }} · {{ $x->program_type }}
                        </small>
                    </td>

                    {{-- Program studi --}}
                    <td>
                        {{ $x->study_program }}
                    </td>

                    {{-- Periode akademik dan semester mahasiswa --}}
                    <td>
                        {{ \App\Models\AcademicPeriod::labels()[$x->academic_period_id ?? 0] ?? '—' }}
                        @if(!empty($x->class_semester))
                            <br>
                            <small class="muted">Semester {{ $x->class_semester }}</small>
                        @endif
                    </td>

                    {{-- Rencana pelaksanaan beserta hari --}}
                    <td>
                        @if(!empty($x->estimated_schedule))
                            @if(!empty($x->estimated_schedule_end) && $x->estimated_schedule_end !== $x->estimated_schedule)
                                {{ DateId::full($x->estimated_schedule) }}
                                <br>
                                <small class="muted">s.d. {{ DateId::full($x->estimated_schedule_end) }}</small>
                            @else
                                {{ DateId::full($x->estimated_schedule) }}
                            @endif
                        @else
                            <span class="muted">Belum ditentukan</span>
                        @endif
                    </td>

                    {{-- Status persetujuan --}}
                    <td>
                        @php
                            $statusLabels = [
                                'submitted' => 'Pending',
                                'under_review' => 'Under Review',
                                'revision_required' => 'Need Revision',
                                'approved' => 'Approved',
                                'rejected' => 'Rejected',
                            ];

                            $statusLabel = $statusLabels[$x->approval_status]
                                ?? str_replace('_', ' ', $x->approval_status);

                            $statusClass = $x->approval_status;

                            if (isset($completedIds[$x->id])) {
                                $statusLabel = 'Selesai';
                                $statusClass = 'completed';
                            }

                            $prog = $progressMap[$x->id] ?? null;
                        @endphp

                        <span class="badge badge--status badge--{{ $statusClass }}"
                              @if($statusClass === 'completed') title="Jadwal sudah lewat dan evaluasi praktisi serta dosen sudah lengkap" @endif>
                            {{ $statusLabel }}
                        </span>

                        @if($prog)
                            <br>
                            <small class="muted">{{ $prog['done'] }} dari {{ $prog['total'] }} langkah selesai</small>
                        @endif
                    </td>

                    {{-- Status tugas sesuai role yang sedang melihat --}}
                    <td>
                        @if($prog)
                            @php $task = SubmissionProgress::taskFor($viewerRole, $prog); @endphp

                            @if($task['state'] === 'done')
                                <span class="chip chip--done" title="{{ $task['hint'] }}">
                                    <x-icon name="check" :size="14" /> {{ $task['label'] }}
                                </span>
                            @elseif($task['state'] === 'wait')
                                <span class="chip chip--wait" title="{{ $task['hint'] }}">
                                    <x-icon name="clock" :size="14" /> {{ $task['label'] }}
                                </span>
                            @else
                                <span class="chip chip--idle" title="{{ $task['hint'] }}">
                                    <x-icon name="minus" :size="14" /> {{ $task['label'] }}
                                </span>
                            @endif

                            @if($task['hint'])
                                <br><small class="muted">{{ $task['hint'] }}</small>
                            @endif
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>

                    {{-- Status praktisi --}}
                    <td>
                        @if($x->practitioner_status === 'assigned')
                            <span class="chip chip--done">Sudah ditentukan</span>
                        @else
                            <span class="chip chip--wait">Belum ditentukan</span>
                        @endif
                    </td>

                    {{-- Status mitra --}}
                    <td>
                        @if($x->partner_status === 'assigned')
                            <span class="chip chip--done">Sudah ditentukan</span>
                        @else
                            <span class="chip chip--wait">Belum ditentukan</span>
                        @endif
                    </td>

                    {{-- Tombol detail --}}
                    <td>
                        <a
                            class="btn secondary"
                            href="{{ route('portal.submissions.show', $x->id) }}"
                        >
                            Detail
                        </a>
                    </td>
                </tr>

            @empty
                <tr>
                    <td colspan="9" class="muted">
                        Belum ada data.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
