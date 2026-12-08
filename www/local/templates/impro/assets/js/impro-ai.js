(() => {
    const widget = document.querySelector('[data-impro-ai]');
    const launcher = widget.querySelector('.impro-ai-open');
    const panel = widget.querySelector('.impro-ai-panel');
    const form = panel.querySelector('form');
    const message = form.elements.message;
    const send = form.querySelector('button[type="submit"]');
    const messages = panel.querySelector('.impro-ai-messages');
    const status = panel.querySelector('.impro-ai-status');
    const lastUsage = panel.querySelector('[data-impro-ai-usage-last]');
    const totalUsage = panel.querySelector('[data-impro-ai-usage-total]');
    const numberFormat = new Intl.NumberFormat('ru-RU');

    function setOpen(open) {
        panel.hidden = !open;
        launcher.setAttribute('aria-expanded', String(open));
        (open ? message : launcher).focus();
    }

    function addMessage(author, text) {
        const row = document.createElement('p');
        const label = document.createElement('strong');
        label.textContent = author + ': ';
        row.append(label, text);
        messages.append(row);
        messages.scrollTop = messages.scrollHeight;
    }

    function showStatus(text) {
        status.textContent = text;
        status.hidden = text === '';
    }

    function showUsage(element, label, usage) {
        if (!element || !usage) {
            return;
        }
        const format = (number) => numberFormat.format(number);
        element.textContent = label + ': ' + format(usage.total) + ' токенов (вход '
            + format(usage.input) + ', выход ' + format(usage.output) + ')';
        element.hidden = false;
    }

    launcher.addEventListener('click', () => setOpen(panel.hidden));
    panel.querySelector('[data-impro-ai-close]').addEventListener('click', () => setOpen(false));
    panel.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            setOpen(false);
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const text = message.value.trim();
        if (send.disabled || text === '') {
            return;
        }

        const body = new URLSearchParams(new FormData(form));
        body.set('message', text);
        send.disabled = true;
        message.readOnly = true;
        showStatus('Получаем ответ…');

        try {
            const response = await fetch(form.action, { method: 'POST', body });
            const data = await response.json();
            if (data.usage) {
                showUsage(lastUsage, data.cached ? 'Ответ из кеша' : 'Последний запрос', data.usage);
            } else if (lastUsage && data.totals) {
                lastUsage.textContent = 'AI Studio не вернул данные о токенах за этот запрос.';
                lastUsage.hidden = false;
            }
            showUsage(totalUsage, 'Всего с начала учёта', data.totals);
            if (!response.ok || typeof data.reply !== 'string') {
                showStatus(data.error || 'Не удалось получить ответ. Попробуйте ещё раз.');
                return;
            }

            addMessage('Вы', text);
            addMessage('IMPRO', data.reply);
            message.value = '';
            showStatus('');
        } catch {
            showStatus('Не удалось получить ответ. Проверьте подключение и повторите попытку.');
        } finally {
            send.disabled = false;
            message.readOnly = false;
            if (!panel.hidden && panel.contains(document.activeElement)) {
                message.focus();
            }
        }
    });
})();
