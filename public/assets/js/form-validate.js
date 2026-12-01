/**
 * Kiểm tra dữ liệu form ngay trên trình duyệt, báo lỗi dưới từng ô trước khi gửi lên máy chủ.
 *
 * Cách dùng: thêm data-validate vào <form>, và data-rules vào từng ô cần kiểm tra, cú pháp giống
 * Validator.php ở máy chủ, ví dụ:
 *     <input name="email" data-rules="required|email|max:191">
 * Nhãn trong câu báo lỗi lấy từ data-label, nếu không có thì lấy chữ trong <label for="...">.
 *
 * Câu báo lỗi giống hệt Validator.php để người dùng thấy cùng một thông báo dù lỗi bắt ở đâu.
 * Máy chủ VẪN kiểm tra lại toàn bộ (người dùng có thể tắt JavaScript hoặc gửi request bằng công cụ khác),
 * phần này chỉ giúp báo lỗi nhanh, không phải lớp bảo vệ.
 */
(function () {
    'use strict';

    // ---- Các biểu thức chính quy (regex) dùng để kiểm tra ----

    // Email: phần tên (chữ, số, . _ % + -) @ tên miền có ít nhất một dấu chấm, đuôi từ 2 chữ cái
    const EMAIL_RE = /^[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/;

    // Họ tên: các từ cách nhau một khoảng trắng, mỗi từ bắt đầu bằng chữ in hoa (\p{Lu}),
    // phía sau là chữ thường (\p{Ll}). \p{M} cho phép dấu tiếng Việt gõ tách rời (bộ gõ trên macOS).
    // Cờ u để \p{...} hiểu chữ có dấu như "Đ", "Ư", "ễ".
    const NAME_RE = /^\p{Lu}\p{M}*(\p{Ll}\p{M}*)*( \p{Lu}\p{M}*(\p{Ll}\p{M}*)*)*$/u;

    // Mật khẩu: có ít nhất một chữ cái Latin và ít nhất một chữ số
    const HAS_LETTER_RE = /[A-Za-z]/;
    const HAS_DIGIT_RE = /\d/;

    // Số tiền: chỉ gồm chữ số, cho phép dấu chấm/phẩy/khoảng trắng ngăn cách hàng nghìn (1.250.000)
    const MONEY_RE = /^[\d., ]+$/;
    const MONEY_MAX = 10000000000; // 10 tỷ đồng (BR-01)

    // Ngày dạng YYYY-MM-DD (giá trị của <input type="date">)
    const DATE_RE = /^(\d{4})-(\d{2})-(\d{2})$/;

    // Số nguyên (có thể âm)
    const INT_RE = /^-?\d+$/;

    /** Đếm số ký tự theo Unicode (chữ có dấu tính là 1 ký tự), khớp với mb_strlen() của PHP */
    function length(value) {
        return Array.from(value).length;
    }

    /** Ngày có thật trên lịch không (loại 2026-02-30) */
    function isDate(value) {
        const m = DATE_RE.exec(value);
        if (!m) return false;
        const d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
        return d.getFullYear() === Number(m[1]) && d.getMonth() === Number(m[2]) - 1 && d.getDate() === Number(m[3]);
    }

    /** Ngày hôm nay theo giờ máy người dùng (YYYY-MM-DD). Dùng todayISO() của app.js nếu có */
    function today() {
        if (typeof window.todayISO === 'function') return window.todayISO();
        const d = new Date();
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    }

    /** Giá trị của một ô theo tên (dùng cho luật same:, after_or_equal:) */
    function valueOf(form, name) {
        const el = form.elements[name];
        return el && typeof el.value === 'string' ? el.value.trim() : '';
    }

    /**
     * Kiểm tra một luật. Trả về câu báo lỗi, hoặc null nếu hợp lệ.
     * Mỗi nhánh tương ứng một luật trong Validator::check() của PHP.
     */
    function checkRule(rule, arg, value, label, form) {
        switch (rule) {
            case 'required':
                return value === '' ? `${label} không được để trống.` : null;
            case 'email':
                return EMAIL_RE.test(value) ? null : `${label} không hợp lệ.`;
            case 'min':
                return length(value) >= Number(arg) ? null : `${label} phải có ít nhất ${arg} ký tự.`;
            case 'max':
                return length(value) <= Number(arg) ? null : `${label} tối đa ${arg} ký tự.`;
            case 'int':
                return INT_RE.test(value) ? null : `${label} phải là số nguyên.`;
            case 'money': {
                const digits = value.replace(/[., ]/g, '');
                const ok = MONEY_RE.test(value) && digits !== '' && Number(digits) >= 1 && Number(digits) <= MONEY_MAX;
                return ok ? null : `${label} phải là số nguyên dương, tối đa 10.000.000.000 ₫.`;
            }
            case 'date':
                return isDate(value) ? null : `${label} không đúng định dạng ngày.`;
            case 'not_future':
                return isDate(value) && value <= today() ? null : `${label} không được sau ngày hôm nay.`;
            case 'after_or_equal': {
                // Ví dụ ngày về phải bằng hoặc sau ngày đi. Ô kia trống thì để máy chủ báo
                const other = valueOf(form, arg);
                return other === '' || value >= other ? null : (form.elements[arg] && form.elements[arg].dataset.afterMessage) || `${label} không hợp lệ.`;
            }
            case 'in':
                return String(arg).split(',').includes(value) ? null : `${label} không hợp lệ.`;
            case 'same':
                return value === valueOf(form, arg) ? null : `${label} không khớp.`;
            case 'password':
                return HAS_LETTER_RE.test(value) && HAS_DIGIT_RE.test(value) ? null : `${label} phải có cả chữ và số.`;
            case 'name':
                // Gộp nhiều khoảng trắng thành một trước khi so với regex (máy chủ cũng làm vậy)
                return NAME_RE.test(value.replace(/\s+/g, ' ')) ? null : `${label} phải viết hoa chữ cái đầu mỗi từ và chỉ gồm chữ cái.`;
            default:
                return null; // luật chỉ có ở máy chủ thì bỏ qua
        }
    }

    /** Nhãn của ô: data-label, hoặc chữ trong <label for>, bỏ dấu * và khoảng trắng thừa */
    function labelOf(input) {
        if (input.dataset.label) return input.dataset.label;
        const label = input.id && input.form.querySelector(`label[for="${CSS.escape(input.id)}"]`);
        return label ? label.textContent.replace(/[*:]/g, '').trim() : input.name;
    }

    /** Kiểm tra một ô theo data-rules; trả về câu lỗi đầu tiên hoặc null (giống máy chủ: mỗi ô chỉ báo 1 lỗi) */
    function validateField(input) {
        const value = (input.value || '').trim();
        const label = labelOf(input);
        for (const part of input.dataset.rules.split('|')) {
            const [rule, arg] = part.split(/:(.*)/s);
            // Ô không bắt buộc mà bỏ trống thì bỏ qua các luật còn lại
            if (rule !== 'required' && value === '') return null;
            const message = checkRule(rule, arg, value, label, input.form);
            if (message) return message;
        }
        return null;
    }

    /**
     * Chỗ hiện lỗi của một ô:
     * 1. phần tử [data-error-for="tên ô"] nếu view đã có sẵn (hộp thoại giao dịch),
     * 2. div.invalid-feedback ngay sau ô (do máy chủ in ra khi trang tải lại),
     * 3. nếu chưa có thì tạo mới, đặt sau ô (hoặc sau cả .input-group).
     */
    function feedbackFor(input) {
        const form = input.form;
        const holder = form.querySelector(`[data-error-for="${CSS.escape(input.name)}"]`);
        if (holder) return holder;
        const anchor = input.closest('.input-group') || input;
        let next = anchor.nextElementSibling;
        while (next && next.classList.contains('form-text')) next = next.nextElementSibling;
        if (next && next.classList.contains('invalid-feedback')) return next;
        const div = document.createElement('div');
        div.className = 'invalid-feedback';
        (anchor.nextElementSibling && anchor.nextElementSibling.classList.contains('form-text') ? anchor.nextElementSibling : anchor).after(div);
        return div;
    }

    function showError(input, message) {
        const fb = feedbackFor(input);
        input.classList.toggle('is-invalid', !!message);
        input.setAttribute('aria-invalid', message ? 'true' : 'false');
        fb.textContent = message || '';
        // Lỗi do máy chủ in ra có class d-block; ô nằm trong .input-group cũng cần d-block mới hiện
        fb.classList.toggle('d-block', !!message);
        if (fb.id === '') fb.id = `${input.id || input.name}-error`;
        if (message) input.setAttribute('aria-describedby', fb.id);
    }

    function check(input) {
        const message = validateField(input);
        showError(input, message);
        return message;
    }

    /** Kiểm tra cả form; trả về true nếu không có lỗi. Dùng được từ file JS khác: FormValidate.validate(form) */
    function validate(form) {
        let first = null;
        form.querySelectorAll('[data-rules]').forEach(input => {
            if (input.disabled) return;
            if (check(input) && !first) first = input;
        });
        if (first) first.focus();
        return first === null;
    }

    // Gửi form: kiểm tra trước. Chạy ở giai đoạn capture nên chạy trước các xử lý submit khác
    // (vd. transactions.js gửi bằng fetch); có lỗi thì chặn luôn, không gửi lên máy chủ.
    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-validate')) return;
        if (!validate(form)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    // Đang bấm nút gửi thì không kiểm tra lúc rời ô: dòng lỗi chèn vào sẽ đẩy nút xuống dưới con trỏ chuột,
    // cú bấm rơi ra ngoài nút và form không được gửi. Bấm gửi thì validate() đã kiểm tra tất cả các ô.
    let pressingSubmit = false;
    document.addEventListener('pointerdown', event => {
        const button = event.target.closest && event.target.closest('button[type="submit"], input[type="submit"]');
        pressingSubmit = !!(button && button.form && button.form.hasAttribute('data-validate'));
    }, true);
    document.addEventListener('click', () => { pressingSubmit = false; }, true);

    // Rời khỏi ô: kiểm tra ô đó. Đang gõ ở ô đang báo lỗi: kiểm tra lại để lỗi tự mất khi sửa đúng
    document.addEventListener('focusout', event => {
        const input = event.target;
        if (pressingSubmit) return;
        if (input.dataset && input.dataset.rules && input.form && input.form.hasAttribute('data-validate') && input.value !== '') {
            check(input);
        }
    });
    document.addEventListener('input', event => {
        const input = event.target;
        if (!input.dataset || !input.dataset.rules || !input.form || !input.form.hasAttribute('data-validate')) return;
        if (input.classList.contains('is-invalid')) check(input);
        // Ô "nhập lại mật khẩu" phụ thuộc ô mật khẩu: sửa ô mật khẩu thì kiểm tra lại ô kia nếu đang báo lỗi
        input.form.querySelectorAll(`[data-rules*="same:${CSS.escape(input.name)}"].is-invalid, [data-rules*="after_or_equal:${CSS.escape(input.name)}"].is-invalid`).forEach(check);
    });

    window.FormValidate = { validate, validateField };
})();
