/* CargoTrace front-end helpers: shell behaviour, charts, maps, weather, docs console. */
(function () {
    'use strict';

    const CT = (window.CargoTrace = window.CargoTrace || {});
    CT.colors = {
        navy: '#225BA0',
        teal: '#28B2BE',
        orange: '#EF973D',
        green: '#368967',
        red: '#C64848',
        slate: '#647182',
        indigo: '#5A59C2',
        border: '#DAE4EE'
    };

    /* ---------- mobile navigation ---------- */

    function initNav() {
        const toggle = document.querySelector('[data-nav-toggle]');
        const overlay = document.querySelector('.sidebar-overlay');
        if (!toggle) return;

        toggle.addEventListener('click', function () {
            document.body.classList.toggle('nav-open');
        });

        if (overlay) {
            overlay.addEventListener('click', function () {
                document.body.classList.remove('nav-open');
            });
        }

        document.querySelectorAll('.sidebar .nav-link').forEach(function (link) {
            link.addEventListener('click', function () {
                document.body.classList.remove('nav-open');
            });
        });
    }

    /* ---------- flash messages ---------- */

    function initFlash() {
        document.querySelectorAll('[data-dismiss]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const alert = btn.closest('.alert');
                if (alert) alert.remove();
            });
        });

        document.querySelectorAll('.alert--success, .alert--info').forEach(function (alert) {
            setTimeout(function () {
                alert.style.transition = 'opacity .4s ease';
                alert.style.opacity = '0';
                setTimeout(function () { alert.remove(); }, 420);
            }, 6500);
        });
    }

    /* ---------- confirmations ---------- */

    function initConfirm() {
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!window.confirm(form.dataset.confirm)) {
                    event.preventDefault();
                }
            });
        });

        document.querySelectorAll('[data-confirm-click]').forEach(function (el) {
            el.addEventListener('click', function (event) {
                if (!window.confirm(el.dataset.confirmClick)) {
                    event.preventDefault();
                }
            });
        });
    }

    /* ---------- copy buttons ---------- */

    function initCopy() {
        document.querySelectorAll('[data-copy]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const text = btn.dataset.copy;
                const done = function () {
                    const original = btn.textContent;
                    btn.textContent = 'Copied';
                    setTimeout(function () { btn.textContent = original; }, 1400);
                };

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(done).catch(function () {});
                } else {
                    const area = document.createElement('textarea');
                    area.value = text;
                    document.body.appendChild(area);
                    area.select();
                    try { document.execCommand('copy'); done(); } catch (e) {}
                    area.remove();
                }
            });
        });
    }

    /* ---------- notification badge polling ---------- */

    function initBadge() {
        const badge = document.querySelector('[data-unread-count]');
        if (!badge) return;

        function refresh() {
            fetch('/notifications/unread', {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin'
            })
                .then(function (res) { return res.ok ? res.json() : null; })
                .then(function (data) {
                    if (!data) return;
                    const count = Number(data.unread || 0);
                    badge.textContent = count > 99 ? '99+' : String(count);
                    badge.classList.toggle('hidden', count === 0);
                })
                .catch(function () {});
        }

        refresh();
        setInterval(refresh, 60000);
    }

    /* ---------- dashboard charts ---------- */

    function initCharts() {
        const payload = window.__ctDashboard;
        if (!payload || typeof window.Chart === 'undefined') return;

        function baseOptions(extra) {
            return Object.assign({
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#112240',
                        padding: 10,
                        cornerRadius: 8,
                        titleFont: { size: 12 },
                        bodyFont: { size: 12 }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: CT.colors.slate, font: { size: 11 } }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#EDF2F8' },
                        ticks: { color: CT.colors.slate, font: { size: 11 }, precision: 0 }
                    }
                }
            }, extra || {});
        }

        const trendEl = document.getElementById('chart-trend');
        if (trendEl && payload.trend) {
            const ctx = trendEl.getContext('2d');
            const gradient = ctx.createLinearGradient(0, 0, 0, 240);
            gradient.addColorStop(0, 'rgba(40, 178, 190, 0.30)');
            gradient.addColorStop(1, 'rgba(40, 178, 190, 0.02)');

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: payload.trend.labels,
                    datasets: [{
                        label: 'Tracking events',
                        data: payload.trend.values,
                        borderColor: CT.colors.teal,
                        backgroundColor: gradient,
                        fill: true,
                        tension: 0.38,
                        borderWidth: 2,
                        pointRadius: 2,
                        pointHoverRadius: 4
                    }]
                },
                options: baseOptions()
            });
        }

        const statusEl = document.getElementById('chart-status');
        if (statusEl && payload.status) {
            new Chart(statusEl, {
                type: 'doughnut',
                data: {
                    labels: payload.status.labels,
                    datasets: [{
                        data: payload.status.values,
                        backgroundColor: [
                            CT.colors.slate,
                            CT.colors.navy,
                            CT.colors.indigo,
                            CT.colors.teal,
                            CT.colors.green
                        ],
                        borderWidth: 3,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '64%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 9,
                                boxHeight: 9,
                                usePointStyle: true,
                                color: CT.colors.slate,
                                font: { size: 11 }
                            }
                        }
                    }
                }
            });
        }

        const carrierEl = document.getElementById('chart-carriers');
        if (carrierEl && payload.carriers) {
            new Chart(carrierEl, {
                type: 'bar',
                data: {
                    labels: payload.carriers.labels,
                    datasets: [{
                        data: payload.carriers.values,
                        backgroundColor: CT.colors.navy,
                        hoverBackgroundColor: CT.colors.teal,
                        borderRadius: 6,
                        maxBarThickness: 26
                    }]
                },
                options: baseOptions({
                    indexAxis: 'y',
                    plugins: { legend: { display: false } },
                    scales: {
                        x: {
                            beginAtZero: true,
                            grid: { color: '#EDF2F8' },
                            ticks: { color: CT.colors.slate, precision: 0, font: { size: 11 } }
                        },
                        y: {
                            grid: { display: false },
                            ticks: { color: CT.colors.slate, font: { size: 11 } }
                        }
                    }
                })
            });
        }

        const exceptionEl = document.getElementById('chart-exceptions');
        if (exceptionEl && payload.exceptionTypes) {
            new Chart(exceptionEl, {
                type: 'bar',
                data: {
                    labels: payload.exceptionTypes.labels,
                    datasets: [{
                        data: payload.exceptionTypes.values,
                        backgroundColor: [CT.colors.red, CT.colors.orange, CT.colors.navy, CT.colors.teal, CT.colors.indigo, CT.colors.slate],
                        borderRadius: 6,
                        maxBarThickness: 34
                    }]
                },
                options: baseOptions({
                    plugins: { legend: { display: false } },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: CT.colors.slate, font: { size: 10 }, maxRotation: 0, autoSkip: false }
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: '#EDF2F8' },
                            ticks: { color: CT.colors.slate, precision: 0, font: { size: 11 } }
                        }
                    }
                })
            });
        }
    }

    /* ---------- maps ---------- */

    function tileLayer() {
        return L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        });
    }

    function initDashboardMap() {
        const el = document.getElementById('route-map');
        if (!el || typeof L === 'undefined' || !window.__ctRoutes) return;

        const routes = window.__ctRoutes;
        const map = L.map(el, { scrollWheelZoom: false, worldCopyJump: true }).setView([12, 40], 2);
        tileLayer().addTo(map);

        const bounds = [];
        const palette = {
            EU: CT.colors.navy,
            NA: CT.colors.orange,
            AU: CT.colors.teal
        };

        routes.forEach(function (route) {
            const color = palette[route.lane] || CT.colors.green;
            const points = (route.points || []).map(function (p) { return [p.lat, p.lng]; });

            if (points.length < 2) {
                points.length = 0;
                if (route.origin && route.origin.lat) points.push([route.origin.lat, route.origin.lng]);
                if (route.destination && route.destination.lat) points.push([route.destination.lat, route.destination.lng]);
            }

            if (points.length > 1) {
                L.polyline(points, {
                    color: color,
                    weight: 2,
                    opacity: 0.55,
                    dashArray: '4 6'
                }).addTo(map).bindPopup(
                    '<b>' + route.number + '</b><br>' +
                    (route.origin && route.origin.name ? route.origin.name : '') + ' → ' +
                    (route.destination && route.destination.name ? route.destination.name : '') +
                    '<br><span style="color:#647182">' + (route.lane_name || route.lane || '') + '</span>'
                );
            }

            points.forEach(function (p) { bounds.push(p); });

            if (points.length) {
                const last = points[points.length - 1];
                L.circleMarker(last, {
                    radius: 5,
                    color: '#fff',
                    weight: 2,
                    fillColor: color,
                    fillOpacity: 1
                }).addTo(map).bindPopup(
                    '<b>' + route.number + '</b><br>' + (route.lane_name || route.lane || '')
                );
            }
        });

        if (bounds.length) {
            map.fitBounds(bounds, { padding: [30, 30], maxZoom: 4 });
        }
    }

    function initShipmentMap() {
        const el = document.getElementById('shipment-map');
        if (!el || typeof L === 'undefined') return;

        let points = [];
        try { points = JSON.parse(el.dataset.points || '[]'); } catch (e) { points = []; }

        let endpoints = {};
        try { endpoints = JSON.parse(el.dataset.endpoints || '{}'); } catch (e) {}

        const map = L.map(el, { scrollWheelZoom: false, worldCopyJump: true }).setView([12, 40], 2);
        tileLayer().addTo(map);

        const toneColor = {
            CREATED: CT.colors.slate,
            BOOKED: CT.colors.navy,
            PICKED_UP: CT.colors.indigo,
            IN_TRANSIT: CT.colors.teal,
            DELIVERED: CT.colors.green
        };

        const latlngs = points.map(function (p) { return [p.lat, p.lng]; });

        if (latlngs.length > 1) {
            L.polyline(latlngs, {
                color: CT.colors.teal,
                weight: 3,
                opacity: 0.75
            }).addTo(map);
        }

        points.forEach(function (p, index) {
            const color = p.exception ? CT.colors.red : (toneColor[p.status] || CT.colors.slate);
            const marker = L.circleMarker([p.lat, p.lng], {
                radius: index === points.length - 1 ? 8 : 5,
                color: '#fff',
                weight: 2.5,
                fillColor: color,
                fillOpacity: 1
            }).addTo(map);

            let html = '<b>' + (p.status_label || p.status || '') + '</b><br>' +
                '<span style="color:#647182">' + (p.at || '') + '</span>';
            if (p.location) html += '<br>' + p.location;
            if (p.type) html += '<br><em>' + p.type + '</em>';
            if (p.description) html += '<br>' + p.description;

            marker.bindPopup(html);
        });

        if (endpoints.origin && endpoints.origin.lat) {
            L.circleMarker([endpoints.origin.lat, endpoints.origin.lng], {
                radius: 7, color: CT.colors.navy, weight: 2, fillColor: '#fff', fillOpacity: 1
            }).addTo(map).bindPopup('<b>Origin</b><br>' + (endpoints.origin.name || ''));
        }

        if (endpoints.destination && endpoints.destination.lat) {
            L.circleMarker([endpoints.destination.lat, endpoints.destination.lng], {
                radius: 7, color: CT.colors.green, weight: 2, fillColor: '#fff', fillOpacity: 1
            }).addTo(map).bindPopup('<b>Destination</b><br>' + (endpoints.destination.name || ''));
        }

        const bounds = latlngs.slice();
        ['origin', 'destination'].forEach(function (key) {
            if (endpoints[key] && endpoints[key].lat) bounds.push([endpoints[key].lat, endpoints[key].lng]);
        });

        if (bounds.length > 1) {
            map.fitBounds(bounds, { padding: [35, 35], maxZoom: 5 });
        }
    }

    /* ---------- weather widget ---------- */

    function initWeather() {
        const box = document.querySelector('[data-weather]');
        if (!box) return;

        const lat = box.dataset.lat;
        const lng = box.dataset.lng;
        if (!lat || !lng) return;

        fetch('/weather/current?lat=' + encodeURIComponent(lat) + '&lng=' + encodeURIComponent(lng), {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        })
            .then(function (res) { return res.json(); })
            .then(function (payload) {
                const data = payload && payload.data;
                const body = box.querySelector('[data-weather-body]');
                if (!body) return;

                if (!data || !data.available) {
                    body.innerHTML = '<span class="muted small">Live weather is unavailable right now. ETA calculations stay based on the carrier schedule.</span>';
                    return;
                }

                body.innerHTML =
                    '<div class="weather-box">' +
                        '<div class="weather-box__glyph">' + glyph(data.icon) + '</div>' +
                        '<div>' +
                            '<div class="weather-box__temp">' + data.temperature_c + '&deg;C</div>' +
                            '<div class="weather-box__cond">' + data.condition + '</div>' +
                            '<div class="weather-box__meta">Wind ' + (data.wind_kmh != null ? data.wind_kmh + ' km/h' : '—') +
                            ' &middot; Humidity ' + (data.humidity != null ? data.humidity + '%' : '—') +
                            ' &middot; Precipitation ' + (data.precipitation_mm != null ? data.precipitation_mm + ' mm' : '—') + '</div>' +
                        '</div>' +
                    '</div>';
            })
            .catch(function () {
                const body = box.querySelector('[data-weather-body]');
                if (body) body.innerHTML = '<span class="muted small">Weather service unreachable; showing schedule-based ETA only.</span>';
            });
    }

    function glyph(icon) {
        const common = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"';
        switch (icon) {
            case 'sun':
                return '<svg ' + common + '><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>';
            case 'rain':
            case 'storm':
                return '<svg ' + common + '><path d="M4 14a5 5 0 0 1 1.5-9.8A6 6 0 0 1 17 6a4 4 0 0 1 3 6"/><path d="M8 18l-1 3M12 18l-1 3M16 18l-1 3"/></svg>';
            case 'snow':
                return '<svg ' + common + '><path d="M4 14a5 5 0 0 1 1.5-9.8A6 6 0 0 1 17 6a4 4 0 0 1 3 6"/><path d="M8 18v3M12 18v3M16 18v3"/></svg>';
            case 'fog':
                return '<svg ' + common + '><path d="M4 12h16M6 16h12M8 8h8"/></svg>';
            default:
                return '<svg ' + common + '><path d="M4 15a5 5 0 0 1 1.5-9.8A6 6 0 0 1 17 7a4 4 0 0 1 3 6"/><path d="M4 15h16"/></svg>';
        }
    }

    /* ---------- API try-out console ---------- */

    function initTryout() {
        const form = document.getElementById('tryout-form');
        if (!form) return;

        const method = form.querySelector('[name="method"]');
        const path = form.querySelector('[name="path"]');
        const body = form.querySelector('[name="body"]');
        const token = form.querySelector('[name="token"]');
        const target = document.getElementById('tryout-response');
        const status = document.getElementById('tryout-status');

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            let url = path.value.trim();
            if (url.charAt(0) !== '/') url = '/' + url;

            const headers = { Accept: 'application/json' };
            if (token.value.trim()) headers.Authorization = 'Bearer ' + token.value.trim();
            if (method.value !== 'GET' && body.value.trim()) headers['Content-Type'] = 'application/json';

            target.textContent = 'Sending…';
            status.textContent = '';

            fetch(url, {
                method: method.value,
                headers: headers,
                credentials: 'same-origin',
                body: method.value === 'GET' || !body.value.trim() ? undefined : body.value
            })
                .then(function (res) {
                    status.textContent = 'HTTP ' + res.status + ' ' + res.statusText;
                    status.className = 'pill ' + (res.ok ? 'pill--green' : 'pill--red');
                    return res.text();
                })
                .then(function (text) {
                    try {
                        target.textContent = JSON.stringify(JSON.parse(text), null, 2);
                    } catch (e) {
                        target.textContent = text;
                    }
                })
                .catch(function (err) {
                    status.textContent = 'Request failed';
                    status.className = 'pill pill--red';
                    target.textContent = String(err);
                });
        });
    }

    /* ---------- boot ---------- */

    document.addEventListener('DOMContentLoaded', function () {
        initNav();
        initFlash();
        initConfirm();
        initCopy();
        initBadge();
        initCharts();
        initDashboardMap();
        initShipmentMap();
        initWeather();
        initTryout();
    });
})();
