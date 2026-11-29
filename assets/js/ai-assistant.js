document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    const form = document.getElementById('ai-chat-form');
    const input = document.getElementById('ai-message');
    const log = document.getElementById('ai-chat-log');
    const status = document.getElementById('ai-chat-status');
    const sendButton = document.getElementById('ai-send-button');
    const clearButton = document.getElementById('ai-clear-chat');
    const welcome = document.getElementById('ai-welcome');
    if (!form || !input || !log || !status || !sendButton) return;

    const conversation = [];
    const endpoint = form.dataset.endpoint || form.action;

    const appendMessage = (role, text, pending = false) => {
        const row = document.createElement('div');
        row.className = `ai-message-row ${role === 'user' ? 'is-user' : 'is-assistant'}`;
        const label = document.createElement('span');
        label.className = 'ai-message-label';
        label.textContent = role === 'user' ? 'You' : 'Agnes HR Insights';
        const bubble = document.createElement('div');
        bubble.className = 'ai-message-bubble';
        bubble.textContent = text;
        if (pending) bubble.setAttribute('aria-busy', 'true');
        row.append(label, bubble);
        log.append(row);
        log.scrollTop = log.scrollHeight;
        return {row, bubble};
    };

    const setBusy = busy => {
        form.dataset.busy = busy ? '1' : '0';
        input.disabled = busy;
        sendButton.disabled = busy;
        sendButton.setAttribute('aria-busy', busy ? 'true' : 'false');
        sendButton.textContent = busy ? 'Thinking...' : 'Send';
        if (clearButton) clearButton.disabled = busy;
        document.querySelectorAll('[data-ai-prompt]').forEach(button => {
            button.disabled = busy;
        });
    };

    const submitMessage = async text => {
        const message = String(text || '').trim();
        if (!message || message.length > 1200 || form.dataset.busy === '1') return;

        welcome?.setAttribute('hidden', '');
        document.querySelector('.ai-prompt-list')?.setAttribute('hidden', '');
        status.textContent = '';
        const history = conversation.slice(-6);
        appendMessage('user', message);
        input.value = '';
        setBusy(true);
        const pending = appendMessage('model', 'Thinking…', true);

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': form.dataset.csrfToken || ''
                },
                body: JSON.stringify({message, history})
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok || result.ok !== true || typeof result.reply !== 'string') {
                throw new Error(result.error || 'Gemini could not complete the request.');
            }

            pending.bubble.textContent = result.reply;
            pending.bubble.removeAttribute('aria-busy');
            conversation.push({role: 'user', text: message}, {role: 'model', text: result.reply});
            if (conversation.length > 6) conversation.splice(0, conversation.length - 6);
        } catch (error) {
            pending.row.remove();
            status.textContent = error instanceof Error ? error.message : 'Gemini could not complete the request.';
            input.value = message;
        } finally {
            setBusy(false);
            input.focus();
        }
    };

    form.addEventListener('submit', event => {
        event.preventDefault();
        submitMessage(input.value);
    });

    input.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    document.querySelectorAll('[data-ai-prompt]').forEach(button => {
        button.addEventListener('click', () => submitMessage(button.dataset.aiPrompt));
    });

    clearButton?.addEventListener('click', () => {
        conversation.length = 0;
        log.replaceChildren(welcome);
        welcome?.removeAttribute('hidden');
        document.querySelector('.ai-prompt-list')?.removeAttribute('hidden');
        status.textContent = '';
        input.value = '';
        input.focus();
    });
});
