{{-- Progress pengajuan: 5 langkah. Dipakai di detail pengajuan untuk semua role. --}}
@php
    $pSteps = $progress['steps'];
    $viewerRole = auth()->user()->role;
    $myTask = \App\Support\SubmissionProgress::taskFor($viewerRole, $progress);
    $pWaiting = collect($pSteps)->filter(fn ($st) => in_array($st['state'], ['waiting', 'revision', 'rejected'], true));
@endphp

<section class="panel pstep-wrap" aria-label="Progress pengajuan">
    <div class="pstep-head">
        <h3 style="margin:0">Progress pengajuan</h3>
        <small class="muted">{{ $progress['done'] }} dari {{ $progress['total'] }} langkah selesai</small>
    </div>

    {{-- Status tugas sesuai role yang sedang melihat --}}
    <div style="margin:4px 0 10px">
        @if($myTask['state'] === 'done')
            <span class="chip chip--done"><x-icon name="check" :size="14" /> {{ $myTask['label'] }}</span>
        @elseif($myTask['state'] === 'wait')
            <span class="chip chip--wait"><x-icon name="clock" :size="14" /> {{ $myTask['label'] }}</span>
        @else
            <span class="chip chip--idle"><x-icon name="minus" :size="14" /> {{ $myTask['label'] }}</span>
        @endif

        @if($myTask['hint'])
            <small class="muted" style="margin-left:6px">{{ $myTask['hint'] }}</small>
        @endif
    </div>

    <ol class="pstep">
        @foreach($pSteps as $i => $st)
            <li class="pstep-item is-{{ $st['state'] }}" title="{{ $st['desc'] }}">
                <span class="pstep-dot" aria-hidden="true">
                    @if($st['state'] === 'done')
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                    @elseif($st['state'] === 'revision')
                        !
                    @elseif($st['state'] === 'rejected')
                        ×
                    @else
                        {{ $i + 1 }}
                    @endif
                </span>
                <strong class="pstep-title">{{ $st['title'] }}</strong>
                <span class="pstep-desc">{{ $st['desc'] }}</span>

                @if(in_array($viewerRole, $st['owners'] ?? [], true))
                    <span class="chip {{ $st['state'] === 'done' ? 'chip--done' : 'chip--wait' }}" style="margin-top:4px">
                        Tugas Anda{{ $st['state'] === 'done' ? ': selesai' : '' }}
                    </span>
                @endif
            </li>
        @endforeach
    </ol>

    @if($pWaiting->isNotEmpty())
        <div class="pstep-wait">
            <strong>Tahapan yang masih menunggu penyelesaian</strong>
            <ul>
                @foreach($pWaiting as $st)
                    <li>{{ $st['desc'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</section>

<style>
    .pstep-wrap { padding: 22px 22px 18px; }
    .pstep-head { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 8px; }
    .pstep { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: repeat(5, 1fr); }
    .pstep-item {
        position: relative; text-align: center; padding: 16px 10px 16px;
        border: 1px solid transparent; border-radius: 20px; transition: background .2s, border-color .2s;
        display: flex; flex-direction: column; align-items: center; gap: 4px;
    }
    .pstep-item:hover { background: #f7faf7; border-color: var(--line, #d9e0d9); }
    .pstep-dot {
        width: 38px; height: 38px; border-radius: 50%; display: grid; place-items: center;
        font-weight: 700; font-size: 15px; background: #fff; color: #8a978f;
        border: 2px solid #cfd8d1; position: relative; z-index: 1; margin-bottom: 8px;
    }
    /* garis penghubung ke langkah berikutnya */
    .pstep-item:not(:last-child)::after {
        content: ""; position: absolute; top: 34px; left: calc(50% + 26px); width: calc(100% - 52px);
        height: 3px; border-radius: 3px; background: #dfe6e0;
    }
    .pstep-item.is-done:not(:last-child)::after { background: var(--primary, #166534); }
    .pstep-title { font-size: 15px; color: var(--text, #181d18); }
    .pstep-desc { font-size: 13px; color: var(--text-muted, #56625a); line-height: 1.35; }

    .pstep-item.is-done .pstep-dot { background: var(--primary, #166534); border-color: var(--primary, #166534); color: #fff; }
    .pstep-item.is-waiting .pstep-dot { border-color: var(--accent, #f97316); color: var(--accent-dark, #c2410c); box-shadow: 0 0 0 6px var(--accent-light, #ffedd5); }
    .pstep-item.is-revision .pstep-dot,
    .pstep-item.is-rejected .pstep-dot { border-color: #b42318; color: #b42318; box-shadow: 0 0 0 6px #fdecea; }
    .pstep-item.is-locked .pstep-title,
    .pstep-item.is-locked .pstep-desc { opacity: .6; }

    .pstep-wait { margin-top: 10px; padding: 12px 16px; border-radius: 14px; background: var(--accent-light, #ffedd5); color: #7c2d12; }
    .pstep-wait ul { margin: 6px 0 0; padding-left: 18px; }

    @media (max-width: 760px) {
        .pstep { grid-template-columns: 1fr; }
        .pstep-item { flex-direction: row; align-items: flex-start; text-align: left; gap: 0 14px; flex-wrap: wrap; padding: 10px; }
        .pstep-dot { margin-bottom: 0; flex: 0 0 38px; }
        .pstep-title, .pstep-desc { flex: 1 1 calc(100% - 60px); }
        .pstep-desc { margin-left: 52px; margin-top: -2px; }
        .pstep-item:not(:last-child)::after { top: 52px; left: 28px; width: 3px; height: calc(100% - 42px); }
    }
</style>
