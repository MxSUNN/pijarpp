{{--
    Pilihan periode akademik untuk semua dashboard.
    Bawaannya periode yang sedang aktif; "Semua periode" menampilkan keseluruhan data.
--}}
@php
    $periodOptions = \App\Models\AcademicPeriod::options();
    $periodSelected = \App\Models\AcademicPeriod::resolveFilter(request()->query('period'));
@endphp

@if($periodOptions->isNotEmpty())
    <form method="get" class="toolbar" style="margin-bottom:16px;align-items:center">
        <span class="muted">Periode</span>

        <select name="period" onchange="this.form.submit()" aria-label="Filter periode">
            <option value="all" @selected(!$periodSelected)>Semua periode</option>

            @foreach($periodOptions as $p)
                <option value="{{ $p->id }}" @selected($periodSelected === $p->id)>
                    {{ $p->label }}{{ $p->is_active ? ' (aktif)' : '' }}
                </option>
            @endforeach
        </select>
    </form>
@endif
