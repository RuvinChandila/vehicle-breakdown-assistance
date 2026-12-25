
document.addEventListener('DOMContentLoaded', function () {

    const registerForm = document.getElementById('registerForm');

    if (registerForm) {

        registerForm.addEventListener('submit', async function (event) {

            event.preventDefault();

            const button = document.getElementById('registerButton');
            const message = document.getElementById('authMessage');

            const password = registerForm.querySelector(
                '[name="password"]'
            ).value;

            const confirmPassword = registerForm.querySelector(
                '[name="confirm_password"]'
            ).value;

            message.innerHTML = '';

            if (password !== confirmPassword) {

                showAuthMessage('Passwords do not match.', 'danger');
                return;
            }

            button.disabled = true;
            button.innerHTML =
                '<span class="spinner-border spinner-border-sm me-2"></span>Creating account...';

            try {

                const response = await fetch(
                    window.ROADRESCUE.baseUrl +
                    '/ajax/register-customer.php',
                    {
                        method: 'POST',
                        body: new FormData(registerForm),
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-Token': window.ROADRESCUE.csrfToken
                        },
                        credentials: 'same-origin'
                    }
                );

                const result = await response.json();

                if (!response.ok || !result.success) {

                    throw new Error(
                        result.message || 'Registration failed.'
                    );

                }

                showAuthMessage(result.message, 'success');

                registerForm.reset();

                setTimeout(function () {

                    window.location.href =
                        window.ROADRESCUE.baseUrl + '/login.php';

                }, 1800);

            } catch (error) {

                showAuthMessage(error.message, 'danger');

            } finally {

                button.disabled = false;

                button.innerHTML =
                    'Create My Account <i class="bi bi-arrow-right ms-2"></i>';

            }

        });

    }

});

function showAuthMessage(message, type = 'info') {

    const container = document.getElementById('authMessage');

    if (!container) return;

    const alert = document.createElement('div');

    alert.className = 'alert alert-' + type + ' auth-alert';

    alert.textContent = message;

    container.replaceChildren(alert);

}


// ==================================================
// CUSTOMER LOGIN
// ==================================================

document.addEventListener('DOMContentLoaded', function () {

    const loginForm = document.getElementById('loginForm');

    if (!loginForm) return;

    loginForm.addEventListener('submit', async function (event) {

        event.preventDefault();

        const button = document.getElementById('loginButton');

        button.disabled = true;

        button.innerHTML =
            '<span class="spinner-border spinner-border-sm me-2"></span>Signing in...';

        try {

            const response = await fetch(
                window.ROADRESCUE.baseUrl +
                '/ajax/login-customer.php',
                {
                    method: 'POST',
                    body: new FormData(loginForm),
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': window.ROADRESCUE.csrfToken
                    },
                    credentials: 'same-origin'
                }
            );

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Login failed.');
            }

            showAuthMessage(result.message, 'success');

            setTimeout(function () {

                window.location.href =
                    window.ROADRESCUE.baseUrl + '/my-account.php';

            }, 700);

        } catch (error) {

            showAuthMessage(error.message, 'danger');

        } finally {

            button.disabled = false;

            button.innerHTML =
                'Sign In <i class="bi bi-arrow-right ms-2"></i>';

        }

    });

});

