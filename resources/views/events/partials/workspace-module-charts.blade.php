@if (! $moduleCharts->isEmpty())
    <div class="row g-3 mb-4">
        @foreach ($moduleCharts->charts as $chart)
            <div class="col-12 col-lg-6">
                <div class="card h-100">
                    <div class="card-header d-flex align-items-center justify-content-between border-0 pb-0">
                        <h2 class="h6 card-title mb-0">
                            <a href="{{ $chart['href'] }}" class="text-decoration-none text-body">{{ $chart['title'] }}</a>
                        </h2>
                    </div>
                    <div class="card-body">
                        @if ($chart['kind'] === 'bar')
                            <div data-emca-chart="{{ $chart['key'] }}" data-emca-kind="bar" data-emca-style="compact"></div>
                            <div class="d-flex flex-wrap gap-3 justify-content-center mt-2">
                                @foreach ($chart['legend'] as $item)
                                    <span class="text-body">
                                        <strong class="text-dark fw-semibold">{{ number_format($item['total']) }}</strong>
                                        {{ $item['label'] }}
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <div class="row align-items-center">
                                <div class="col-sm-6">
                                    <div class="maxw-250px ratio ratio-1x1 mx-auto">
                                        <canvas data-emca-chart="{{ $chart['key'] }}" data-emca-kind="doughnut" data-emca-style="thin"></canvas>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="d-grid gap-3 mt-3 mt-sm-0">
                                        @foreach ($chart['legend'] as $item)
                                            <div class="d-flex gap-1 align-items-center mx-1 text-body">
                                                <i class="fa fa-circle text-2xs me-1" data-emca-swatch="{{ $loop->index }}"></i>
                                                @if ($chart['money'])
                                                    <strong class="text-dark fw-semibold text-nowrap">TZS {{ number_format($item['total']) }}</strong>
                                                @else
                                                    <strong class="text-dark fw-semibold">{{ number_format($item['total']) }}</strong>
                                                @endif
                                                {{ $item['label'] }}
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
