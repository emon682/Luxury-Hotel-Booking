/* Grand Crest Hotel - shared front-end behaviour (upgraded) */
document.addEventListener('DOMContentLoaded', function () {
    // Mobile sidebar toggle
    var sidebar = document.getElementById('sidebar');
    var toggle = document.getElementById('sidebarToggle');
    var backdrop = document.getElementById('sidebarBackdrop');
    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('open');
        if (backdrop) backdrop.classList.remove('show');
    }
    if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
            if (backdrop) backdrop.classList.toggle('show');
        });
    }
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    // Auto-dismiss alerts after 6 seconds
    document.querySelectorAll('.auto-dismiss').forEach(function (el) {
        setTimeout(function () {
            if (window.bootstrap) {
                bootstrap.Alert.getOrCreateInstance(el).close();
            } else {
                el.remove();
            }
        }, 6000);
    });

    // Confirm dialogs for destructive actions: <form data-confirm="Are you sure?">
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!window.confirm(form.getAttribute('data-confirm'))) ev.preventDefault();
        });
    });

    // Bootstrap client-side validation
    document.querySelectorAll('form.needs-validation').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!form.checkValidity()) {
                ev.preventDefault();
                ev.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // Live booking total estimate: needs #check_in, #check_out and #room_id (data-price on options)
    var ci = document.getElementById('check_in');
    var co = document.getElementById('check_out');
    var room = document.getElementById('room_id');
    var out = document.getElementById('estimate');
    function recalc() {
        if (!ci || !co || !room || !out) return;
        var opt = room.options[room.selectedIndex];
        var price = opt ? parseFloat(opt.getAttribute('data-price') || '0') : 0;
        if (!ci.value || !co.value || !price) { out.textContent = '$0.00'; return; }
        var n = Math.round((new Date(co.value) - new Date(ci.value)) / 86400000);
        if (n <= 0) { out.textContent = 'Check-out must be after check-in'; return; }
        out.textContent = '$' + (n * price).toFixed(2) + '  (' + n + ' night' + (n > 1 ? 's' : '') + ')';
    }
    [ci, co, room].forEach(function (el) { if (el) el.addEventListener('change', recalc); });
    if (ci && co) {
        ci.addEventListener('change', function () {
            if (ci.value) {
                var d = new Date(ci.value); d.setDate(d.getDate() + 1);
                co.min = d.toISOString().slice(0, 10);
                if (co.value && co.value <= ci.value) co.value = '';
            }
        });
    }
    recalc();

    // Live service subtotal: #service_id (data-price) and #quantity
    var svc = document.getElementById('service_id');
    var qty = document.getElementById('quantity');
    var sub = document.getElementById('svc_subtotal');
    function svcCalc() {
        if (!svc || !qty || !sub) return;
        var opt = svc.options[svc.selectedIndex];
        var p = opt ? parseFloat(opt.getAttribute('data-price') || '0') : 0;
        var q = parseInt(qty.value || '0', 10);
        sub.textContent = '$' + (p * (q > 0 ? q : 0)).toFixed(2);
    }
    [svc, qty].forEach(function (el) { if (el) el.addEventListener('input', svcCalc); });
    svcCalc();

    // ---------- Upgrade: premium UI behaviour ----------

    // Sticky navbar turns solid after scrolling
    var nav = document.querySelector('.site-nav');
    var toTop = document.createElement('button');
    toTop.type = 'button';
    toTop.className = 'back-to-top';
    toTop.setAttribute('aria-label', 'Back to top');
    toTop.innerHTML = '<i class="fa-solid fa-chevron-up"></i>';
    toTop.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
    if (nav) document.body.appendChild(toTop);
    function onScroll() {
        var y = window.pageYOffset || document.documentElement.scrollTop;
        if (nav) nav.classList.toggle('scrolled', y > 30);
        toTop.classList.toggle('show', y > 600);
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // Staggered reveal delays inside grids: <div data-stagger> children get increasing delays
    document.querySelectorAll('[data-stagger]').forEach(function (group) {
        Array.prototype.forEach.call(group.children, function (child, i) {
            child.classList.add('reveal');
            child.style.setProperty('--d', (i * 0.09).toFixed(2) + 's');
        });
    });

    // Scroll-reveal animation (IntersectionObserver, no library)
    var reveals = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window && reveals.length) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        reveals.forEach(function (el) { io.observe(el); });
    } else {
        reveals.forEach(function (el) { el.classList.add('in'); });
    }

    // Animated counters: <span data-count="12" data-suffix="+">0</span>
    var counters = document.querySelectorAll('[data-count]');
    function runCounter(el) {
        var target = parseFloat(el.getAttribute('data-count')) || 0;
        var suffix = el.getAttribute('data-suffix') || '';
        var decimals = (el.getAttribute('data-count').split('.')[1] || '').length;
        var start = null, dur = 1400;
        function frame(ts) {
            if (start === null) start = ts;
            var p = Math.min((ts - start) / dur, 1);
            var eased = 1 - Math.pow(1 - p, 3);
            el.textContent = (target * eased).toFixed(decimals) + suffix;
            if (p < 1) requestAnimationFrame(frame);
        }
        requestAnimationFrame(frame);
    }
    if ('IntersectionObserver' in window && counters.length) {
        var co2 = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) { runCounter(en.target); co2.unobserve(en.target); }
            });
        }, { threshold: 0.4 });
        counters.forEach(function (el) { co2.observe(el); });
    } else {
        counters.forEach(function (el) { el.textContent = el.getAttribute('data-count') + (el.getAttribute('data-suffix') || ''); });
    }

    // Show / hide password: <button data-toggle-password="#password">
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.querySelector(btn.getAttribute('data-toggle-password'));
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            var icon = btn.querySelector('i');
            if (icon) icon.className = show ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
        });
    });

    // Password strength meter: <input data-pw-meter="#meterId"> with <div class="pw-meter"><span></span></div>
    document.querySelectorAll('[data-pw-meter]').forEach(function (input) {
        var bar = document.querySelector(input.getAttribute('data-pw-meter') + ' span');
        if (!bar) return;
        input.addEventListener('input', function () {
            var v = input.value, score = 0;
            if (v.length >= 8) score++;
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
            if (/[0-9]/.test(v)) score++;
            if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) score++;
            var colors = ['#f04438', '#f79009', '#eab308', '#12b76a', '#039855'];
            bar.style.width = (v ? Math.max(score, 1) * 25 : 0) + '%';
            bar.style.background = colors[Math.min(score, 4)];
        });
    });

    // Loading state on submit buttons (prevents accidental double submits)
    document.querySelectorAll('form[method="post"]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            setTimeout(function () {
                if (ev.defaultPrevented) return;
                var btn = form.querySelector('button[type="submit"]:not([data-no-loading])');
                if (btn) btn.classList.add('btn-loading');
            }, 0);
        });
    });

    // Booking form: show the picture of the selected room
    var preview = document.getElementById('room_preview');
    function updatePreview() {
        if (!preview || !room) return;
        var opt = room.options[room.selectedIndex];
        var img = opt ? opt.getAttribute('data-img') : '';
        if (img) preview.src = img;
    }
    if (room) room.addEventListener('change', updatePreview);
    updatePreview();
});
