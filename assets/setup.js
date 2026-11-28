/* Fortress CMS — installer scripts */
(() => {
    'use strict';

    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.getAttribute('data-toggle-password'));
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.textContent = show
                ? (button.dataset.hideLabel || 'Hide')
                : (button.dataset.showLabel || 'Show');
        });
    });

    const score = (value) => {
        let points = 0;
        if (value.length >= 8) points++;
        if (value.length >= 12) points++;
        if (value.length >= 16) points++;
        if (/[a-z]/.test(value) && /[A-Z]/.test(value)) points++;
        if (/\d/.test(value) && /[^A-Za-z0-9]/.test(value)) points++;
        return Math.min(4, points);
    };
    document.querySelectorAll('[data-password-strength]').forEach((input) => {
        const meter = input.closest('.field')?.querySelector('.strength');
        const bar = meter?.querySelector('[data-strength-bar]');
        if (!meter || !bar) return;
        const update = () => {
            const value = score(input.value);
            meter.setAttribute('data-score', String(value));
            bar.style.width = `${value * 25}%`;
        };
        input.addEventListener('input', update);
        update();
    });

    const serverBlock = document.querySelector('[data-db-server]');
    const defaultPorts = { mysql: '3306', pgsql: '5432' };
    const portInput = serverBlock?.querySelector('input[name="port"]');
    const driverInputs = document.querySelectorAll('[data-db-driver]');
    driverInputs.forEach((input) => {
        input.addEventListener('change', () => {
            document.querySelectorAll('.driver-card').forEach((card) => card.classList.remove('is-selected'));
            input.closest('.driver-card')?.classList.add('is-selected');
            if (serverBlock) {
                const port = defaultPorts[input.value];
                serverBlock.hidden = !port || !input.checked;
                if (port && portInput && (!portInput.value || Object.values(defaultPorts).includes(portInput.value))) {
                    portInput.value = port;
                }
            }
        });
    });
})();
