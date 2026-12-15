(() => {
    const widget = document.querySelector('[data-impro-ai]');
    const launcher = widget.querySelector('.impro-ai-open');
    const panel = widget.querySelector('.impro-ai-panel');
    const expand = panel.querySelector('[data-impro-ai-expand]');
    const form = panel.querySelector('[data-impro-ai-chat-form]');
    const message = form.elements.message;
    const send = form.querySelector('button[type="submit"]');
    const messages = panel.querySelector('.impro-ai-messages');
    const status = panel.querySelector('.impro-ai-status');
    const desktopInput = window.matchMedia('(min-width: 601px) and (hover: hover) and (pointer: fine)');
    const viewport = window.visualViewport;
    const lastUsage = panel.querySelector('[data-impro-ai-usage-last]');
    const totalUsage = panel.querySelector('[data-impro-ai-usage-total]');
    const numberFormat = new Intl.NumberFormat('ru-RU');
    const historyKey = 'impro-ai:v2:' + widget.dataset.improAi;
    const lead = panel.querySelector('[data-impro-ai-lead]');
    const receipt = panel.querySelector('[data-impro-ai-receipt]');
    let activeDraft = null;
    let actionPending = false;
    const maxTurns = 50;
    let turns = [];
    let pendingRequest = null;
    let allowLineBreak = false;

    const bottomMenu = document.querySelector('.menu-bottom');
    const burger = bottomMenu?.querySelector('.menu-bottom__main .menu-bottom-burger');
    if (burger) {
        const mobileMenu = window.matchMedia('(max-width: 550px)');
        const positionLauncher = () => {
            const docked = mobileMenu.matches && !bottomMenu.classList.contains('menu-bottom--hidden');
            if (docked && launcher.parentElement === widget) {
                burger.before(launcher);
            } else if (!docked && launcher.parentElement !== widget) {
                widget.prepend(launcher);
            }
        };
        positionLauncher();
        mobileMenu.addEventListener('change', positionLauncher);
        new MutationObserver(positionLauncher).observe(bottomMenu, { attributes: true, attributeFilter: ['class'] });
    }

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
            if (lead && !pendingRequest) {
                sendAction('status');
            }
        } else if (lead) {
            lead.querySelector('#impro-ai-contact').value = '';
            lead.querySelector('#impro-ai-summary').value = '';
            lead.querySelector('[data-impro-ai-lead-contact]').textContent = '';
            lead.hidden = true;
            activeDraft = null;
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
        const chatLink = /^(?:(?:https:\/\/dev\.impro\.pro)?\/#[a-z0-9_-]+|\/services\/(?:[a-z0-9_-]+\/)*|\/(?:cases\/(?:[a-z0-9_-]+\/)?|reviews\/|contacts\/)?|tel:\+79933477618|mailto:marketing@impro\.pro|https:\/\/t\.me\/impro_pro)$/i;
        for (const item of Array.isArray(link) ? link : [link]) {
            if (typeof item?.label !== 'string' || typeof item.href !== 'string' || !chatLink.test(item.href)) {
                continue;
            }
            const anchor = document.createElement('a');
            anchor.href = item.href;
            anchor.textContent = item.label;
            row.append(anchor);
        }
        messages.append(row);
        return row;
    }

    function saveHistory() {
        try {
            sessionStorage.setItem(historyKey, JSON.stringify({ turns }));
        } catch {
            // The chat also works when the browser blocks storage.
        }
    }

    function restoreHistory() {
        let saved;
        try {
            sessionStorage.removeItem('impro-ai:v1:' + widget.dataset.improAi);
            saved = JSON.parse(sessionStorage.getItem(historyKey));
        } catch {
            return;
        }
        if (!Array.isArray(saved?.turns)) {
            return;
        }
        turns = saved.turns.slice(-maxTurns).filter(turn =>
            typeof turn?.question === 'string' && typeof turn.reply === 'string');
        messages.querySelectorAll('.impro-ai-message').forEach(row => row.remove());
        for (const turn of turns) {
            addMessage('Вы', turn.question);
            addMessage('IMPRO', turn.reply, turn.links);
        }
        scrollToLatest();
    }

    restoreHistory();
    window.addEventListener('pagehide', () => {
        saveHistory();
        pendingRequest?.controller.abort();
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) {
            restoreHistory();
        }
    });

    function showTyping() {
        const row = addMessage('IMPRO', '');
        row.classList.add('impro-ai-typing');
        row.setAttribute('aria-label', 'IMPRO печатает ответ');
        for (let index = 0; index < 3; index++) {
            row.append(document.createElement('span'));
        }
        scrollToLatest();
        return row;
    }

    function showStatus(text) {
        status.textContent = text;
        status.hidden = text === '';
    }

    function renderLead(data) {
        if (!lead || panel.hidden || !Object.hasOwn(data, 'draft')) {
            return;
        }
        if (data.draft?.id !== activeDraft?.id) {
            lead.querySelector('#impro-ai-contact').value = '';
            lead.querySelector('#impro-ai-summary').value = data.draft?.summary || '';
        }
        activeDraft = data.draft;
        lead.hidden = !activeDraft;
        if (activeDraft) {
            const channel = lead.querySelector('#impro-ai-channel');
            if (activeDraft.channel) {
                channel.value = activeDraft.channel;
            }
            lead.querySelector('[data-impro-ai-lead-summary]').textContent = activeDraft.summary;
            lead.querySelector('[data-impro-ai-lead-summary]').hidden = !activeDraft.value;
            lead.querySelector('[data-impro-ai-lead-confirm]').hidden = !activeDraft.value;
            lead.querySelector('[data-impro-ai-lead-edit]').hidden = Boolean(activeDraft.value);
            lead.querySelector('[data-impro-ai-lead-contact]').textContent = activeDraft.value
                ? 'Куда ответить — ' + channel.selectedOptions[0].textContent + ' · ' + activeDraft.value : '';
        }
        receipt.hidden = !data.receipt || Boolean(data.receipt.automatic);
        receipt.textContent = !receipt.hidden
            ? data.receipt.message || 'Заявка №' + data.receipt.id + ' принята. Канал для ответа — ' + data.receipt.channel + '.'
            : '';
    }

    async function sendAction(action, fields = {}) {
        if (actionPending || pendingRequest) {
            return;
        }
        actionPending = true;
        const buttons = lead.querySelectorAll('button');
        buttons.forEach(button => { button.disabled = true; });
        try {
            const body = new URLSearchParams({ action, sessid: form.elements.sessid.value, ...fields });
            const response = await fetch(form.action, { method: 'POST', body });
            const data = await response.json();
            if (!response.ok) {
                showStatus(data.error || 'Не удалось выполнить действие. Попробуйте ещё раз.');
                return;
            }
            showStatus(action === 'submit' && data.receipt ? '' : data.reply || '');
            renderLead(data);
        } catch {
            showStatus('Не удалось выполнить действие. Проверьте подключение и повторите попытку.');
        } finally {
            actionPending = false;
            buttons.forEach(button => { button.disabled = false; });
        }
    }

    if (lead) {
        const input = lead.querySelector('#impro-ai-contact');
        const summary = lead.querySelector('#impro-ai-summary');
        const channel = lead.querySelector('#impro-ai-channel');
        lead.querySelector('[data-impro-ai-lead-review]').addEventListener('click', () => {
            if (activeDraft) {
                sendAction('edit', { draftId: activeDraft.id, channel: channel.value, contact: input.value, summary: summary.value });
            }
        });
        lead.querySelector('[data-impro-ai-lead-change]').addEventListener('click', () => {
            input.value = activeDraft?.value || '';
            summary.value = activeDraft?.summary || '';
            lead.querySelector('[data-impro-ai-lead-summary]').hidden = true;
            lead.querySelector('[data-impro-ai-lead-confirm]').hidden = true;
            lead.querySelector('[data-impro-ai-lead-edit]').hidden = false;
            input.focus();
        });
        lead.querySelector('[data-impro-ai-lead-submit]').addEventListener('click', () => {
            if (activeDraft) {
                sendAction('submit', { draftId: activeDraft.id });
            }
        });
        lead.querySelector('[data-impro-ai-lead-cancel]').addEventListener('click', () => sendAction('cancel'));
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
        if (send.disabled || actionPending || text === '') {
            return;
        }

        const body = new URLSearchParams(new FormData(form));
        body.set('message', text);
        body.set('page', window.location.pathname);
        if (window.location.pathname.startsWith('/services/')) {
            body.set('pageServiceId', window.location.pathname);
        }
        const restoreComposerFocus = desktopInput.matches && document.activeElement === send;
        send.disabled = true;
        showStatus('');
        const questionRow = addMessage('Вы', 'Сообщение отправляется…');
        const typing = showTyping();
        message.value = '';
        const request = { controller: new AbortController() };
        pendingRequest = request;
        if (!desktopInput.matches) {
            message.blur();
        }

        try {
            const response = await fetch(form.action, { method: 'POST', body, signal: request.controller.signal });
            const isJson = response.headers.get('Content-Type')?.includes('application/json');
            if (!isJson && (response.status === 413 || response.status === 429)) {
                showStatus(response.status === 413 ? 'Запрос слишком большой. Сократите сообщение.'
                    : 'Сейчас слишком много запросов. Попробуйте позже.');
                return;
            }
            const data = await response.json();
            renderLead(data);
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

            const question = typeof data.displayQuestion === 'string' ? data.displayQuestion : 'Сообщение';
            questionRow.replaceChildren(questionRow.firstChild, document.createTextNode(question));
            const links = data.links ?? data.link;
            addMessage('IMPRO', data.reply, links);
            turns.push({ question, reply: data.reply, links });
            turns = turns.slice(-maxTurns);
            pendingRequest = null;
            saveHistory();
        } catch {
            if (!request.controller.signal.aborted) {
                showStatus('Не удалось получить ответ. Проверьте подключение и повторите попытку.');
            }
        } finally {
            typing.remove();
            if (pendingRequest === request) {
                pendingRequest = null;
                questionRow.remove();
                if (!message.value) {
                    message.value = text;
                }
            }
            scrollToLatest();
            send.disabled = false;
            if (restoreComposerFocus && !panel.hidden
                && (document.activeElement === send || document.activeElement === document.body)) {
                message.focus({preventScroll: true});
            }
        }
    });
})();
