document.addEventListener('DOMContentLoaded', () => {
    const alerts = document.querySelectorAll('.alert[data-auto-dismiss]');

    alerts.forEach((alert) => {
        setTimeout(() => {
            alert.classList.add('d-none');
        }, 4000);
    });
});
