<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <meta name="referrer" content="no-referrer">
    <title>Поиск автомобиля · Берша</title>
    <link rel="stylesheet" href="{{ asset('max-mini-app.css') }}?v={{ filemtime(public_path('max-mini-app.css')) }}">
    <script src="https://st.max.ru/js/max-web-app.js" defer></script>
    <script src="{{ asset('max-mini-app.js') }}?v={{ filemtime(public_path('max-mini-app.js')) }}" defer></script>
</head>
<body>
<main data-auth-url="{{ route('max.mini-app.auth', [], false) }}" data-search-url="{{ route('max.mini-app.search', [], false) }}" data-home-url="{{ route('max.mini-app', [], false) }}" data-records-url="{{ route('max.mini-app.records', [], false) }}" data-records-api-url="{{ route('max.mini-app.records-data', [], false) }}">
    <header>
        <a class="brand" href="{{ route('max.mini-app', [], false) }}" aria-label="Берша, главная">Берша<span>автомобили</span></a>
        <span class="platform">в MAX</span>
    </header>

    <p id="status" class="status" role="status" aria-live="polite">Проверяем вход через MAX…</p>
    <button id="retry" class="retry" type="button" hidden>Повторить вход</button>

    <section class="search-section" aria-labelledby="search-title">
        <svg class="car" aria-hidden="true" viewBox="0 0 96 48" fill="none"><path d="m18 27 9-16h36l13 16m-58 0h58l9 5v8H10V30l8-3Z" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/><path d="m29 15-6 12h46L60 15H29Z" fill="currentColor" opacity=".12"/><circle cx="26" cy="39" r="6" fill="currentColor"/><circle cx="69" cy="39" r="6" fill="currentColor"/></svg>
        <h1 id="search-title">Найти автомобиль</h1>
        <p class="intro">Введите номер или его часть.<br>Проверим записи в базе автомобилей.</p>

        <form id="search-form">
            <label for="number">Государственный номер</label>
            <div class="plate-input">
                <input id="number" name="number" type="text" placeholder="А123ВС 163" minlength="3" maxlength="12" autocomplete="off" autocapitalize="characters" spellcheck="false" required aria-describedby="number-hint" disabled>
                <span aria-hidden="true">RUS<span class="flag"></span></span>
            </div>
            <p id="number-hint" class="hint">Не менее 3 символов. Пробелы можно пропустить.</p>
            <button id="search-button" class="primary" type="submit" disabled>Найти автомобиль</button>
        </form>
        <button id="records-button" class="secondary" type="button" disabled>Просмотр всех записей</button>
    </section>

    <section id="results-section" class="results" aria-labelledby="results-title" hidden>
        <h2 id="results-title" tabindex="-1">Результаты поиска</h2>
        <p id="results-summary" role="status" aria-live="polite"></p>
        <ul id="results"></ul>
    </section>
    <section id="records-section" class="records" aria-labelledby="records-title" hidden>
        <button id="back-to-search" class="retry" type="button">К поиску</button>
        <h1 id="records-title" tabindex="-1">Все записи</h1>
        <p id="records-summary" class="hint" role="status" aria-live="polite"></p>
        <div id="records-table-wrapper" class="table-scroll" role="region" aria-label="Содержимое таблицы автомобилей" tabindex="0" hidden>
            <table>
                <caption>Содержимое таблицы автомобилей</caption>
                <thead id="records-head"></thead>
                <tbody id="records-body"></tbody>
            </table>
        </div>
    </section>
    <footer>Доступ к записям предоставляется администратором.</footer>
    <noscript><p class="status">Для работы приложения включите JavaScript.</p></noscript>
</main>
</body>
</html>
