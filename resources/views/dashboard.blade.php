<x-app-layout title="Dashboard" :full-width="true">
    <x-admin-feedback />
    <div class="dashboard-page">
        <header class="dashboard-hero">
            <div class="dashboard-hero-copy">
                <p class="dashboard-eyebrow">{{ now()->format('l, d F Y') }} <span aria-hidden="true">·</span> SCHOOL OVERVIEW</p>
                <h1>Good day, {{ auth()->user()->name }}</h1>
                <p class="dashboard-intro">A clear view of what’s happening across your school and what needs your attention.</p>
                <div class="dashboard-context">
                    <span class="dashboard-context-mark"><x-icon name="calendar" /></span>
                    <span><small>Current academic year</small><strong>{{ $year?->name ?? 'Not set yet' }}</strong></span>
                    @if($year)<span class="dashboard-live"><i></i> Active</span>@endif
                </div>
            </div>
            <div class="dashboard-hero-art" aria-hidden="true">
                <div class="dashboard-orbit dashboard-orbit-one"></div><div class="dashboard-orbit dashboard-orbit-two"></div>
                <div class="dashboard-hero-icon"><x-icon name="classes" /></div>
                <span class="dashboard-art-dot dashboard-art-dot-one"></span><span class="dashboard-art-dot dashboard-art-dot-two"></span>
            </div>
            <div class="dashboard-hero-foot"><span>YOUR SCHOOL, AT A GLANCE</span><span>OVERVIEW <b>01</b></span></div>
        </header>

        @if($metrics)
            <section class="dashboard-section" aria-labelledby="overview-heading">
                <div class="dashboard-section-heading"><div><p class="dashboard-kicker">THE BIG PICTURE</p><h2 id="overview-heading">School at a glance</h2></div><span class="dashboard-heading-note">{{ $year?->name ?? 'All current records' }}</span></div>
                <div class="dashboard-metrics">
                    @foreach(array_slice($metrics, 0, 4) as $index => $metric)
                        <a href="{{ $metric['href'] }}" class="dashboard-metric dashboard-metric-{{ $index + 1 }}">
                            <span class="dashboard-metric-top"><span class="dashboard-metric-icon"><x-icon :name="['users','classes','employees','assignment'][$index]" /></span><x-icon name="arrow-up-right" class="dashboard-metric-arrow" /></span>
                            <span class="dashboard-metric-value">{{ $metric['value'] === null ? '—' : number_format($metric['value']) }}</span>
                            <span class="dashboard-metric-label">{{ $metric['label'] }}</span>
                            <span class="dashboard-metric-hint">{{ $metric['hint'] }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="dashboard-lower-grid">
            @if($attention)
                <section class="dashboard-panel dashboard-attention" aria-labelledby="attention-heading">
                    <div class="dashboard-panel-heading"><div><p class="dashboard-kicker">YOUR NEXT STEPS</p><h2 id="attention-heading">Needs attention <span class="dashboard-count">{{ count($attention) }}</span></h2></div><span class="dashboard-panel-symbol"><x-icon name="info" /></span></div>
                    <div class="dashboard-attention-list">
                        @foreach($attention as $item)
                            <article class="dashboard-attention-item {{ $item['tone'] === 'warning' ? 'is-warning' : '' }}">
                                <span class="dashboard-attention-indicator"><x-icon :name="$item['tone'] === 'warning' ? 'info' : 'assignment'" /></span>
                                <div class="dashboard-attention-copy"><h3>{{ $item['title'] }}</h3><p>{{ $item['detail'] }}</p></div>
                                <a href="{{ $item['href'] }}" class="dashboard-text-link">{{ $item['label'] }} <x-icon name="chevron-right" /></a>
                            </article>
                        @endforeach
                    </div>
                </section>
            @else
                <section class="dashboard-panel dashboard-attention dashboard-all-clear" aria-labelledby="attention-heading"><div class="dashboard-clear-mark"><x-icon name="check" /></div><p class="dashboard-kicker">ALL CAUGHT UP</p><h2 id="attention-heading">Nothing needs your attention</h2><p>Your school workflows are looking good. Check back here as work progresses.</p></section>
            @endif

            @if($actions)
                <section class="dashboard-panel dashboard-actions" aria-labelledby="actions-heading">
                    <div class="dashboard-panel-heading"><div><p class="dashboard-kicker">GET THERE FASTER</p><h2 id="actions-heading">Quick actions</h2></div><span class="dashboard-panel-symbol"><x-icon name="plus" /></span></div>
                    <nav class="dashboard-action-list" aria-label="Quick actions">
                        @foreach($actions as $index => $action)
                            <a href="{{ $action['href'] }}" class="dashboard-action-link"><span class="dashboard-action-number">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span><span class="dashboard-action-copy"><strong>{{ $action['label'] }}</strong><small>{{ $action['description'] }}</small></span><x-icon name="arrow-up-right" class="dashboard-action-arrow" /></a>
                        @endforeach
                    </nav>
                </section>
            @endif
        </div>

        @if(isset($pdfSummary) && $pdfSummary->isNotEmpty())
            <section class="dashboard-panel dashboard-pdf" aria-labelledby="pdf-heading">
                <div class="dashboard-panel-heading"><div><p class="dashboard-kicker">RECENT WORK</p><h2 id="pdf-heading">Report PDF activity</h2></div><a href="{{ route('report-pdfs.index') }}" class="dashboard-text-link">View downloads <x-icon name="chevron-right" /></a></div>
                <ul class="dashboard-pdf-list">@foreach($pdfSummary as $pdf)<li><span class="dashboard-pdf-file"><span class="dashboard-pdf-icon"><x-icon name="book" /></span><span><strong>Request #{{ $pdf->id }}</strong><small>{{ $pdf->created_at->diffForHumans() }}</small></span></span><span class="dashboard-pdf-status {{ $pdf->status === 'FAILED' ? 'is-failed' : '' }}"><i></i>{{ ucfirst(strtolower($pdf->status)) }}</span></li>@endforeach</ul>
            </section>
        @endif

        @if(!$metrics && !$attention && !$actions)
            <section class="dashboard-panel dashboard-no-access"><span class="dashboard-no-access-icon"><x-icon name="shield" /></span><h2>Your workspace is ready</h2><p>Your account does not currently have dashboard sections enabled. Contact a school administrator if you need access to school modules.</p></section>
        @endif
        <footer class="dashboard-footer"><span><x-icon name="classes" /> SCHOOL ERP</span><span>Everything your school needs, in one place.</span></footer>
    </div>
</x-app-layout>
