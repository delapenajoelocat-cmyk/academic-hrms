(() => {
    const countdown = document.querySelector('[data-otp-countdown]');
    const display = document.querySelector('[data-otp-countdown-value]');
    const expiredMessage = document.querySelector('[data-otp-expired]');
    const verifyButton = document.querySelector('[data-otp-verify]');
    if (!countdown || !display || !expiredMessage || !verifyButton) return;

    const deadline = Date.now() + Math.max(0, Number(countdown.dataset.remainingSeconds) || 0) * 1000;
    let timer = 0;
    const updateCountdown = () => {
        const remaining = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
        const minutes = Math.floor(remaining / 60);
        const seconds = remaining % 60;
        display.textContent = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
        display.setAttribute('aria-label', `${minutes} minutes and ${seconds} seconds remaining`);

        if (remaining === 0) {
            expiredMessage.hidden = false;
            verifyButton.disabled = true;
            window.clearInterval(timer);
        }
    };

    updateCountdown();
    if (Date.now() < deadline) timer = window.setInterval(updateCountdown, 1000);
})();
