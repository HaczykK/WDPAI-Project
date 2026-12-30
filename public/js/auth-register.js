/**
 * Dynamiczna walidacja formularza rejestracji (/register),
 * wskaźnik siły hasła oraz przełączniki widoczności hasła.
 */
(function () {
    'use strict';

    const NICKNAME_REGEX = /^[a-zA-Z0-9_]+$/;
    const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const MAX_EMAIL_LENGTH = 254;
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

    function evaluatePasswordStrength(password) {
        if (password.length === 0) {
            return null;
        }

        if (password.length < 8) {
            return {
                level: 'weak',
                percent: Math.max(15, Math.round((password.length / 8) * 33)),
                label: 'Siła hasła: Za krótkie (minimum 8 znaków)',
            };
        }

        let score = 1;
        if (password.length >= 12) {
            score += 1;
        }
        if (/[a-z]/.test(password) && /[A-Z]/.test(password)) {
            score += 1;
        }
        if (/\d/.test(password)) {
            score += 1;
        }
        if (/[^a-zA-Z0-9]/.test(password)) {
            score += 1;
        }

        if (score <= 2) {
            return {
                level: 'weak',
                percent: 35,
                label: 'Siła hasła: Słabe — dodaj wielką literę, cyfrę lub znak specjalny',
            };
        }

        if (score === 3) {
            return {
                level: 'medium',
                percent: 68,
                label: 'Siła hasła: Średnie — jest nieźle',
            };
        }

        return {
            level: 'strong',
            percent: 100,
            label: 'Siła hasła: Mocne',
        };
    }

    function initRegisterValidation() {
        const form = document.getElementById('register-form');
        const nicknameInput = document.getElementById('register-nickname');
        const emailInput = document.getElementById('register-email');
        const passwordInput = document.getElementById('register-password');
        const confirmInput = document.getElementById('register-password-confirm');
        const termsInput = document.getElementById('register-accept-terms');

        const nicknameError = document.getElementById('register-nickname-error');
        const emailError = document.getElementById('register-email-error');
        const passwordError = document.getElementById('register-password-error');
        const confirmError = document.getElementById('register-password-confirm-error');
        const termsError = document.getElementById('register-terms-error');

        const strengthBox = document.getElementById('register-password-strength');
        const strengthFill = document.getElementById('register-password-strength-fill');
        const strengthLabel = document.getElementById('register-password-strength-label');

        const clientAlert = document.getElementById('register-client-alert');
        const clientAlertMessage = clientAlert ? clientAlert.querySelector('.alert-message') : null;

        if (!form || !nicknameInput || !emailInput || !passwordInput || !confirmInput || !termsInput) {
            return;
        }

        const touched = {
            nickname: false,
            email: false,
            password: false,
            confirm: false,
            terms: false,
        };
        let hasSubmitted = false;

        function setInputState(input, errorEl, message, shouldShowValid) {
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

        function updatePasswordStrength() {
            if (!strengthBox || !strengthFill || !strengthLabel) {
                return;
            }

            const result = evaluatePasswordStrength(passwordInput.value);
            if (!result) {
                strengthBox.hidden = true;
                strengthFill.style.width = '0%';
                strengthFill.classList.remove('is-weak', 'is-medium', 'is-strong');
                strengthLabel.textContent = '';
                strengthLabel.classList.remove('is-weak', 'is-medium', 'is-strong');
                return;
            }

            const toneClass = 'is-' + result.level;
            strengthBox.hidden = false;
            strengthFill.style.width = result.percent + '%';
            strengthFill.classList.remove('is-weak', 'is-medium', 'is-strong');
            strengthFill.classList.add(toneClass);

            strengthLabel.textContent = result.label;
            strengthLabel.classList.remove('is-weak', 'is-medium', 'is-strong');
            strengthLabel.classList.add(toneClass);
        }

        function validateNickname(forceDisplay) {
            const value = nicknameInput.value.trim();
            let message = '';

            if (value.length < 3 || value.length > 30) {
                message = 'Nick musi mieć od 3 do 30 znaków.';
            } else if (!NICKNAME_REGEX.test(value)) {
                message = 'Nick może zawierać tylko litery, cyfry i podkreślnik (_).';
            }

            if (forceDisplay || touched.nickname || hasSubmitted) {
                setInputState(nicknameInput, nicknameError, message, value !== '');
            }

            return message === '';
        }

        function validateEmail(forceDisplay) {
            const value = emailInput.value.trim();
            let message = '';

            if (value === '' || value.length > MAX_EMAIL_LENGTH || !EMAIL_REGEX.test(value)) {
                message = 'Podaj poprawny adres e-mail (maks. 254 znaki).';
            }

            if (forceDisplay || touched.email || hasSubmitted) {
                setInputState(emailInput, emailError, message, value !== '');
            }

            return message === '';
        }

        function validatePassword(forceDisplay) {
            const value = passwordInput.value;
            let message = '';

            if (value.length < 8) {
                message = 'Hasło musi mieć co najmniej 8 znaków.';
            } else if (value.length > MAX_PASSWORD_LENGTH) {
                message = 'Hasło nie może przekraczać 128 znaków.';
            } else if (!/[a-z]/.test(value) || !/[A-Z]/.test(value) || !/\d/.test(value)) {
                message = 'Hasło musi zawierać co najmniej jedną małą literę, jedną wielką literę oraz jedną cyfrę.';
            }

            if (forceDisplay || touched.password || hasSubmitted) {
                setInputState(passwordInput, passwordError, message, value !== '');
            }

            return message === '';
        }

        function validatePasswordConfirm(forceDisplay) {
            const value = confirmInput.value;
            let message = '';

            if (value === '') {
                message = 'Powtórz wpisane hasło.';
            } else if (value !== passwordInput.value) {
                message = 'Podane hasła nie są takie same.';
            }

            if (forceDisplay || touched.confirm || hasSubmitted) {
                setInputState(confirmInput, confirmError, message, value !== '');
            }

            return message === '';
        }

        function validateTerms(forceDisplay) {
            const isChecked = termsInput.checked;
            const message = isChecked ? '' : 'Musisz zaakceptować zasady rejonu i regulamin.';

            if (forceDisplay || touched.terms || hasSubmitted) {
                const label = termsInput.closest('.form-checkbox-label');
                const isInvalid = message !== '';

                if (label) {
                    label.classList.toggle('is-invalid', isInvalid);
                }

                if (isInvalid) {
                    termsInput.setAttribute('aria-invalid', 'true');
                } else {
                    termsInput.removeAttribute('aria-invalid');
                }

                if (termsError) {
                    termsError.textContent = message;
                    termsError.hidden = !isInvalid;
                }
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

        function refreshAlertIfResolved() {
            if (!hasSubmitted) {
                return;
            }

            if (
                validateNickname(false) &&
                validateEmail(false) &&
                validatePassword(false) &&
                validatePasswordConfirm(false) &&
                validateTerms(false)
            ) {
                updateClientAlert('');
            }
        }

        nicknameInput.addEventListener('blur', function () {
            touched.nickname = true;
            validateNickname(true);
        });
        nicknameInput.addEventListener('input', function () {
            if (touched.nickname || hasSubmitted) {
                validateNickname(true);
                refreshAlertIfResolved();
            }
        });

        emailInput.addEventListener('blur', function () {
            touched.email = true;
            validateEmail(true);
        });
        emailInput.addEventListener('input', function () {
            if (touched.email || hasSubmitted) {
                validateEmail(true);
                refreshAlertIfResolved();
            }
        });

        passwordInput.addEventListener('blur', function () {
            touched.password = true;
            validatePassword(true);
        });
        passwordInput.addEventListener('input', function () {
            updatePasswordStrength();
            if (touched.password || hasSubmitted) {
                validatePassword(true);
            }
            if (confirmInput.value !== '' || touched.confirm || hasSubmitted) {
                validatePasswordConfirm(true);
            }
            refreshAlertIfResolved();
        });

        confirmInput.addEventListener('blur', function () {
            touched.confirm = true;
            validatePasswordConfirm(true);
        });
        confirmInput.addEventListener('input', function () {
            if (touched.confirm || hasSubmitted) {
                validatePasswordConfirm(true);
                refreshAlertIfResolved();
            }
        });

        termsInput.addEventListener('change', function () {
            touched.terms = true;
            validateTerms(true);
            refreshAlertIfResolved();
        });

        form.addEventListener('submit', function (event) {
            hasSubmitted = true;
            touched.nickname = true;
            touched.email = true;
            touched.password = true;
            touched.confirm = true;
            touched.terms = true;

            const checks = [
                { valid: validateNickname(true), element: nicknameInput },
                { valid: validateEmail(true), element: emailInput },
                { valid: validatePassword(true), element: passwordInput },
                { valid: validatePasswordConfirm(true), element: confirmInput },
                { valid: validateTerms(true), element: termsInput },
            ];

            const firstInvalid = checks.find(function (item) {
                return !item.valid;
            });

            if (firstInvalid) {
                event.preventDefault();
                updateClientAlert('Popraw zaznaczone pola przed założeniem konta.');
                firstInvalid.element.focus();
                return;
            }

            updateClientAlert('');
        });

        updatePasswordStrength();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initPasswordToggles();
            initRegisterValidation();
        });
    } else {
        initPasswordToggles();
        initRegisterValidation();
    }
})();
