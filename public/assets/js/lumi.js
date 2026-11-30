/**
 * Lumi, chú heo đất mascot của website. Bấm vào để trò chuyện, kéo để di chuyển,
 * bấm đúp để cho ăn xu, rê chuột thì mắt nhìn theo. Có thể thu nhỏ hoặc tắt tiếng.
 * Trạng thái (vị trí, ẩn, tắt tiếng, số xu) lưu trong localStorage của trình duyệt.
 */
(function () {
    'use strict';

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const store = {
        get(key, fallback) {
            try {
                const v = localStorage.getItem('lumi_' + key);
                return v === null ? fallback : JSON.parse(v);
            } catch (e) {
                return fallback;
            }
        },
        set(key, value) {
            try {
                localStorage.setItem('lumi_' + key, JSON.stringify(value));
            } catch (e) { /* trình duyệt chặn lưu trữ thì bỏ qua */ }
        },
    };

    /* ---------- Lời thoại ---------- */
    const path = window.location.pathname;
    const pageTips = [
        [/\/tong-quan/, ['Đây là bức tranh tháng này của bạn. Khoản chi nào to nhất, nhìn biểu đồ tròn là thấy ngay.', 'Thanh ngân sách chuyển vàng nghĩa là bạn đã chi hơn 80% hạn mức đó rồi nhé.']],
        [/\/giao-dich/, ['Mẹo nhỏ: ghi chú ngắn như "cơm trưa" giúp tìm lại giao dịch rất nhanh.', 'Bạn có thể sắp xếp theo số tiền để thấy khoản chi lớn nhất tháng.']],
        [/\/vi/, ['Chuyển tiền giữa các ví không tính là thu hay chi, tổng tài sản vẫn giữ nguyên.', 'Tách ví "Tiết kiệm" riêng sẽ đỡ lỡ tay tiêu mất.']],
        [/\/ngan-sach/, ['Đặt ngân sách vừa sức thôi. Quá chặt thì khó giữ, quá lỏng thì như không có.', 'Tháng mới, bấm "Sao chép tháng trước" để khỏi đặt lại từ đầu.']],
        [/\/bao-cao/, ['Xem 12 tháng để thấy mình hay chi nhiều vào dịp nào trong năm.']],
        [/\/danh-muc/, ['Danh mục càng gọn càng dễ nhìn. Khoảng 8 đến 12 danh mục là vừa đẹp.']],
        [/\/tai-khoan/, ['Nhớ đặt mật khẩu có cả chữ lẫn số nhé.']],
        [/\/(dang-nhap|dang-ky)/, ['Đăng ký xong là có sẵn ví "Tiền mặt" để ghi ngay.']],
        [/\/lien-he/, ['Bạn có ý tưởng hay? Kể cho nhóm nghe nhé, mình sẽ chuyển lời.']],
    ];
    const generalTips = [
        'Ghi ngay khi vừa tiêu, đừng để cuối ngày mới nhớ. Dễ quên lắm!',
        'Khoản nhỏ lặp lại mỗi ngày thường là nơi tiền "bay" nhiều nhất.',
        'Mỗi tháng thử để dành một khoản trước, rồi mới chi phần còn lại.',
        'Chi tiêu không có đúng sai, quan trọng là mình biết tiền đi đâu.',
        'Lumi nghĩa là ánh sáng. Mình sẽ soi rõ từng khoản chi cùng bạn!',
    ];
    const tickles = ['Hihi nhột quá!', 'Ụt ịt! Đừng chọc nữa mà.', 'Leng keng!', 'Mình là heo đất chứ không phải bóng cao su đâu.'];
    const dizzy = ['Chóng mặt quá... xoay vòng vòng...', 'Dừng lại đi, mình choáng rồi!'];
    const sleepy = ['Zzz... Lumi ngủ một chút...'];
    const wake = ['Ưm... mình dậy rồi đây!', 'Hả? Có gì thế?'];

    function greeting() {
        const h = new Date().getHours();
        const when = h < 11 ? 'Chào buổi sáng' : h < 14 ? 'Chào buổi trưa' : h < 18 ? 'Chào buổi chiều' : 'Chào buổi tối';
        return when + '! Mình là Lumi. Bấm vào mình để nghe mẹo nhé.';
    }

    function pick(list) {
        return list[Math.floor(Math.random() * list.length)];
    }

    function nextTip() {
        const here = pageTips.find(([re]) => re.test(path));
        const pool = here && Math.random() < 0.65 ? here[1] : generalTips;
        return pick(pool);
    }

    /* ---------- Giao diện ---------- */
    const SVG = `
<svg class="lumi-svg" viewBox="0 0 120 100" aria-hidden="true" focusable="false">
  <g class="lumi-tail"><path d="M103 54c11-5 9-15 2-15-5 0-5 6-1 6" fill="none" stroke="#E88A98" stroke-width="4" stroke-linecap="round"/></g>
  <rect class="lumi-leg" x="32" y="76" width="14" height="16" rx="6" fill="#E88A98" stroke="var(--lumi-line)" stroke-width="2"/>
  <rect class="lumi-leg" x="74" y="76" width="14" height="16" rx="6" fill="#E88A98" stroke="var(--lumi-line)" stroke-width="2"/>
  <path d="M30 32 36 11 54 26Z" fill="#F28FA0" stroke="var(--lumi-line)" stroke-width="2" stroke-linejoin="round"/>
  <path d="M90 32 84 11 66 26Z" fill="#F28FA0" stroke="var(--lumi-line)" stroke-width="2" stroke-linejoin="round"/>
  <ellipse cx="60" cy="56" rx="45" ry="33" fill="#F6A5B0" stroke="var(--lumi-line)" stroke-width="2"/>
  <rect x="51" y="23" width="18" height="5" rx="2.5" fill="#B04A5E" stroke="var(--lumi-line)" stroke-width="1.5"/>
  <ellipse cx="31" cy="64" rx="6" ry="3.6" fill="#F06B86" opacity=".45"/>
  <ellipse cx="89" cy="64" rx="6" ry="3.6" fill="#F06B86" opacity=".45"/>
  <g class="lumi-eye lumi-eye-l"><circle cx="42" cy="50" r="7.5" fill="#fff" stroke="var(--lumi-line)" stroke-width="1.6"/><g class="lumi-pupil"><circle cx="42" cy="50" r="3.8" fill="var(--lumi-line)"/><circle cx="43.2" cy="48.6" r="1.3" fill="#fff"/></g></g>
  <g class="lumi-eye lumi-eye-r"><circle cx="78" cy="50" r="7.5" fill="#fff" stroke="var(--lumi-line)" stroke-width="1.6"/><g class="lumi-pupil"><circle cx="78" cy="50" r="3.8" fill="var(--lumi-line)"/><circle cx="79.2" cy="48.6" r="1.3" fill="#fff"/></g></g>
  <path class="lumi-eye-closed" d="M35 51q7 6 14 0M71 51q7 6 14 0" fill="none" stroke="var(--lumi-line)" stroke-width="2" stroke-linecap="round"/>
  <ellipse cx="60" cy="63" rx="14" ry="10" fill="#F28FA0" stroke="var(--lumi-line)" stroke-width="2"/>
  <ellipse cx="55" cy="63" rx="2" ry="3.2" fill="#9B3F52"/>
  <ellipse cx="65" cy="63" rx="2" ry="3.2" fill="#9B3F52"/>
  <path class="lumi-mouth" d="M54 74q6 5 12 0" fill="none" stroke="var(--lumi-line)" stroke-width="2" stroke-linecap="round"/>
  <g class="lumi-coin"><circle cx="60" cy="10" r="9" fill="#F7D070" stroke="var(--lumi-line)" stroke-width="2"/><path d="M60 5v10M56 8.5h6a2 2 0 0 1 0 3.5h-4" fill="none" stroke="#B98310" stroke-width="1.6" stroke-linecap="round"/></g>
</svg>`;

    const root = document.createElement('div');
    root.className = 'lumi';
    root.innerHTML = `
<div class="lumi-bubble" role="status" aria-live="polite" hidden></div>
<span class="lumi-zzz" aria-hidden="true">Z<small>z</small><small>z</small></span>
<button class="lumi-pig" type="button" aria-label="Lumi, chú heo đất. Bấm để trò chuyện, bấm đúp để cho ăn xu, kéo để di chuyển.">${SVG}</button>
<div class="lumi-tools">
  <button class="lumi-tool lumi-mute" type="button" aria-pressed="false" title="Tắt hoặc bật tiếng"><i class="ph ph-speaker-high" aria-hidden="true"></i><span class="visually-hidden">Bật tắt tiếng</span></button>
  <button class="lumi-tool lumi-hide" type="button" title="Thu nhỏ Lumi"><i class="ph ph-minus" aria-hidden="true"></i><span class="visually-hidden">Thu nhỏ Lumi</span></button>
</div>
<button class="lumi-restore" type="button" title="Gọi Lumi ra" hidden><i class="ph ph-lightbulb" aria-hidden="true"></i><span class="visually-hidden">Gọi Lumi ra</span></button>`;
    document.body.appendChild(root);

    const pig = root.querySelector('.lumi-pig');
    const bubble = root.querySelector('.lumi-bubble');
    const muteBtn = root.querySelector('.lumi-mute');
    const hideBtn = root.querySelector('.lumi-hide');
    const restoreBtn = root.querySelector('.lumi-restore');
    const pupils = root.querySelectorAll('.lumi-pupil');

    let muted = store.get('muted', false);
    // Màn hình nhỏ: mặc định thu gọn để heo không che nội dung, bấm nút bóng đèn để gọi ra
    let hidden = store.get('hidden', window.matchMedia('(max-width: 991.98px)').matches);
    let coins = store.get('coins', 0);
    let bubbleTimer = null;
    let sleepTimer = null;
    let asleep = false;
    let recentClicks = [];

    /* ---------- Hiệu ứng ngắn bằng class ---------- */
    function flash(cls, ms) {
        if (reduceMotion) {
            return;
        }
        root.classList.remove(cls);
        void root.offsetWidth; // khởi động lại animation
        root.classList.add(cls);
        setTimeout(() => root.classList.remove(cls), ms);
    }

    // Giọng nói chỉ phát khi người dùng vừa tương tác, vì trình duyệt chặn tự phát tiếng
    let speakUntil = 0;

    function say(text, ms) {
        if (Date.now() < speakUntil) {
            setTimeout(() => speak(text), 350); // chờ tiếng xu rơi xong rồi mới nói
        }
        bubble.textContent = text;
        bubble.hidden = false;
        placeBubble();
        clearTimeout(bubbleTimer);
        bubbleTimer = setTimeout(() => { bubble.hidden = true; }, ms || Math.max(3500, text.length * 70));
    }

    function placeBubble() {
        const rect = root.getBoundingClientRect();
        root.classList.toggle('bubble-left', rect.left < 230);
        root.classList.toggle('bubble-below', rect.top < 130);
    }

    /* ---------- Âm thanh đồng xu rơi tạo bằng Web Audio, không cần file ---------- */
    let audio = null;
    let master = null;

    /* Trình duyệt chỉ cho phát âm thanh sau một thao tác của người dùng, nên mở khóa ngay lúc bấm chuột */
    function unlockAudio() {
        try {
            if (!audio) {
                audio = new (window.AudioContext || window.webkitAudioContext)();
                master = audio.createGain();
                master.gain.value = 0.9;
                const comp = audio.createDynamicsCompressor();
                master.connect(comp);
                comp.connect(audio.destination);
            }
            if (audio.state !== 'running') {
                audio.resume();
            }
        } catch (e) { /* không có Web Audio thì thôi */ }
    }

    /* Tiếng "keng" của đồng xu: vài âm kim loại (tỉ lệ tần số không nguyên) tắt nhanh, kèm tiếng chạm lách cách lúc đầu */
    let noiseBuf = null;
    function clink(t0, vol, pitch) {
        const base = 2350 * pitch;
        const partials = [
            { ratio: 1.0, gain: 1.0, decay: 0.32 },
            { ratio: 2.76, gain: 0.55, decay: 0.2 },
            { ratio: 5.4, gain: 0.3, decay: 0.1 },
            { ratio: 8.93, gain: 0.15, decay: 0.06 },
        ];
        partials.forEach(p => {
            const osc = audio.createOscillator();
            const g = audio.createGain();
            osc.type = 'sine';
            osc.frequency.value = base * p.ratio;
            g.gain.setValueAtTime(0.0001, t0);
            g.gain.exponentialRampToValueAtTime(vol * p.gain * 0.4, t0 + 0.002);
            g.gain.exponentialRampToValueAtTime(0.0001, t0 + p.decay);
            osc.connect(g);
            g.connect(master);
            osc.start(t0);
            osc.stop(t0 + p.decay + 0.02);
        });

        // Tiếng chạm khô rất ngắn ở đầu mỗi lần xu va vào mặt cứng
        if (!noiseBuf) {
            noiseBuf = audio.createBuffer(1, Math.floor(audio.sampleRate * 0.03), audio.sampleRate);
            const data = noiseBuf.getChannelData(0);
            for (let i = 0; i < data.length; i++) {
                data[i] = (Math.random() * 2 - 1) * (1 - i / data.length);
            }
        }
        const noise = audio.createBufferSource();
        const hp = audio.createBiquadFilter();
        const ng = audio.createGain();
        noise.buffer = noiseBuf;
        hp.type = 'highpass';
        hp.frequency.value = 4500;
        ng.gain.value = vol * 0.5;
        noise.connect(hp);
        hp.connect(ng);
        ng.connect(master);
        noise.start(t0);
    }

    /* Tiếng "bịch" trầm khi xu rơi xuống đáy heo đất */
    function thud(t0) {
        const osc = audio.createOscillator();
        const g = audio.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(190, t0);
        osc.frequency.exponentialRampToValueAtTime(70, t0 + 0.12);
        g.gain.setValueAtTime(0.0001, t0);
        g.gain.exponentialRampToValueAtTime(0.7, t0 + 0.005);
        g.gain.exponentialRampToValueAtTime(0.0001, t0 + 0.14);
        osc.connect(g);
        g.connect(master);
        osc.start(t0);
        osc.stop(t0 + 0.16);
    }

    /* Xu rơi: nảy vài lần, mỗi lần nhỏ và nhanh hơn. inBank = true thì kết thúc bằng tiếng bịch trong heo đất */
    function coinSound(inBank) {
        if (muted) {
            return;
        }
        try {
            unlockAudio();
            const start = () => {
                const t = audio.currentTime + 0.02;
                const bounces = [[0, 1.0, 1.0], [0.13, 0.62, 1.07], [0.22, 0.38, 0.96], [0.28, 0.22, 1.04], [0.32, 0.12, 1.0]];
                bounces.forEach(([dt, vol, pitch]) => clink(t + dt, vol, pitch));
                if (inBank) {
                    // Bắt đầu rơi vào khe, chạm đáy sau một nhịp
                    clink(t + 0.42, 0.5, 0.85);
                    thud(t + 0.5);
                }
            };
            if (audio.state === 'running') {
                start();
            } else {
                audio.resume().then(start).catch(() => { /* bị chặn thì im lặng */ });
            }
        } catch (e) { /* không phát được âm thanh thì thôi */ }
    }

    /* ---------- Giọng nói: đọc lời thoại bằng giọng tiếng Việt có sẵn của máy (nếu có) ---------- */
    let viVoice = null;
    function findVoice() {
        if (!('speechSynthesis' in window)) {
            return;
        }
        const voices = window.speechSynthesis.getVoices();
        viVoice = voices.find(v => /^vi/i.test(v.lang)) || null;
    }
    if ('speechSynthesis' in window) {
        findVoice();
        window.speechSynthesis.addEventListener('voiceschanged', findVoice);
    }

    function speak(text) {
        if (muted || !viVoice || !('speechSynthesis' in window)) {
            return;
        }
        try {
            window.speechSynthesis.cancel();
            const u = new SpeechSynthesisUtterance(text);
            u.voice = viVoice;
            u.lang = viVoice.lang;
            u.pitch = 1.7;   // giọng cao, nghe như nhân vật hoạt hình
            u.rate = 1.1;
            u.volume = 1;
            window.speechSynthesis.speak(u);
        } catch (e) { /* bỏ qua */ }
    }

    /* ---------- Ngủ và thức ---------- */
    function resetSleepTimer() {
        clearTimeout(sleepTimer);
        sleepTimer = setTimeout(fallAsleep, 75000);
    }

    function fallAsleep() {
        if (hidden || document.hidden) {
            resetSleepTimer();
            return;
        }
        asleep = true;
        root.classList.add('is-sleep');
        say(pick(sleepy), 2500);
    }

    function wakeUp(silent) {
        if (asleep) {
            asleep = false;
            root.classList.remove('is-sleep');
            if (!silent) {
                say(pick(wake), 2500);
            }
        }
        resetSleepTimer();
    }

    /* ---------- Tương tác ---------- */
    function onPoke() {
        const wasAsleep = asleep;
        wakeUp(true);
        const now = Date.now();
        recentClicks = recentClicks.filter(t => now - t < 1800).concat(now);
        flash('is-hop', 600);
        coinSound(false);

        if (wasAsleep) {
            say(pick(wake));
        } else if (recentClicks.length >= 6) {
            recentClicks = [];
            flash('is-dizzy', 1400);
            say(pick(dizzy));
        } else if (recentClicks.length >= 3) {
            say(pick(tickles), 2200);
        } else {
            say(nextTip());
        }
    }

    function feed() {
        wakeUp(true);
        coins += 1;
        store.set('coins', coins);
        flash('is-feed', 1100);
        flash('is-happy', 1100);
        setTimeout(() => coinSound(true), 600);
        say('Cảm ơn bạn! Lumi đã nhận ' + coins + ' xu rồi nè.', 3200);
    }

    /* Phân biệt bấm, bấm đúp và kéo */
    let drag = null;
    let clickTimer = null;

    pig.addEventListener('pointerdown', e => {
        if (e.button !== 0) {
            return;
        }
        unlockAudio();
        speakUntil = Date.now() + 2500;
        const rect = root.getBoundingClientRect();
        drag = { x: e.clientX, y: e.clientY, left: rect.left, top: rect.top, moved: false, id: e.pointerId };
        pig.setPointerCapture(e.pointerId);
    });

    pig.addEventListener('pointermove', e => {
        if (!drag || e.pointerId !== drag.id) {
            return;
        }
        const dx = e.clientX - drag.x;
        const dy = e.clientY - drag.y;
        if (!drag.moved && Math.hypot(dx, dy) > 6) {
            drag.moved = true;
            root.classList.add('is-dragging');
            wakeUp(true);
        }
        if (drag.moved) {
            setPosition(drag.left + dx, drag.top + dy);
        }
    });

    function endDrag(e) {
        if (!drag || e.pointerId !== drag.id) {
            return;
        }
        const moved = drag.moved;
        drag = null;
        root.classList.remove('is-dragging');
        if (moved) {
            const rect = root.getBoundingClientRect();
            store.set('pos', { left: rect.left, top: rect.top });
            say('Wow, bay cao quá! Chỗ này ngắm đẹp đấy.', 2400);
            flash('is-hop', 500);
            return;
        }
        // Bấm: chờ xem có bấm lần hai (bấm đúp) không
        if (clickTimer) {
            clearTimeout(clickTimer);
            clickTimer = null;
            feed();
        } else {
            clickTimer = setTimeout(() => {
                clickTimer = null;
                onPoke();
            }, 260);
        }
    }
    pig.addEventListener('pointerup', endDrag);
    pig.addEventListener('pointercancel', endDrag);

    // Bàn phím: Enter hoặc Space đã sinh sự kiện click; chỉ xử lý khi không phải chuột
    pig.addEventListener('keydown', e => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            unlockAudio();
            speakUntil = Date.now() + 2500;
            onPoke();
        }
    });

    /* Mắt nhìn theo con trỏ */
    let eyeFrame = false;
    document.addEventListener('pointermove', e => {
        if (eyeFrame || hidden || asleep) {
            return;
        }
        eyeFrame = true;
        requestAnimationFrame(() => {
            eyeFrame = false;
            const r = pig.getBoundingClientRect();
            const dx = e.clientX - (r.left + r.width / 2);
            const dy = e.clientY - (r.top + r.height * 0.5);
            const d = Math.hypot(dx, dy) || 1;
            const k = Math.min(1, d / 160) * 3;
            pupils.forEach(p => {
                p.style.transform = 'translate(' + (dx / d * k).toFixed(2) + 'px,' + (dy / d * k).toFixed(2) + 'px)';
            });
        });
        resetSleepTimer();
    }, { passive: true });

    /* ---------- Công cụ nhỏ: tắt tiếng, thu nhỏ ---------- */
    function renderMute() {
        muteBtn.setAttribute('aria-pressed', String(muted));
        muteBtn.querySelector('i').className = 'ph ' + (muted ? 'ph-speaker-slash' : 'ph-speaker-high');
    }
    muteBtn.addEventListener('click', () => {
        muted = !muted;
        store.set('muted', muted);
        renderMute();
        if (!muted) {
            coinSound(false);
        }
        say(muted ? 'Được rồi, Lumi sẽ im lặng.' : 'Leng keng! Lumi nói chuyện lại nè.', 2000);
    });

    function renderHidden() {
        root.classList.toggle('is-hidden', hidden);
        pig.hidden = hidden;
        root.querySelector('.lumi-tools').hidden = hidden;
        restoreBtn.hidden = !hidden;
        if (hidden) {
            bubble.hidden = true;
        }
    }
    hideBtn.addEventListener('click', () => {
        hidden = true;
        store.set('hidden', true);
        renderHidden();
    });
    restoreBtn.addEventListener('click', () => {
        hidden = false;
        store.set('hidden', false);
        renderHidden();
        flash('is-hop', 600);
        say('Lumi đây! Nhớ ghi chi tiêu hôm nay nhé.', 2800);
        resetSleepTimer();
    });

    /* ---------- Vị trí ---------- */
    function setPosition(left, top) {
        const w = root.offsetWidth || 100;
        const h = root.offsetHeight || 100;
        const x = Math.min(Math.max(8, left), window.innerWidth - w - 8);
        const y = Math.min(Math.max(8, top), window.innerHeight - h - 8);
        root.style.left = x + 'px';
        root.style.top = y + 'px';
        root.style.right = 'auto';
        root.style.bottom = 'auto';
        placeBubble();
    }

    function restorePosition() {
        const pos = store.get('pos', null);
        if (pos && typeof pos.left === 'number') {
            setPosition(pos.left, pos.top);
        }
    }
    window.addEventListener('resize', () => {
        if (root.style.left) {
            const rect = root.getBoundingClientRect();
            setPosition(rect.left, rect.top);
        }
    });

    /* ---------- Chớp mắt định kỳ ---------- */
    function blinkLoop() {
        if (!asleep && !hidden) {
            root.classList.add('is-blink');
            setTimeout(() => root.classList.remove('is-blink'), 140);
        }
        setTimeout(blinkLoop, 2500 + Math.random() * 3000);
    }

    /* ---------- Khởi động ---------- */
    renderMute();
    renderHidden();
    restorePosition();
    blinkLoop();
    resetSleepTimer();
    root.classList.add('is-ready');

    if (!hidden) {
        setTimeout(() => {
            flash('is-hop', 600);
            // Chỉ chào ở lần mở đầu tiên của mỗi phiên, tránh làm phiền khi chuyển trang
            let greeted = false;
            try { greeted = sessionStorage.getItem('lumi_greeted') === '1'; } catch (e) { /* bỏ qua */ }
            if (!greeted) {
                say(greeting(), 4500);
                try { sessionStorage.setItem('lumi_greeted', '1'); } catch (e) { /* bỏ qua */ }
            }
        }, 900);
    }
})();
