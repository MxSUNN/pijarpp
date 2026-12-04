<div class="panel chart-panel">
    <h3 class="chart-title">{{ $title ?? 'Status Pengajuan' }}</h3>

    <div class="chart-box">
        <canvas
            data-chart="pie"
            data-labels='@json($labels ?? ["Disetujui", "Diproses", "Revisi"])'
            data-values='@json($values ?? [5, 3, 2])'
        ></canvas>
    </div>
</div>