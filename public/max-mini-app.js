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
    let initData = '';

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

    async function authenticate() {
        input.disabled = button.disabled = true;
        retry.hidden = true;
        showStatus('Проверяем вход через MAX…');
        initData = window.WebApp?.initData || '';
        if (!initData) {
            showStatus('Откройте мини-приложение из бота в MAX, чтобы войти и начать поиск.');
            return;
        }
        try {
            const data = await request(main.dataset.authUrl);
            showStatus(data.user.first_name ? `${data.user.first_name}, вам доступен поиск.` : 'Вход выполнен. Вам доступен поиск.');
            input.disabled = button.disabled = false;
        } catch (error) {
            showStatus(errorMessage(error), true);
            retry.hidden = false;
        }
    }

    retry.addEventListener('click', authenticate);
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (button.disabled || !form.reportValidity()) return;
        button.disabled = true;
        input.disabled = true;
        button.textContent = 'Ищем…';
        section.hidden = true;
        results.replaceChildren();
        showStatus('Ищем автомобиль в базе…');
        try {
            const data = await request(main.dataset.searchUrl, { number: input.value.trim() });
            for (const result of data.results) {
                const item = document.createElement('li');
                for (const [tag, value] of [['strong', result.number], ['p', result.name], ['p', result.details]]) {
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
            input.disabled = button.disabled = false;
            button.textContent = 'Найти автомобиль';
        }
    });

    authenticate();
});
