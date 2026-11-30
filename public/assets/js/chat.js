/**
 * Trang Tin nhắn: gửi tin bằng fetch, hỏi tin mới mỗi vài giây, xem tin cũ hơn, tự cuộn xuống cuối.
 * HTML mỗi tin ở đây phải khớp với HTML do app/Views/chat/index.php tạo ra.
 * Dùng api() và toast() trong app.js.
 */
(function () {
    'use strict';

    // Mở lại hộp thoại có lỗi (ví dụ tạo nhóm thiếu tên) sau khi server chuyển trang về
    const reopen = document.querySelector('[data-open-on-load]');
    if (reopen && window.bootstrap) {
        window.bootstrap.Modal.getOrCreateInstance(reopen).show();
    }

    // Chiều cao khung chat = phần màn hình còn lại dưới đầu trang (có thể có thông báo flash phía trên) và trên thanh tab dưới
    const shell = document.querySelector('.chat-shell');
    function fitShell() {
        if (!shell) {
            return;
        }
        const nav = document.getElementById('bottomNav');
        const navHeight = nav && getComputedStyle(nav).display !== 'none' ? nav.offsetHeight + 12 : 0;
        const top = shell.getBoundingClientRect().top + window.scrollY;
        shell.style.height = Math.max(window.innerHeight - top - navHeight - 16, 420) + 'px';
    }
    fitShell();
    window.addEventListener('resize', fitShell);
    // Đóng thông báo flash làm trang co lại, tính lại chiều cao
    document.addEventListener('click', () => requestAnimationFrame(() => setTimeout(fitShell, 50)));

    const box = document.getElementById('chatMessages');
    if (!box) {
        return;
    }

    const conversationId = box.dataset.conversation;
    const me = Number(box.dataset.me);
    const isGroup = box.dataset.group === '1';
    let lastId = Number(box.dataset.lastId) || 0;
    let firstId = Number(box.dataset.firstId) || 0;
    const seen = new Set(Array.from(box.querySelectorAll('.chat-msg')).map(el => Number(el.dataset.id)));

    function scrollToBottom() {
        box.scrollTop = box.scrollHeight;
    }

    function nearBottom() {
        return box.scrollHeight - box.scrollTop - box.clientHeight < 140;
    }

    function lastDate() {
        const all = box.querySelectorAll('.chat-msg');
        return all.length ? all[all.length - 1].dataset.date : '';
    }

    /** Tạo phần tử một tin nhắn. Nội dung gán bằng textContent nên không chèn được HTML. */
    function buildMessage(m) {
        const mine = m.sender_id === me;
        const wrap = document.createElement('div');
        wrap.className = 'chat-msg ' + (mine ? 'mine' : 'other');
        wrap.dataset.id = m.id;
        wrap.dataset.date = m.date;

        if (isGroup && !mine) {
            const who = document.createElement('div');
            who.className = 'chat-sender';
            who.textContent = m.sender_name;
            wrap.appendChild(who);
        }
        const bubble = document.createElement('div');
        bubble.className = 'chat-bubble';
        bubble.textContent = m.body;
        wrap.appendChild(bubble);

        const time = document.createElement('div');
        time.className = 'chat-time';
        time.textContent = m.time;
        wrap.appendChild(time);
        return wrap;
    }

    function daySeparator(date) {
        const el = document.createElement('div');
        el.className = 'chat-day';
        el.textContent = date;
        return el;
    }

    /** Thêm các tin mới vào cuối khung, bỏ qua tin đã có */
    function appendMessages(list, forceScroll) {
        const fresh = list.filter(m => !seen.has(m.id));
        if (!fresh.length) {
            return;
        }
        const stick = forceScroll || nearBottom();
        document.getElementById('chatHint')?.remove();
        let prev = lastDate();
        fresh.forEach(m => {
            if (m.date !== prev) {
                box.appendChild(daySeparator(m.date));
                prev = m.date;
            }
            box.appendChild(buildMessage(m));
            seen.add(m.id);
            lastId = Math.max(lastId, m.id);
        });
        if (!firstId) {
            firstId = fresh[0].id;
        }
        if (stick) {
            scrollToBottom();
        }
    }

    /** Thêm tin cũ vào đầu khung, giữ nguyên vị trí đang đọc */
    function prependMessages(list) {
        const older = list.filter(m => !seen.has(m.id));
        if (!older.length) {
            return;
        }
        const button = document.getElementById('chatOlder');
        const anchor = button ? button.nextSibling : box.firstChild;
        const before = box.scrollHeight;
        const fragment = document.createDocumentFragment();
        let prev = '';
        older.forEach(m => {
            if (m.date !== prev) {
                fragment.appendChild(daySeparator(m.date));
                prev = m.date;
            }
            fragment.appendChild(buildMessage(m));
            seen.add(m.id);
        });
        // Dòng ngày đầu tiên cũ (nếu trùng với ngày tin mới nhất của đợt này) thì bỏ cho khỏi lặp
        const firstOld = anchor && anchor.classList && anchor.classList.contains('chat-day') ? anchor : null;
        if (firstOld && firstOld.textContent === prev) {
            firstOld.remove();
        }
        box.insertBefore(fragment, button ? button.nextSibling : box.firstChild);
        firstId = older[0].id;
        box.scrollTop += box.scrollHeight - before;
    }

    // ---- Lấy tin mới ----
    let polling = false;
    async function poll() {
        if (polling) {
            return;
        }
        polling = true;
        try {
            const data = await api('tin-nhan/' + conversationId + '/tin?sau=' + lastId);
            appendMessages(data.messages, false);
        } catch (e) {
            // Mất mạng hoặc hết phiên: im lặng, lần hỏi sau thử lại (api() tự chuyển về trang đăng nhập khi 401)
        } finally {
            polling = false;
        }
    }

    function schedule() {
        setTimeout(() => {
            poll().finally(schedule);
        }, document.hidden ? 10000 : 2500);
    }
    schedule();
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            poll();
        }
    });

    // ---- Xem tin cũ hơn ----
    const olderButton = document.getElementById('chatOlder');
    if (olderButton) {
        olderButton.addEventListener('click', async () => {
            olderButton.disabled = true;
            try {
                const data = await api('tin-nhan/' + conversationId + '/tin?truoc=' + firstId);
                prependMessages(data.messages);
                if (!data.hasOlder) {
                    olderButton.remove();
                } else {
                    olderButton.disabled = false;
                }
            } catch (e) {
                olderButton.disabled = false;
                toast(e.message, 'danger');
            }
        });
    }

    // ---- Gửi tin ----
    const form = document.getElementById('chatForm');
    if (form) {
        const input = form.querySelector('textarea');
        const button = form.querySelector('button[type="submit"]');

        function grow() {
            input.style.height = 'auto';
            input.style.height = Math.min(input.scrollHeight, 140) + 'px';
        }
        input.addEventListener('input', grow);

        async function send() {
            const body = input.value.trim();
            if (!body || button.disabled) {
                return;
            }
            button.disabled = true;
            try {
                const data = await api('tin-nhan/' + conversationId + '/gui', { method: 'POST', body: { body } });
                input.value = '';
                grow();
                appendMessages([data.message], true);
            } catch (e) {
                toast(e.message, 'danger');
            } finally {
                button.disabled = false;
                input.focus();
            }
        }

        form.addEventListener('submit', event => {
            event.preventDefault();
            send();
        });
        // Enter gửi, Shift+Enter xuống dòng (không gửi khi đang gõ dấu tiếng Việt bằng bộ gõ)
        input.addEventListener('keydown', event => {
            if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
                event.preventDefault();
                send();
            }
        });
    }

    scrollToBottom();
})();
