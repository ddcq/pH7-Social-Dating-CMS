import '/_static/components/navbar.js';

(function() {
    const form = document.getElementById('loginForm');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const submitBtn = document.getElementById('submitBtn');
    const btnText = document.getElementById('btn-text');
    const btnLoading = document.getElementById('btn-loading');
    const alertError = document.getElementById('alert-error');
    const alertErrorText = document.getElementById('alert-error-text');
    const alertSuccess = document.getElementById('alert-success');

    function setLoading(loading) {
        submitBtn.disabled = loading;
        btnText.classList.toggle('hidden', loading);
        btnLoading.classList.toggle('hidden', !loading);
    }

    function showError(msg) {
        alertErrorText.textContent = msg;
        alertError.classList.remove('hidden');
        alertSuccess.classList.add('hidden');
    }

    function hideAlerts() {
        alertError.classList.add('hidden');
        alertSuccess.classList.add('hidden');
    }

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        hideAlerts();
        setLoading(true);

        try {
            const resp = await fetch('/oauth2/login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    email: emailInput.value.trim(),
                    password: passwordInput.value
                })
            });

            const data = await resp.json();

            if (resp.ok && data.status !== 'failed') {
                alertSuccess.classList.remove('hidden');
                setTimeout(function() {
                    window.location.href = '/profile';
                }, 800);
            } else {
                showError(data.msg || data.message || 'Invalid email or password.');
                setLoading(false);
            }
        } catch (err) {
            showError('Network error. Please try again.');
            setLoading(false);
        }
    });
})();
