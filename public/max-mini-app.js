document.addEventListener('DOMContentLoaded', () => {
    const main = document.querySelector('main');
    const form = document.querySelector('#search-form');
    const input = document.querySelector('#number');
    const button = document.querySelector('#search-button');
    const status = document.querySelector('#status');
    const retry = document.querySelector('#retry');
    const section = document.querySelector('#results-section');
    const results = document.querySelector('#results');
    const summary = document.querySelector('#results-summary');
    const recordsButton = document.querySelector('#records-button');
    const recordsSection = document.querySelector('#records-section');
    const recordsTable = document.querySelector('#records-table-wrapper');
    const recordsHead = document.querySelector('#records-head');
    const recordsBody = document.querySelector('#records-body');
    const recordsSummary = document.querySelector('#records-summary');
    let initData = '';
    let authenticated = false;
    let recordsRequest = 0;

    function showStatus(message, error = false) {
        status.textContent = message;
        status.classList.toggle('error', error);
    }

    async function request(url, body = {}) {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 20000);
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Max-Init-Data': initData },
                body: JSON.stringify(body),
                signal: controller.signal,
                cache: 'no-store',
            });
            const data = await response.json();
            if (!response.ok) {
                throw new Error(response.status === 422 ? 'Проверьте номер. Нужно от 3 до 12 букв или цифр.' : (data.message || 'Не удалось выполнить запрос. Попробуйте позже.'));
            }
            return data;
        } finally {
            clearTimeout(timeout);
        }
    }

    function errorMessage(error) {
        return error.name === 'AbortError' || error instanceof TypeError || error instanceof SyntaxError
            ? 'Нет ответа от сервера. Проверьте соединение и повторите попытку.'
            : error.message;
    }

    function isRecordsView() {
        return window.location.pathname === main.dataset.recordsUrl;
    }

    async function loadRecords() {
        const requestId = ++recordsRequest;
        recordsTable.hidden = true;
        recordsSummary.textContent = '';
        recordsHead.replaceChildren();
        recordsBody.replaceChildren();
        retry.hidden = true;
        showStatus('Загружаем все записи…');
        try {
            const data = await request(main.dataset.recordsApiUrl);
            if (requestId !== recordsRequest || !isRecordsView()) return;
            const columns = data.rows.reduce((count, row) => Math.max(count, row.length), 0);
            const header = document.createElement('tr');
            for (let column = 0; column < columns; column++) {
                const cell = document.createElement('th');
                cell.scope = 'col';
                cell.textContent = data.rows[0]?.[column] || `Столбец ${column + 1}`;
                header.append(cell);
            }
            recordsHead.append(header);
            const body = document.createDocumentFragment();
            for (const row of data.rows.slice(1)) {
                const line = document.createElement('tr');
                for (let column = 0; column < columns; column++) {
                    const cell = document.createElement('td');
                    cell.textContent = row[column] ?? '';
                    line.append(cell);
                }
                body.append(line);
            }
            recordsBody.append(body);
            recordsSummary.textContent = columns === 0 ? 'Таблица пока пуста.' : `Всего записей: ${Math.max(0, data.rows.length - 1)}.`;
            recordsTable.hidden = columns === 0;
            showStatus('Таблица загружена.');
            document.querySelector('#records-title').focus();
        } catch (error) {
            if (requestId !== recordsRequest || !isRecordsView()) return;
            showStatus(errorMessage(error), true);
            retry.textContent = 'Повторить загрузку';
            retry.hidden = false;
        }
    }

    function showView() {
        const records = isRecordsView();
        main.classList.toggle('records-view', records);
        document.querySelector('.search-section').hidden = records;
        recordsSection.hidden = !records;
        section.hidden = true;
        document.title = records ? 'Все записи · Берша' : 'Поиск автомобиля · Берша';
        if (records && authenticated) {
            loadRecords();
        } else if (!records) {
            recordsRequest++;
            retry.hidden = true;
            if (authenticated) showStatus('Вам доступен поиск.');
        }
    }

    function navigate(path) {
        const url = new URL(window.location.href);
        url.pathname = path;
        window.history.pushState(null, '', url);
        showView();
    }

    async function authenticate() {
        authenticated = false;
        input.disabled = button.disabled = recordsButton.disabled = true;
        retry.hidden = true;
        retry.textContent = 'Повторить вход';
        showStatus('Проверяем вход через MAX…');
        initData = window.WebApp?.initData || '';
        if (!initData) {
            showStatus('Откройте мини-приложение из бота в MAX, чтобы войти и начать поиск.');
            return;
        }
        try {
            const data = await request(main.dataset.authUrl);
            authenticated = true;
            showStatus(data.user.first_name ? `${data.user.first_name}, вам доступен поиск.` : 'Вход выполнен. Вам доступен поиск.');
            input.disabled = button.disabled = recordsButton.disabled = false;
            if (isRecordsView()) loadRecords();
        } catch (error) {
            showStatus(errorMessage(error), true);
            retry.hidden = false;
        }
    }

    retry.addEventListener('click', () => authenticated && isRecordsView() ? loadRecords() : authenticate());
    recordsButton.addEventListener('click', () => navigate(main.dataset.recordsUrl));
    document.querySelector('#back-to-search').addEventListener('click', () => navigate(main.dataset.homeUrl));
    document.querySelector('.brand').addEventListener('click', (event) => {
        event.preventDefault();
        navigate(main.dataset.homeUrl);
    });
    window.addEventListener('popstate', showView);
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (button.disabled || !form.reportValidity()) return;
        button.disabled = true;
        input.disabled = true;
        recordsButton.disabled = true;
        button.textContent = 'Ищем…';
        section.hidden = true;
        results.replaceChildren();
        showStatus('Ищем автомобиль в базе…');
        try {
            const data = await request(main.dataset.searchUrl, { number: input.value.trim() });
            for (const result of data.results) {
                const item = document.createElement('li');
                const fields = [['strong', result.number], ['p', result.name], ['p', result.details]];
                if (result.house) {
                    fields.push(['p', `Дом: ${result.house}`]);
                }
                for (const [tag, value] of fields) {
                    const element = document.createElement(tag);
                    element.textContent = value;
                    item.append(element);
                }
                results.append(item);
            }
            summary.textContent = data.total === 0
                ? 'Совпадений нет. Проверьте номер или введите другую его часть.'
                : `Найдено записей: ${data.total}.${data.total > 20 ? ' Показаны первые 20. Уточните номер для более точного поиска.' : ''}`;
            section.hidden = false;
            showStatus('Поиск завершён.');
            document.querySelector('#results-title').focus();
        } catch (error) {
            showStatus(errorMessage(error), true);
        } finally {
            input.disabled = button.disabled = recordsButton.disabled = false;
            button.textContent = 'Найти автомобиль';
        }
    });

    showView();
    authenticate();
});
