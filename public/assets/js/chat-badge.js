/**
 * Cập nhật số tin nhắn chưa đọc ở menu (mọi trang sau đăng nhập), mỗi 20 giây khi tab đang mở.
 * Số đỏ nằm trong phần tử có class "chat-nav-badge".
 */
(function () {
    'use strict';

    const badges = document.querySelectorAll('.chat-nav-badge');
    if (!badges.length || typeof api !== 'function') {
        return;
    }

    function render(count) {
        badges.forEach(el => {
            el.textContent = count > 99 ? '99+' : String(count);
            el.hidden = count <= 0;
        });
    }

    async function refresh() {
        if (document.hidden) {
            return;
        }
        try {
            const data = await api('tin-nhan/chua-doc');
            render(Number(data.count) || 0);
        } catch (e) { /* mạng lỗi thì giữ số cũ */ }
    }

    setInterval(refresh, 20000);
    document.addEventListener('visibilitychange', refresh);
})();
