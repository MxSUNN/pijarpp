{{--
    Grafik dashboard: bar chart + pie chart.
    Butuh $charts = ['bar' => [title, labels, data, series], 'pie' => [title, labels, data, keys]]
    (series = tumpukan per status; keys = kode status per irisan, untuk warna yang sama di kedua grafik)
    Digambar oleh resources/js/app.js (Chart.js) lewat atribut data-chart.
--}}
@isset($charts)
    <div class="chart-grid">
        @foreach (['pie' => $charts['pie'] ?? null, 'bar' => $charts['bar'] ?? null] as $type => $chart)
            @if ($chart)
                <section class="panel chart-panel">
                    <h2>{{ $chart['title'] }}</h2>

                    @if (array_sum($chart['data']) > 0)
                        <div class="chart-wrap">
                            <canvas
                                data-chart="{{ $type }}"
                                data-labels='@json($chart['labels'])'
                                data-values='@json($chart['data'])'
                                data-keys='@json($chart['keys'] ?? [])'
                                data-series='@json($chart['series'] ?? [])'
                                role="img"
                                aria-label="{{ $chart['title'] }}"
                            ></canvas>
                        </div>
                    @else
                        <p class="muted">Belum ada data grafik.</p>
                    @endif
                </section>
            @endif
        @endforeach
    </div>

    @once
        <style>
            .chart-grid {
                display: grid;
                grid-template-columns: 1fr 2fr;
                gap: 1.5rem;
                margin-bottom: 1.5rem;
            }
            .chart-grid .panel { margin: 0; min-width: 0; }
            .chart-grid .chart-wrap { position: relative; height: 280px; }
            @media (max-width: 900px) {
                .chart-grid { grid-template-columns: 1fr; }
            }
        </style>
    @endonce
@endisset
