<div style="overflow:auto">
    <table>
        <thead>
            <tr>
                <th>Pengajuan</th>
                <th>Program Studi</th>
                <th>Periode</th>
                <th>Approval</th>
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

                    {{-- Status approval --}}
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
                        @endphp

                        <span class="badge badge--status badge--{{ $x->approval_status }}">
                            {{ $statusLabel }}
                        </span>
                    </td>

                    {{-- Status praktisi --}}
                    <td>
                        {{ $x->practitioner_status }}
                    </td>

                    {{-- Status mitra --}}
                    <td>
                        {{ $x->partner_status }}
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
                    <td colspan="7" class="muted">
                        Belum ada data.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>