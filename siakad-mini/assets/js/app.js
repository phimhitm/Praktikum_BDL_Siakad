(function () {
    var savedTheme = localStorage.getItem('siakad_theme');
    if (savedTheme === 'dark') {
        document.documentElement.setAttribute('data-theme', 'dark');
    }
})();

function showToast(message, type) {
    var container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    var item = document.createElement('div');
    item.className = 'toast-item' + (type === 'success' ? ' is-success' : '');
    item.textContent = message;
    container.appendChild(item);

    setTimeout(function () {
        item.style.opacity = '0';
        item.style.transition = 'opacity 0.2s ease';
        setTimeout(function () {
            item.remove();
        }, 220);
    }, 2200);
}

function getChartTheme() {
    var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    return {
        grid: isDark ? '#334155' : '#e2e8f0',
        muted: isDark ? '#94a3b8' : '#64748b',
        text: isDark ? '#f1f5f9' : '#1e293b',
        label: isDark ? '#cbd5e1' : '#334155',
        accent: '#6366f1',
        surface: isDark ? '#1e293b' : '#ffffff'
    };
}

document.addEventListener('DOMContentLoaded', function () {
    // 1. Toggle tema Terang / Gelap
    var themeBtn = document.querySelector('[data-theme-toggle]');
    function syncThemeBtn() {
        if (!themeBtn) return;
        var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        themeBtn.textContent = isDark ? '☀ Terang' : '🌙 Gelap';
    }
    syncThemeBtn();

    if (themeBtn) {
        themeBtn.addEventListener('click', function () {
            var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            if (isDark) {
                document.documentElement.removeAttribute('data-theme');
                localStorage.setItem('siakad_theme', 'light');
            } else {
                document.documentElement.setAttribute('data-theme', 'dark');
                localStorage.setItem('siakad_theme', 'dark');
            }
            syncThemeBtn();
            window.dispatchEvent(new Event('siakad:themechange'));
        });
    }

    // 2. Toggle menu sidebar untuk layar kecil
    var menuToggle = document.querySelector('[data-menu-toggle]');
    var sidebar = document.querySelector('.sidebar');
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
        });
    }

    // 3. Alert flash dengan auto-dismiss
    document.querySelectorAll('.alert').forEach(function (alert) {
        function closeAlert() {
            if (alert.classList.contains('hiding')) return;
            alert.classList.add('hiding');
            setTimeout(function () {
                alert.remove();
            }, 260);
        }

        var btn = alert.querySelector('[data-alert-close]');
        if (btn) {
            btn.addEventListener('click', closeAlert);
        }

        setTimeout(closeAlert, 5000);
    });

    // 4. Kontrol modal native (buka, tutup, auto-focus)
    function openModal(modal) {
        if (!modal) return;
        modal.classList.add('open');
        var firstField = modal.querySelector('input:not([type="hidden"]), select, textarea');
        if (firstField) {
            setTimeout(function () {
                firstField.focus();
            }, 60);
        }
    }

    function closeModal(modal) {
        if (!modal) return;
        modal.classList.remove('open');
    }

    document.querySelectorAll('[data-modal-target]').forEach(function (trigger) {
        trigger.addEventListener('click', function () {
            openModal(document.getElementById(trigger.getAttribute('data-modal-target')));
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            closeModal(btn.closest('.modal'));
        });
    });

    document.querySelectorAll('.modal').forEach(function (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) {
                closeModal(modal);
            }
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal.open').forEach(closeModal);
        }
    });

    // 5. Modal konfirmasi hapus native
    var confirmModal = document.getElementById('modalConfirm');
    var confirmMsg = document.getElementById('modalConfirmMessage');
    var confirmAccept = document.getElementById('modalConfirmAccept');
    var pendingForm = null;

    if (confirmModal && confirmMsg && confirmAccept) {
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                if (form.dataset.confirmed === 'true') {
                    form.dataset.confirmed = '';
                    return;
                }
                e.preventDefault();
                pendingForm = form;
                confirmMsg.textContent = form.getAttribute('data-confirm') || 'Lanjutkan aksi ini?';
                openModal(confirmModal);
            });
        });

        confirmAccept.addEventListener('click', function () {
            if (pendingForm) {
                pendingForm.dataset.confirmed = 'true';
                closeModal(confirmModal);
                pendingForm.submit();
                pendingForm = null;
            }
        });
    }

    // 6. Copy to clipboard chip
    document.querySelectorAll('[data-copy]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.stopPropagation();
            var val = el.getAttribute('data-copy');
            if (!val) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(val).then(function () {
                    showToast('Disalin: ' + val, 'success');
                });
            } else {
                showToast(val, 'success');
            }
        });
    });

    // 7. Tab panel interaktif
    document.querySelectorAll('[data-tab-group]').forEach(function (group) {
        var buttons = group.querySelectorAll('[data-tab-target]');
        var panels = document.querySelectorAll('[data-tab-panel]');
        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = btn.getAttribute('data-tab-target');
                buttons.forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');

                panels.forEach(function (panel) {
                    var name = panel.getAttribute('data-tab-panel');
                    var show = target === 'all' || name === target;
                    panel.classList.toggle('hidden', !show);
                });
            });
        });
    });

    // 8. Animasi count-up pada angka KPI
    document.querySelectorAll('[data-countup]').forEach(function (el) {
        var target = parseInt(el.getAttribute('data-countup'), 10);
        if (isNaN(target) || target <= 0) return;

        var duration = 420;
        var start = performance.now();

        function step(now) {
            var progress = Math.min((now - start) / duration, 1);
            var eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = String(Math.round(target * eased));
            if (progress < 1) {
                requestAnimationFrame(step);
            } else {
                el.textContent = String(target);
            }
        }

        requestAnimationFrame(step);
    });

    // 9. Sorting tabel interaktif saat klik header kolom
    document.querySelectorAll('table[data-sortable]').forEach(function (table) {
        var headers = table.querySelectorAll('thead th.sortable');
        headers.forEach(function (th) {
            var actualIndex = Array.prototype.indexOf.call(th.parentNode.children, th);
            th.addEventListener('click', function () {
                var tbody = table.querySelector('tbody');
                if (!tbody) return;

                var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr')).filter(function (r) {
                    return !r.hasAttribute('data-empty-row');
                });
                if (rows.length === 0) return;

                var isAsc = !th.classList.contains('sort-asc');
                headers.forEach(function (h) {
                    h.classList.remove('sort-asc', 'sort-desc');
                });
                th.classList.add(isAsc ? 'sort-asc' : 'sort-desc');

                rows.sort(function (a, b) {
                    var cellA = a.children[actualIndex];
                    var cellB = b.children[actualIndex];
                    var textA = cellA ? cellA.textContent.trim() : '';
                    var textB = cellB ? cellB.textContent.trim() : '';

                    var numA = parseFloat(textA.replace(/[^0-9.-]/g, ''));
                    var numB = parseFloat(textB.replace(/[^0-9.-]/g, ''));
                    var bothNumeric = textA !== '-' && textB !== '-' && !isNaN(numA) && !isNaN(numB) && /^[\d.,\s-]+$/.test(textA.replace(/SKS/i, '').trim()) && /^[\d.,\s-]+$/.test(textB.replace(/SKS/i, '').trim());

                    var cmp = bothNumeric ? (numA - numB) : textA.localeCompare(textB, 'id');
                    return isAsc ? cmp : -cmp;
                });

                rows.forEach(function (row) {
                    tbody.appendChild(row);
                });
            });
        });
    });
});

