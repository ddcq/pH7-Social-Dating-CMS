import '/_static/components/navbar.js';

(function() {
    const form = document.getElementById('signupForm');
    const emailInput = document.getElementById('email');
    const usernameInput = document.getElementById('username');
    const passwordInput = document.getElementById('password');
    const birthDateInput = document.getElementById('birth_date');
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

    function getSelectedSex() {
        const radios = document.querySelectorAll('input[name="sex"]');
        for (const r of radios) {
            if (r.checked) return r.value;
        }
        return 'female';
    }

    function getSelectedMatchSex() {
        const checkboxes = document.querySelectorAll('input[name="match_sex"]');
        const vals = [];
        for (const c of checkboxes) {
            if (c.checked) vals.push(c.value);
        }
        return vals;
    }

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        hideAlerts();
        setLoading(true);

        try {
            const resp = await fetch('/oauth2/user/register', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    email: emailInput.value.trim(),
                    username: usernameInput.value.trim(),
                    password: passwordInput.value,
                    sex: getSelectedSex(),
                    match_sex: getSelectedMatchSex(),
                    birth_date: birthDateInput.value
                })
            });

            const data = await resp.json();

            if (resp.ok && data.status === 'success') {
                alertSuccess.classList.remove('hidden');
                setTimeout(function() {
                    window.location.href = '/profile';
                }, 800);
            } else {
                showError(data.msg || data.message || 'Registration failed. Please try again.');
                setLoading(false);
            }
        } catch (err) {
            showError('Network error. Please try again.');
            setLoading(false);
        }
    });
})();
