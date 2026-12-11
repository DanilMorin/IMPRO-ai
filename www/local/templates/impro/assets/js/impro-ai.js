(() => {
    const widget = document.querySelector('[data-impro-ai]');
    const launcher = widget.querySelector('.impro-ai-open');
    const panel = widget.querySelector('.impro-ai-panel');
    const expand = panel.querySelector('[data-impro-ai-expand]');
    const form = panel.querySelector('form');
    const message = form.elements.message;
    const send = form.querySelector('button[type="submit"]');
    const messages = panel.querySelector('.impro-ai-messages');
    const status = panel.querySelector('.impro-ai-status');
    const desktopInput = window.matchMedia('(min-width: 601px) and (hover: hover) and (pointer: fine)');
    const viewport = window.visualViewport;
    const lastUsage = panel.querySelector('[data-impro-ai-usage-last]');
    const totalUsage = panel.querySelector('[data-impro-ai-usage-total]');
    const numberFormat = new Intl.NumberFormat('ru-RU');
    let serviceId = null;
    let allowLineBreak = false;

    function scrollToLatest() {
        messages.scrollTop = messages.scrollHeight;
    }

    function updateViewport() {
        if (!viewport) {
            return;
        }
        const right = Math.max(0, window.innerWidth - viewport.offsetLeft - viewport.width);
        const bottom = Math.max(0, window.innerHeight - viewport.offsetTop - viewport.height);
        widget.style.setProperty('--impro-ai-viewport-right', right + 'px');
        widget.style.setProperty('--impro-ai-viewport-bottom', bottom + 'px');
        if (panel.hidden) {
            return;
        }
        const keepLatestVisible = messages.scrollHeight - messages.scrollTop - messages.clientHeight <= 8;
        panel.classList.toggle('impro-ai-panel-compact', viewport.height < 380);
        panel.style.setProperty('--impro-ai-viewport-width', viewport.width + 'px');
        panel.style.setProperty('--impro-ai-viewport-height', viewport.height + 'px');
        if (keepLatestVisible) {
            scrollToLatest();
        }
    }

    function setOpen(open) {
        panel.hidden = !open;
        launcher.setAttribute('aria-expanded', String(open));
        if (open) {
            updateViewport();
            scrollToLatest();
        }
        (open ? (desktopInput.matches ? message : panel) : launcher).focus({preventScroll: true});
    }

    function addMessage(author, text, link) {
        const row = document.createElement('p');
        row.className = 'impro-ai-message';
        if (author === 'Вы') {
            row.classList.add('impro-ai-message-user');
        }
        const label = document.createElement('strong');
        label.textContent = author;
        row.append(label, text);
        const chatLink = /^(?:(?:https:\/\/dev\.impro\.pro)?\/#[a-z0-9_-]+|\/services\/(?:[a-z0-9_-]+\/)*)$/i;
        if (typeof link?.label === 'string' && typeof link.href === 'string' && chatLink.test(link.href)) {
            const anchor = document.createElement('a');
            anchor.href = link.href;
            anchor.textContent = link.label;
            row.append(anchor);
        }
        messages.append(row);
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
    expand.addEventListener('click', () => {
        const expanded = panel.classList.toggle('impro-ai-panel-expanded');
        expand.setAttribute('aria-pressed', String(expanded));
        expand.title = expanded ? 'Уменьшить окно' : 'Увеличенное окно';
    });
    viewport?.addEventListener('resize', updateViewport);
    viewport?.addEventListener('scroll', updateViewport);
    updateViewport();
    panel.querySelector('[data-impro-ai-close]').addEventListener('click', () => setOpen(false));
    panel.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !event.isComposing) {
            event.preventDefault();
            setOpen(false);
        }
    });

    message.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' || event.defaultPrevented || event.isComposing || event.keyCode === 229) {
            return;
        }
        allowLineBreak = event.shiftKey || event.ctrlKey || event.metaKey || event.altKey;
        if (allowLineBreak) {
            return;
        }
        event.preventDefault();
        if (!event.repeat && !send.disabled) {
            form.requestSubmit(send);
        }
    });

    // Some mobile keyboards insert a line break without dispatching a keydown.
    message.addEventListener('beforeinput', (event) => {
        if (desktopInput.matches || allowLineBreak || event.isComposing || !event.cancelable
            || (event.inputType !== 'insertLineBreak' && event.inputType !== 'insertParagraph')) {
            return;
        }
        event.preventDefault();
        if (!send.disabled) {
            form.requestSubmit(send);
        }
    });
    message.addEventListener('keyup', (event) => {
        if (event.key === 'Enter' || event.key === 'Shift') {
            allowLineBreak = false;
        }
    });
    message.addEventListener('blur', () => { allowLineBreak = false; });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const text = message.value.trim();
        if (send.disabled || text === '') {
            return;
        }

        const body = new URLSearchParams(new FormData(form));
        body.set('message', text);
        if (serviceId) {
            body.set('serviceId', serviceId);
        }
        const restoreComposerFocus = desktopInput.matches && document.activeElement === send;
        send.disabled = true;
        showStatus('Получаем ответ…');
        if (!desktopInput.matches) {
            message.blur();
        }

        try {
            const response = await fetch(form.action, { method: 'POST', body });
            const isJson = response.headers.get('Content-Type')?.includes('application/json');
            if (!isJson && (response.status === 413 || response.status === 429)) {
                showStatus(response.status === 413 ? 'Запрос слишком большой. Сократите сообщение.'
                    : 'Сейчас слишком много запросов. Попробуйте позже.');
                return;
            }
            const data = await response.json();
            if (data.usage) {
                const usageLabel = data.local ? 'Ответ из базы знаний' : (data.cached ? 'Ответ из кеша' : 'Последний запрос');
                showUsage(lastUsage, usageLabel, data.usage);
            } else if (lastUsage && data.totals) {
                lastUsage.textContent = 'AI Studio не вернул данные о токенах за этот запрос.';
                lastUsage.hidden = false;
            }
            showUsage(totalUsage, 'Всего с начала учёта', data.totals);
            if (!response.ok || typeof data.reply !== 'string') {
                showStatus(data.error || 'Не удалось получить ответ. Попробуйте ещё раз.');
                return;
            }

            serviceId = typeof data.serviceId === 'string' ? data.serviceId : null;
            addMessage('Вы', text);
            addMessage('IMPRO', data.reply, data.link);
            if (message.value.trim() === text) {
                message.value = '';
            }
            showStatus('');
            scrollToLatest();
        } catch {
            showStatus('Не удалось получить ответ. Проверьте подключение и повторите попытку.');
        } finally {
            send.disabled = false;
            if (restoreComposerFocus && !panel.hidden
                && (document.activeElement === send || document.activeElement === document.body)) {
                message.focus({preventScroll: true});
            }
        }
    });
})();
