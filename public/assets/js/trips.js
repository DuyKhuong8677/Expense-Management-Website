/**
 * Trang chi tiết chuyến đi: nút "Chọn hết" và "Bỏ hết" cho danh sách người cùng chịu một khoản chi.
 */
(function () {
    'use strict';

    const form = document.getElementById('expenseForm');
    if (!form) {
        return;
    }

    function setAll(checked) {
        form.querySelectorAll('input[name="shares[]"]').forEach(box => { box.checked = checked; });
    }

    form.querySelector('[data-shares-all]')?.addEventListener('click', () => setAll(true));
    form.querySelector('[data-shares-none]')?.addEventListener('click', () => setAll(false));
})();