/**
 * Menggambar grafik batang atau donut interaktif dengan HTML5 Canvas native.
 */
function renderBarChart(canvasId, options) {
    var canvas = document.getElementById(canvasId);
    if (!canvas) return null;

    var wrap = canvas.parentElement;
    var tooltip = wrap ? wrap.querySelector('.chart-tooltip') : null;
    if (wrap && !tooltip) {
        tooltip = document.createElement('div');
        tooltip.className = 'chart-tooltip';
        wrap.appendChild(tooltip);
    }

    var state = {
        labels: options.labels || [],
        values: (options.values || []).map(Number),
        colors: options.colors || ['#3b49df'],
        horizontal: Boolean(options.horizontal),
        mode: options.mode || 'bar',
        height: options.height || 260,
        max: options.max || 0
    };

    var hitAreas = [];
    var hoveredIndex = -1;
    var animProgress = 0;
    var animationDone = false;

    function fillRoundedRect(ctx, x, y, w, h, radii) {
        if (w <= 0 || h <= 0) return;
        ctx.beginPath();
        if (typeof ctx.roundRect === 'function') {
            ctx.roundRect(x, y, w, h, radii);
        } else {
            ctx.rect(x, y, w, h);
        }
        ctx.fill();
    }

    function drawFrame() {
        var theme = getChartTheme();
        var parentWidth = wrap ? wrap.clientWidth : 500;
        var height = state.height;
        var dpr = window.devicePixelRatio || 1;

        canvas.width = parentWidth * dpr;
        canvas.height = height * dpr;
        canvas.style.width = parentWidth + 'px';
        canvas.style.height = height + 'px';

        var ctx = canvas.getContext('2d');
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.clearRect(0, 0, parentWidth, height);

        hitAreas = [];

        if (state.labels.length === 0) {
            ctx.fillStyle = theme.muted;
            ctx.font = '14px system-ui, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('Tidak ada data untuk ditampilkan', parentWidth / 2, height / 2);
            return;
        }

        ctx.font = '12px system-ui, sans-serif';

        if (state.mode === 'donut') {
            var total = state.values.reduce(function (acc, v) { return acc + v; }, 0);
            var cx = parentWidth * 0.38;
            var cy = height / 2;
            var outerR = Math.min(parentWidth * 0.3, height * 0.42);
            var innerR = outerR * 0.56;
            var startAngle = -Math.PI / 2;
            var maxSweep = Math.PI * 2 * animProgress;
            var drawnAngle = 0;

            state.labels.forEach(function (label, i) {
                var val = state.values[i] || 0;
                var sliceAngle = total > 0 ? (val / total) * Math.PI * 2 : 0;
                var drawSlice = Math.max(0, Math.min(sliceAngle, maxSweep - drawnAngle));
                var isHovered = hoveredIndex === i;
                var rOffset = isHovered ? 7 : 0;
                var midAngle = startAngle + sliceAngle / 2;
                var ox = cx + Math.cos(midAngle) * rOffset;
                var oy = cy + Math.sin(midAngle) * rOffset;

                if (drawSlice > 0) {
                    ctx.save();
                    ctx.fillStyle = state.colors[i % state.colors.length];
                    ctx.globalAlpha = (hoveredIndex !== -1 && !isHovered) ? 0.58 : 1;
                    ctx.beginPath();
                    ctx.arc(ox, oy, outerR, startAngle, startAngle + drawSlice);
                    ctx.arc(ox, oy, innerR, startAngle + drawSlice, startAngle, true);
                    ctx.closePath();
                    ctx.fill();
                    ctx.restore();
                }

                hitAreas.push({
                    type: 'arc',
                    cx: cx,
                    cy: cy,
                    innerR: innerR,
                    outerR: outerR + 8,
                    start: startAngle,
                    end: startAngle + sliceAngle,
                    tipX: ox + Math.cos(midAngle) * ((outerR + innerR) / 2),
                    tipY: oy + Math.sin(midAngle) * ((outerR + innerR) / 2),
                    index: i
                });

                // Legend di kanan
                var lx = parentWidth * 0.7;
                var ly = (height / 2) - (state.labels.length * 14) + i * 28;
                ctx.fillStyle = state.colors[i % state.colors.length];
                fillRoundedRect(ctx, lx, ly - 6, 12, 12, 3);
                ctx.fillStyle = isHovered ? theme.accent : theme.text;
                ctx.font = isHovered ? 'bold 12px system-ui, sans-serif' : '12px system-ui, sans-serif';
                ctx.textAlign = 'left';
                ctx.textBaseline = 'middle';
                ctx.fillText(label + ' (' + val + ')', lx + 18, ly);

                startAngle += sliceAngle;
                drawnAngle += sliceAngle;
            });

            ctx.fillStyle = theme.text;
            ctx.font = 'bold 20px system-ui, sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(String(total), cx, cy - 7);
            ctx.fillStyle = theme.muted;
            ctx.font = '11px system-ui, sans-serif';
            ctx.fillText('Total', cx, cy + 12);
            return;
        }

        if (!state.horizontal) {
            var pad = { top: 26, right: 20, bottom: 38, left: 40 };
            var plotW = Math.max(parentWidth - pad.left - pad.right, 40);
            var plotH = Math.max(height - pad.top - pad.bottom, 40);
            var maxVal = Math.max(state.max, Math.max.apply(null, state.values), 1);
            var step = Math.max(1, Math.ceil(maxVal / 4));
            var yMax = step * 4;

            for (var t = 0; t <= yMax; t += step) {
                var y = pad.top + plotH - (t / yMax) * plotH;
                ctx.strokeStyle = theme.grid;
                ctx.lineWidth = 1;
                ctx.beginPath();
                ctx.moveTo(pad.left, y);
                ctx.lineTo(pad.left + plotW, y);
                ctx.stroke();

                ctx.fillStyle = theme.muted;
                ctx.textAlign = 'right';
                ctx.textBaseline = 'middle';
                ctx.fillText(String(t), pad.left - 8, y);
            }

            var slotW = plotW / state.labels.length;
            var barW = Math.min(72, slotW * 0.55);

            state.labels.forEach(function (label, i) {
                var val = state.values[i] || 0;
                var fullH = (val / yMax) * plotH;
                var barH = fullH * animProgress;
                var x = pad.left + i * slotW + (slotW - barW) / 2;
                var yBar = pad.top + plotH - barH;
                var isHovered = hoveredIndex === i;

                ctx.save();
                ctx.fillStyle = state.colors[i % state.colors.length];
                ctx.globalAlpha = (hoveredIndex !== -1 && !isHovered) ? 0.55 : 1;
                if (isHovered) {
                    ctx.shadowColor = 'rgba(15, 23, 42, 0.25)';
                    ctx.shadowBlur = 10;
                }
                fillRoundedRect(ctx, x, yBar, barW, barH, [6, 6, 0, 0]);
                ctx.restore();

                hitAreas.push({ type: 'rect', x: x, y: pad.top, w: barW, h: plotH, tipX: x + barW / 2, tipY: yBar, index: i });

                ctx.fillStyle = theme.text;
                ctx.textAlign = 'center';
                ctx.textBaseline = 'bottom';
                ctx.fillText(String(val), x + barW / 2, yBar - 4);

                ctx.fillStyle = isHovered ? theme.accent : theme.label;
                ctx.font = isHovered ? 'bold 12px system-ui, sans-serif' : '12px system-ui, sans-serif';
                ctx.textBaseline = 'top';
                ctx.fillText(String(label), x + barW / 2, pad.top + plotH + 10);
                ctx.font = '12px system-ui, sans-serif';
            });
        } else {
            var padH = { top: 16, right: 48, bottom: 28, left: 76 };
            var plotWH = Math.max(parentWidth - padH.left - padH.right, 40);
            var plotHH = Math.max(height - padH.top - padH.bottom, 40);
            var xMax = state.max || Math.max(Math.max.apply(null, state.values), 100);

            for (var g = 0; g <= 4; g++) {
                var tickVal = Math.round((xMax / 4) * g);
                var gx = padH.left + (tickVal / xMax) * plotWH;
                ctx.strokeStyle = theme.grid;
                ctx.lineWidth = 1;
                ctx.beginPath();
                ctx.moveTo(gx, padH.top);
                ctx.lineTo(gx, padH.top + plotHH);
                ctx.stroke();

                ctx.fillStyle = theme.muted;
                ctx.textAlign = 'center';
                ctx.textBaseline = 'top';
                ctx.fillText(String(tickVal), gx, padH.top + plotHH + 8);
            }

            var rowH = plotHH / state.labels.length;
            var barHH = Math.min(28, rowH * 0.58);

            state.labels.forEach(function (label, i) {
                var val = state.values[i] || 0;
                var w = (val / xMax) * plotWH * animProgress;
                var yRow = padH.top + i * rowH + (rowH - barHH) / 2;
                var isHovered = hoveredIndex === i;

                ctx.save();
                ctx.fillStyle = state.colors[i % state.colors.length];
                ctx.globalAlpha = (hoveredIndex !== -1 && !isHovered) ? 0.55 : 1;
                if (isHovered) {
                    ctx.shadowColor = 'rgba(15, 23, 42, 0.25)';
                    ctx.shadowBlur = 8;
                }
                fillRoundedRect(ctx, padH.left, yRow, w, barHH, [0, 4, 4, 0]);
                ctx.restore();

                hitAreas.push({ type: 'rect', x: padH.left, y: yRow, w: plotWH, h: barHH, tipX: padH.left + w / 2, tipY: yRow, index: i });

                ctx.fillStyle = isHovered ? theme.accent : theme.label;
                ctx.font = isHovered ? 'bold 12px system-ui, sans-serif' : '12px system-ui, sans-serif';
                ctx.textAlign = 'right';
                ctx.textBaseline = 'middle';
                ctx.fillText(String(label), padH.left - 8, yRow + barHH / 2);

                ctx.font = '12px system-ui, sans-serif';
                ctx.fillStyle = theme.text;
                ctx.textAlign = 'left';
                ctx.fillText(val.toFixed(2), padH.left + w + 6, yRow + barHH / 2);
            });
        }
    }

    function animateIn() {
        animationDone = false;
        animProgress = 0;
        var start = performance.now();
        var duration = 420;
        function tick(now) {
            var p = Math.min((now - start) / duration, 1);
            animProgress = 1 - Math.pow(1 - p, 3);
            drawFrame();
            if (p < 1) {
                requestAnimationFrame(tick);
            } else {
                animProgress = 1;
                animationDone = true;
                drawFrame();
            }
        }
        requestAnimationFrame(tick);
    }

    function setHover(index) {
        if (hoveredIndex === index) return;
        hoveredIndex = index;
        if (animationDone) {
            drawFrame();
        }
        if (tooltip) {
            if (index !== -1 && hitAreas[index]) {
                var unit = options.unit ? ' ' + options.unit : '';
                var formattedVal = state.horizontal ? state.values[index].toFixed(2) : String(state.values[index]);
                tooltip.textContent = state.labels[index] + ': ' + formattedVal + unit;
                tooltip.style.left = hitAreas[index].tipX + 'px';
                tooltip.style.top = hitAreas[index].tipY + 'px';
                tooltip.classList.add('visible');
            } else {
                tooltip.classList.remove('visible');
            }
        }
        if (typeof options.onHover === 'function') {
            options.onHover(index);
        }
    }

    canvas.addEventListener('mousemove', function (e) {
        var rect = canvas.getBoundingClientRect();
        var mx = e.clientX - rect.left;
        var my = e.clientY - rect.top;
        var found = -1;

        for (var i = 0; i < hitAreas.length; i++) {
            var area = hitAreas[i];
            if (area.type === 'rect') {
                if (mx >= area.x && mx <= area.x + area.w && my >= area.y && my <= area.y + area.h) {
                    found = area.index;
                    break;
                }
            } else if (area.type === 'arc') {
                var dx = mx - area.cx;
                var dy = my - area.cy;
                var dist = Math.sqrt(dx * dx + dy * dy);
                if (dist >= area.innerR && dist <= area.outerR) {
                    var angle = Math.atan2(dy, dx);
                    if (angle < -Math.PI / 2) angle += Math.PI * 2;
                    if (angle >= area.start && angle <= area.end) {
                        found = area.index;
                        break;
                    }
                }
            }
        }
        setHover(found);
    });

    canvas.addEventListener('mouseleave', function () {
        setHover(-1);
    });

    canvas.addEventListener('click', function () {
        if (hoveredIndex !== -1 && typeof options.onClick === 'function') {
            options.onClick(hoveredIndex, state.labels[hoveredIndex], state.values[hoveredIndex]);
        }
    });

    animateIn();
    window.addEventListener('resize', drawFrame);
    window.addEventListener('siakad:themechange', drawFrame);

    return {
        highlight: function (index) {
            setHover(index);
        },
        setMode: function (mode) {
            state.mode = mode;
            hoveredIndex = -1;
            if (tooltip) tooltip.classList.remove('visible');
            animateIn();
        },
        updateData: function (newLabels, newValues) {
            state.labels = newLabels;
            state.values = newValues.map(Number);
            hoveredIndex = -1;
            if (tooltip) tooltip.classList.remove('visible');
            animateIn();
        }
    };
}
