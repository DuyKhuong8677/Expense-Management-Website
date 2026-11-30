/**
 * Hiệu ứng chuyển động: hiện dần khi cuộn tới, số chạy lên, ảnh nền trang chủ trượt nhẹ.
 * Mọi hiệu ứng tắt khi người dùng bật "giảm chuyển động" trong hệ điều hành.
 */
(function () {
    'use strict';

    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce) {
        return;
    }
    document.documentElement.classList.add('js-motion');

    /* ---- Hiện dần khi cuộn tới (các khối bên dưới phần đầu trang chủ) ---- */
    function initReveal() {
        const targets = [];
        document.querySelectorAll('main > section:not(.hero) > .container').forEach(container => {
            container.querySelectorAll(':scope > *').forEach(child => {
                const cols = child.matches('.row') ? child.querySelectorAll(':scope > [class*="col-"]') : [];
                if (cols.length) {
                    cols.forEach((col, i) => targets.push([col, i * 90]));
                } else {
                    targets.push([child, 0]);
                }
            });
        });
        if (!targets.length || !('IntersectionObserver' in window)) {
            return;
        }
        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });

        targets.forEach(([el, delay]) => {
            el.setAttribute('data-reveal', '');
            el.style.transitionDelay = delay + 'ms';
            observer.observe(el);
        });
    }

    /* ---- Số tiền chạy lên ở các thẻ số liệu ---- */
    function countUp(el) {
        const text = el.textContent;
        const match = text.match(/\d[\d.]*/);
        if (!match) {
            return;
        }
        const target = parseInt(match[0].replace(/\./g, ''), 10);
        if (!target || target < 10) {
            return;
        }
        const format = n => Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        const start = performance.now();
        const duration = 800;

        function frame(now) {
            const t = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - t, 3);
            el.textContent = text.replace(match[0], format(target * eased));
            if (t < 1) {
                requestAnimationFrame(frame);
            } else {
                el.textContent = text; // trả đúng chuỗi gốc
            }
        }
        requestAnimationFrame(frame);
    }

    function initCountUp() {
        document.querySelectorAll('.app-content > .row:first-of-type .money, .app-content .money.fs-2, .app-content .money-display, .hero .money').forEach(countUp);
    }

    /* ---- Ảnh nền trang chủ trượt nhẹ theo thanh cuộn ---- */
    function initHeroParallax() {
        const hero = document.querySelector('.hero');
        if (!hero) {
            return;
        }
        let ticking = false;
        function update() {
            const shift = Math.min(window.scrollY, 600) * 0.12;
            hero.style.backgroundPosition = 'center calc(100% + ' + shift.toFixed(1) + 'px)';
            ticking = false;
        }
        window.addEventListener('scroll', () => {
            if (!ticking) {
                ticking = true;
                requestAnimationFrame(update);
            }
        }, { passive: true });
    }

    /* ---- Thanh tiến trình cuộn trang ---- */
    function initScrollProgress() {
        const bar = document.createElement('div');
        bar.className = 'scroll-progress';
        bar.setAttribute('aria-hidden', 'true');
        document.body.appendChild(bar);
        let ticking = false;
        function update() {
            const max = document.documentElement.scrollHeight - window.innerHeight;
            bar.style.transform = 'scaleX(' + (max > 0 ? Math.min(1, window.scrollY / max) : 0) + ')';
            ticking = false;
        }
        window.addEventListener('scroll', () => {
            if (!ticking) {
                ticking = true;
                requestAnimationFrame(update);
            }
        }, { passive: true });
        update();
    }

    /* ---- Gợn sóng khi bấm nút ---- */
    function initRipple() {
        document.addEventListener('pointerdown', event => {
            const btn = event.target.closest('.btn');
            if (!btn || btn.disabled) {
                return;
            }
            const rect = btn.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const dot = document.createElement('span');
            dot.className = 'ripple';
            dot.style.width = dot.style.height = size + 'px';
            dot.style.left = (event.clientX - rect.left - size / 2) + 'px';
            dot.style.top = (event.clientY - rect.top - size / 2) + 'px';
            btn.appendChild(dot);
            dot.addEventListener('animationend', () => dot.remove());
        });
    }

    /* ---- Thẻ nghiêng nhẹ theo chuột (chỉ khi có chuột, không áp dụng cho màn cảm ứng) ---- */
    function initTilt() {
        if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
            return;
        }
        document.querySelectorAll('main section .row > .col-md-4 > .card').forEach(card => {
            card.setAttribute('data-tilt', '');
            card.addEventListener('mousemove', e => {
                const r = card.getBoundingClientRect();
                const px = (e.clientX - r.left) / r.width - 0.5;
                const py = (e.clientY - r.top) / r.height - 0.5;
                card.style.setProperty('--tilt-x', (px * 8).toFixed(2) + 'deg');
                card.style.setProperty('--tilt-y', (-py * 8).toFixed(2) + 'deg');
            });
            card.addEventListener('mouseleave', () => {
                card.style.removeProperty('--tilt-x');
                card.style.removeProperty('--tilt-y');
            });
        });
    }

    function start() {
        initScrollProgress();
        initRipple();
        initTilt();
        initReveal();
        initCountUp();
        initHeroParallax();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
