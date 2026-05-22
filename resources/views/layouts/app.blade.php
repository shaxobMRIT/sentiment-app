<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sentiment Tahlilchisi')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>

<nav class="navbar">
    <div class="container">
        <a href="{{ route('sentiment.index') }}" class="nav-brand">
            <span class="brand-icon">◈</span>
            SentimentUZ
        </a>
        <span class="powered-by">Uzum Dataset · 352k rows</span>
    </div>
</nav>

<main class="main-content">
    <div class="container">
        @yield('content')
    </div>
</main>

<footer class="footer">
    <div class="container">
        <p>© {{ date('Y') }} SentimentUZ · risqaliyevds/uzbek-sentiment-analysis · Laravel</p>
    </div>
</footer>

<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
