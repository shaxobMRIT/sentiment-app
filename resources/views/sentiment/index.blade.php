@extends('layouts.app')

@section('title', 'O\'zbek Sentiment Tahlilchisi')

@section('content')

<div class="hero">
    <div class="hero-badge">O'zbek NLP · Uzum Market Dataset</div>
    <h1 class="hero-title">Sentiment <span class="accent">Tahlilchisi</span></h1>
    <p class="hero-sub">352,000+ o'zbek sharh asosida tahlil qiladi · API talab qilinmaydi</p>
</div>

{{-- STATS --}}
@if($stats['total'] > 0)
<div class="stats-row">
    <div class="stat-chip">
        <span class="stat-num">{{ $stats['total'] }}</span>
        <span class="stat-lbl">Jami</span>
    </div>
    <div class="stat-chip stat-pos">
        <span class="stat-num">{{ $stats['positive'] }}</span>
        <span class="stat-lbl">Ijobiy</span>
    </div>
    <div class="stat-chip stat-neg">
        <span class="stat-num">{{ $stats['negative'] }}</span>
        <span class="stat-lbl">Salbiy</span>
    </div>
    <div class="stat-chip stat-neu">
        <span class="stat-num">{{ $stats['neutral'] }}</span>
        <span class="stat-lbl">Neytral</span>
    </div>
</div>
@endif

<div class="analyzer-grid">

    {{-- INPUT --}}
    <div class="panel">
        <div class="panel-header">
            <span class="panel-title">Matn kiriting</span>
            <span class="char-counter"><span id="charCount">0</span>/2000</span>
        </div>

        <textarea id="inputText" class="text-input"
            placeholder="O'zbek tilidagi sharh yoki fikr yozing...&#10;Masalan: ajoyib mahsulot, narxi ham yaxshi!"
            maxlength="2000" rows="6"></textarea>

        <div class="examples-row">
            <span class="examples-label">Dataset'dan namunalar:</span>
            <div class="example-tags">
                @foreach([
                    'rahmat, juda yoqdi!',
                    'ishlamadi, qaytaraman',
                    'yaxshi lekin narxi baland',
                    'super, tez keldi',
                    'sifatsiz, puliga arzimaydi',
                    'ajoyib mahsulot',
                ] as $ex)
                    <button class="example-tag" data-text="{{ $ex }}">{{ $ex }}</button>
                @endforeach
            </div>
        </div>

        <div class="action-row">
            <button class="btn-analyze" id="analyzeBtn">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                Tahlil qilish
            </button>
            <button class="btn-clear" id="clearBtn">Tozalash</button>
        </div>

        <div id="errorBox" class="error-box" style="display:none"></div>
    </div>

    {{-- RESULT / LOADING --}}
    <div class="panel" id="rightPanel">
        <div id="placeholderState">
            <div class="placeholder-inner">
                <div class="placeholder-icon">◈</div>
                <p class="placeholder-text">Natija shu yerda chiqadi</p>
                <p class="placeholder-sub">Ctrl+Enter — tezkor tahlil</p>
            </div>
        </div>

        <div id="loadingState" style="display:none">
            <div class="placeholder-inner">
                <div class="loading-spinner"></div>
                <p class="placeholder-text">Tahlil qilinmoqda...</p>
            </div>
        </div>

        <div id="resultState" style="display:none">
            <div class="panel-header">
                <span class="panel-title">Natija</span>
                <span id="resultTime" class="result-time"></span>
            </div>

            <div class="sentiment-display" id="sentimentDisplay">
                <div class="sentiment-main">
                    <span class="sentiment-icon" id="sentimentIcon">😐</span>
                    <div>
                        <div class="sentiment-label" id="sentimentLabel">—</div>
                        <div class="sentiment-sub">Kayfiyat</div>
                    </div>
                    <div class="rating-badge" id="ratingBadge"></div>
                </div>
                <div class="conf-row">
                    <span class="conf-label">Ishonchlilik</span>
                    <div class="conf-track"><div class="conf-fill" id="confFill" style="width:0%"></div></div>
                    <span class="conf-val" id="confVal">0%</span>
                </div>
            </div>

            <div class="emotions-row" id="emotionsRow"></div>

            <div class="summary-block">
                <p class="summary-text" id="summaryText"></p>
            </div>
        </div>
    </div>

</div>

{{-- HISTORY --}}
@if($history->count())
<div class="history-section">
    <div class="history-header">
        <h2 class="history-title">Tahlil tarixi</h2>
        <span class="history-count">{{ $history->count() }} ta</span>
    </div>
    <div class="history-grid" id="historyGrid">
        @foreach($history as $item)
        <div class="history-card" data-id="{{ $item->id }}">
            <div class="hcard-top">
                <span class="hbadge hbadge--{{ $item->sentiment }}">
                    {{ match($item->sentiment) { 'positive'=>'+ Ijobiy', 'negative'=>'− Salbiy', default=>'○ Neytral' } }}
                </span>
                <span class="hconf">{{ $item->confidence }}%</span>
            </div>
            <p class="htext">{{ Str::limit($item->text, 70) }}</p>
            <div class="hfooter">
                <span class="htime">{{ $item->created_at->diffForHumans() }}</span>
                <button class="hdel" data-id="{{ $item->id }}">×</button>
            </div>
        </div>
        @endforeach
    </div>
</div>
@else
<div class="history-grid" id="historyGrid" style="display:none"></div>
@endif

@endsection

@push('scripts')
<script>
const ANALYZE_URL = "{{ route('sentiment.analyze') }}";
const CSRF_TOKEN  = "{{ csrf_token() }}";
</script>
@endpush
