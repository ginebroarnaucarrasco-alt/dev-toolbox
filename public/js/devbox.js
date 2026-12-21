/* DevBox shared client utilities: theme, toast, clipboard, API helper, command palette, persistent mini-timer */
(function () {
    const THEME_KEY = 'devbox_theme';
    const POMODORO_KEY = 'devbox_pomodoro_state';

    window.DevBox = {
        csrfToken() {
            const meta = document.querySelector('meta[name="csrf-token"]');
            return meta ? meta.getAttribute('content') : '';
        },

        async api(url, options = {}) {
            const headers = {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': this.csrfToken(),
                ...(options.headers || {}),
            };
            if (options.body && typeof options.body === 'object' && !(options.body instanceof FormData)) {
                headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(options.body);
            }
            const res = await fetch(url, { ...options, headers });
            let data = null;
            try {
                data = await res.json();
            } catch {
                data = null;
            }
            if (!res.ok) {
                const msg = data?.message || `Error HTTP ${res.status}`;
                throw new Error(msg);
            }
            return data;
        },

        toast(message, type = 'info') {
            let container = document.getElementById('toast-container');
            if (!container) {
                container = document.createElement('div');
                container.id = 'toast-container';
                container.className = 'toast-container';
                document.body.appendChild(container);
            }
            const el = document.createElement('div');
            el.className = `toast ${type}`;
            el.textContent = message;
            container.appendChild(el);
            setTimeout(() => {
                el.style.opacity = '0';
                el.style.transition = 'opacity 0.2s ease';
                setTimeout(() => el.remove(), 220);
            }, 2600);
        },

        async copy(text, label = 'Copiado al portapapeles') {
            if (!text) {
                this.toast('No hay contenido para copiar', 'danger');
                return;
            }
            try {
                await navigator.clipboard.writeText(text);
                this.toast(label, 'success');
            } catch {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                ta.remove();
                this.toast(label, 'success');
            }
        },

        escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        },

        formatTime(seconds) {
            const s = Math.max(0, Math.floor(seconds));
            const mins = Math.floor(s / 60);
            const secs = s % 60;
            return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
        },

        playBeep() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const notes = [523.25, 659.25, 783.99];
                notes.forEach((freq, i) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.value = freq;
                    gain.gain.setValueAtTime(0.08, ctx.currentTime + i * 0.14);
                    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + i * 0.14 + 0.35);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(ctx.currentTime + i * 0.14);
                    osc.stop(ctx.currentTime + i * 0.14 + 0.36);
                });
            } catch {
                // Ignorar si AudioContext no está disponible
            }
        },
    };

    // --- Theme ---
    const applyTheme = (theme) => {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem(THEME_KEY, theme);
        const sunIcon = document.getElementById('theme-icon-sun');
        const moonIcon = document.getElementById('theme-icon-moon');
        if (sunIcon && moonIcon) {
            sunIcon.classList.toggle('hidden', theme === 'light');
            moonIcon.classList.toggle('hidden', theme !== 'light');
        }
    };

    const savedTheme = localStorage.getItem(THEME_KEY) || 'dark';
    applyTheme(savedTheme);

    document.addEventListener('DOMContentLoaded', () => {
        const themeBtn = document.getElementById('theme-toggle');
        if (themeBtn) {
            themeBtn.addEventListener('click', () => {
                const current = document.documentElement.getAttribute('data-theme') || 'dark';
                applyTheme(current === 'dark' ? 'light' : 'dark');
            });
        }

        // --- Mobile Drawer ---
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        const menuBtn = document.getElementById('mobile-menu-btn');
        const closeMenu = () => {
            sidebar?.classList.remove('open');
            overlay?.classList.remove('open');
        };
        menuBtn?.addEventListener('click', () => {
            sidebar?.classList.toggle('open');
            overlay?.classList.toggle('open');
        });
        overlay?.addEventListener('click', closeMenu);

        // --- Command Palette (Ctrl/Cmd + K) ---
        const cmdBackdrop = document.getElementById('cmd-backdrop');
        const cmdInput = document.getElementById('cmd-input');
        const cmdTrigger = document.getElementById('cmd-trigger');
        const cmdItems = Array.from(document.querySelectorAll('.cmd-item'));

        const openCmd = () => {
            if (!cmdBackdrop) return;
            cmdBackdrop.classList.add('open');
            cmdInput.value = '';
            filterCmd('');
            setTimeout(() => cmdInput.focus(), 10);
        };
        const closeCmd = () => cmdBackdrop?.classList.remove('open');

        const filterCmd = (query) => {
            const q = query.trim().toLowerCase();
            cmdItems.forEach((item) => {
                const hay = (item.dataset.search || '').toLowerCase();
                item.classList.toggle('hidden', q !== '' && !hay.includes(q));
            });
        };

        cmdTrigger?.addEventListener('click', openCmd);
        cmdBackdrop?.addEventListener('click', (e) => {
            if (e.target === cmdBackdrop) closeCmd();
        });
        cmdInput?.addEventListener('input', (e) => filterCmd(e.target.value));
        cmdInput?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                const firstVisible = cmdItems.find((i) => !i.classList.contains('hidden'));
                if (firstVisible) firstVisible.click();
            }
        });
        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                if (cmdBackdrop?.classList.contains('open')) closeCmd();
                else openCmd();
            } else if (e.key === 'Escape') {
                closeCmd();
            }
        });

        // --- Persistent Mini Pomodoro Indicator in Sidebar ---
        const miniTimer = document.getElementById('sidebar-mini-timer');
        const miniMode = document.getElementById('mini-timer-mode');
        const miniClock = document.getElementById('mini-timer-clock');
        const modeLabels = {
            work: 'Enfoque activo',
            short_break: 'Descanso corto',
            long_break: 'Descanso largo',
        };

        const updateMiniTimer = () => {
            if (!miniTimer || document.body.dataset.page === 'pomodoro') {
                miniTimer?.classList.remove('visible');
                return;
            }
            try {
                const raw = localStorage.getItem(POMODORO_KEY);
                if (!raw) {
                    miniTimer.classList.remove('visible');
                    return;
                }
                const state = JSON.parse(raw);
                if (!state.running || !state.endTime) {
                    miniTimer.classList.remove('visible');
                    return;
                }
                const remaining = Math.max(0, Math.round((state.endTime - Date.now()) / 1000));
                miniMode.textContent = modeLabels[state.mode] || 'Enfoque';
                miniClock.textContent = window.DevBox.formatTime(remaining);
                miniTimer.classList.add('visible');
            } catch {
                miniTimer.classList.remove('visible');
            }
        };

        updateMiniTimer();
        setInterval(updateMiniTimer, 1000);
    });
})();
