/**
 * Dynamiczna walidacja formularza logowania (/login) oraz przełącznik widoczności hasła.
 */
(function () {
    'use strict';

    const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const MAX_LOGIN_LENGTH = 254;
    const MAX_PASSWORD_LENGTH = 128;

    function initPasswordToggles() {
        const buttons = document.querySelectorAll('[data-toggle-password]');

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                const targetId = button.getAttribute('data-toggle-password');
                if (!targetId) {
                    return;
                }

                const input = document.getElementById(targetId);
                if (!input) {
                    return;
                }

                const showPassword = input.type === 'password';
                input.type = showPassword ? 'text' : 'password';
                button.setAttribute('aria-pressed', showPassword ? 'true' : 'false');
            });
        });
    }

    function initLoginValidation() {
        const form = document.getElementById('login-form');
        const loginInput = document.getElementById('login-field');
        const passwordInput = document.getElementById('password-field');
        const loginError = document.getElementById('login-field-error');
        const passwordError = document.getElementById('password-field-error');
        const clientAlert = document.getElementById('login-client-alert');
        const clientAlertMessage = clientAlert ? clientAlert.querySelector('.alert-message') : null;

        if (!form || !loginInput || !passwordInput) {
            return;
        }

        const touched = {
            login: false,
            password: false,
        };
        let hasSubmitted = false;

        function setFieldState(input, errorEl, message, shouldShowValid) {
            const wrapper = input.closest('.input-wrapper');
            const isInvalid = message !== '';

            if (wrapper) {
                wrapper.classList.toggle('is-invalid', isInvalid);
                wrapper.classList.toggle('is-valid', !isInvalid && shouldShowValid);
            }

            if (isInvalid) {
                input.setAttribute('aria-invalid', 'true');
            } else {
                input.removeAttribute('aria-invalid');
            }

            if (errorEl) {
                errorEl.textContent = message;
                errorEl.hidden = !isInvalid;
            }
        }

        function validateLoginField(forceDisplay) {
            const value = loginInput.value.trim();
            let message = '';

            if (value === '') {
                message = 'Podaj adres e-mail lub login.';
            } else if (value.length > MAX_LOGIN_LENGTH) {
                message = 'Adres e-mail lub login nie może przekraczać 254 znaków.';
            } else if (value.indexOf('@') !== -1 && !EMAIL_REGEX.test(value)) {
                message = 'Podaj poprawny adres e-mail lub wpisz swój nick.';
            }

            if (forceDisplay || touched.login || hasSubmitted) {
                setFieldState(loginInput, loginError, message, value !== '');
            }

            return message === '';
        }

        function validatePasswordField(forceDisplay) {
            const value = passwordInput.value;
            let message = '';

            if (value === '') {
                message = 'Podaj hasło.';
            } else if (value.length > MAX_PASSWORD_LENGTH) {
                message = 'Hasło nie może przekraczać 128 znaków.';
            }

            if (forceDisplay || touched.password || hasSubmitted) {
                setFieldState(passwordInput, passwordError, message, value !== '');
            }

            return message === '';
        }

        function updateClientAlert(message) {
            if (!clientAlert || !clientAlertMessage) {
                return;
            }

            if (message) {
                clientAlertMessage.textContent = message;
                clientAlert.hidden = false;
            } else {
                clientAlertMessage.textContent = '';
                clientAlert.hidden = true;
            }
        }

        loginInput.addEventListener('blur', function () {
            touched.login = true;
            validateLoginField(true);
        });

        loginInput.addEventListener('input', function () {
            if (touched.login || hasSubmitted) {
                const loginOk = validateLoginField(true);
                if (loginOk && validatePasswordField(false)) {
                    updateClientAlert('');
                }
            }
        });

        passwordInput.addEventListener('blur', function () {
            touched.password = true;
            validatePasswordField(true);
        });

        passwordInput.addEventListener('input', function () {
            if (touched.password || hasSubmitted) {
                const passwordOk = validatePasswordField(true);
                if (passwordOk && validateLoginField(false)) {
                    updateClientAlert('');
                }
            }
        });

        form.addEventListener('submit', function (event) {
            hasSubmitted = true;
            touched.login = true;
            touched.password = true;

            const isLoginValid = validateLoginField(true);
            const isPasswordValid = validatePasswordField(true);

            if (!isLoginValid || !isPasswordValid) {
                event.preventDefault();
                updateClientAlert('Uzupełnij poprawnie zaznaczone pola przed zalogowaniem.');

                if (!isLoginValid) {
                    loginInput.focus();
                } else {
                    passwordInput.focus();
                }
                return;
            }

            updateClientAlert('');
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initPasswordToggles();
            initLoginValidation();
        });
    } else {
        initPasswordToggles();
        initLoginValidation();
    }
})();
