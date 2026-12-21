{{--
    One-series monthly bar chart (Chart.js, window.Chart from admin.js).
    Single series → no legend; one hue (#257de0, validated on white);
    recessive grid; hover tooltip; a table view below for accessibility.
    Params: id, title, subtitle, labels[], values[], money (bool)
--}}
@php
    $total = array_sum($values);
    $format = fn ($v) => $money ? \App\Support\Money::format($v) : number_format($v);
@endphp
<div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
    <div class="flex items-start justify-between gap-4">
        <div>
            <h2 class="text-sm font-semibold text-gray-900">{{ $title }}</h2>
            <p class="text-xs text-gray-400">{{ $subtitle }}</p>
        </div>
        <div class="text-right">
            <p class="text-lg font-semibold text-gray-900 tabular-nums">{{ $format($total) }}</p>
            <p class="text-xs text-gray-400">12-month total</p>
        </div>
    </div>

    <div wire:ignore class="mt-4 h-64"
        x-data="{
            init() {
                const canvas = this.$refs.canvas;
                window.Chart?.getChart(canvas)?.destroy();
                if (! window.Chart) return;

                const money = @js($money);
                const fmt = (v) => money
                    ? new Intl.NumberFormat(undefined, { maximumFractionDigits: 0 }).format(v)
                    : new Intl.NumberFormat().format(v);

                new window.Chart(canvas, {
                    type: 'bar',
                    data: {
                        labels: @js($labels),
                        datasets: [{
                            label: @js($title),
                            data: @js($values),
                            backgroundColor: '#257de0',
                            hoverBackgroundColor: '#1a63b8',
                            borderRadius: { topLeft: 4, topRight: 4 },
                            borderSkipped: 'bottom',
                            maxBarThickness: 28,
                            categoryPercentage: 0.7,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#191919',
                                padding: 10,
                                displayColors: false,
                                callbacks: { label: (c) => (money ? @js(\App\Support\Money::code()) + ' ' : '') + fmt(c.parsed.y) },
                            },
                        },
                        scales: {
                            x: { grid: { display: false }, border: { display: false }, ticks: { color: '#666666', font: { size: 11 } } },
                            y: {
                                beginAtZero: true,
                                border: { display: false },
                                grid: { color: '#eeeeee' },
                                ticks: { color: '#666666', font: { size: 11 }, precision: 0, maxTicksLimit: 5, callback: (v) => fmt(v) },
                            },
                        },
                    },
                });
            },
        }">
        <canvas x-ref="canvas" role="img" aria-label="{{ $title }}, {{ $subtitle }}"></canvas>
    </div>

    <details class="mt-3 group">
        <summary class="text-xs font-medium text-gray-500 cursor-pointer select-none hover:text-gray-700">Show as table</summary>
        <div class="mt-2 overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead class="text-gray-500">
                    <tr>
                        <th class="py-1.5 pr-4 text-left font-medium">Month</th>
                        <th class="py-1.5 text-right font-medium">{{ $title }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @foreach ($labels as $i => $label)
                        <tr>
                            <td class="py-1.5 pr-4">{{ $label }}</td>
                            <td class="py-1.5 text-right tabular-nums">{{ $format($values[$i]) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</div>
