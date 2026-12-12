document.querySelector('form[role="search"] input')?.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') event.target.blur();
});

// Deal-of-the-week countdown (ends next Sunday at midnight, local time)
const countdown = document.querySelector('[data-countdown]');
if (countdown) {
    const end = new Date();
    end.setHours(24, 0, 0, 0);
    end.setDate(end.getDate() + ((7 - end.getDay()) % 7));
    const units = Object.fromEntries([...countdown.querySelectorAll('[data-unit]')].map((el) => [el.dataset.unit, el]));
    const tick = () => {
        const left = Math.max(0, Math.floor((end - Date.now()) / 1000));
        const parts = { d: Math.floor(left / 86400), h: Math.floor(left / 3600) % 24, m: Math.floor(left / 60) % 60, s: left % 60 };
        for (const [unit, value] of Object.entries(parts)) units[unit].textContent = String(value).padStart(2, '0');
    };
    tick();
    setInterval(tick, 1000);
}
