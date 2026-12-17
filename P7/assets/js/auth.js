/* ==========================================================================
   Portal PemWeb — Auth Validation & Interactive Helpers
   ========================================================================== */

(() => {
  'use strict';

  const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  const USERNAME_REGEX = /^[a-zA-Z0-9_]{3,24}$/;
  const MIN_PASSWORD_LENGTH = 8;

  /**
   * Mark a form control as valid or invalid and sync aria-invalid + message.
   */
  function setFieldState(input, isValid, message) {
    if (!input) return;

    const feedbackId = input.getAttribute('data-feedback');
    const feedbackEl = feedbackId ? document.getElementById(feedbackId) : null;

    if (isValid) {
      input.classList.remove('is-invalid');
      input.classList.add('is-valid');
      input.setAttribute('aria-invalid', 'false');
      if (feedbackEl) feedbackEl.textContent = '';
    } else {
      input.classList.remove('is-valid');
      input.classList.add('is-invalid');
      input.setAttribute('aria-invalid', 'true');
      if (feedbackEl && message) feedbackEl.textContent = message;
    }
  }

  /**
   * Render an accessible status banner (success or error) inside a container.
   */
  function showBanner(container, type, title, details) {
    if (!container) return;

    const isSuccess = type === 'success';
    const alertClass = isSuccess ? 'alert-semantic-success' : 'alert-semantic-danger';
    const iconClass = isSuccess ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill';

    container.className = `alert ${alertClass} d-flex align-items-start gap-2 mb-4`;
    container.setAttribute('role', 'alert');
    container.innerHTML = `
      <i class="bi ${iconClass} mt-1 flex-shrink-0" aria-hidden="true"></i>
      <div>
        <div class="fw-semibold">${title}</div>
        <div class="small mt-1">${details}</div>
      </div>
    `;
    container.classList.remove('d-none');
  }

  function clearBanner(container) {
    if (!container) return;
    container.classList.add('d-none');
    container.innerHTML = '';
  }

  /**
   * Toggle password visibility for inputs wired with [data-toggle-password].
   */
  function initPasswordToggles() {
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
      button.addEventListener('click', () => {
        const targetId = button.getAttribute('data-toggle-password');
        const input = document.getElementById(targetId);
        if (!input) return;

        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(isHidden));
        button.setAttribute(
          'aria-label',
          isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'
        );

        const icon = button.querySelector('i');
        if (icon) {
          icon.classList.toggle('bi-eye', !isHidden);
          icon.classList.toggle('bi-eye-slash', isHidden);
        }
      });
    });
  }

  /**
   * Evaluate password strength (0..4) and return level + label.
   */
  function evaluatePasswordStrength(value) {
    if (!value) {
      return { level: 0, label: 'Belum diisi', textClass: 'text-secondary' };
    }

    let score = 0;
    if (value.length >= MIN_PASSWORD_LENGTH) score += 1;
    if (/[a-z]/.test(value) && /[A-Z]/.test(value)) score += 1;
    if (/\d/.test(value)) score += 1;
    if (/[^a-zA-Z0-9]/.test(value) || value.length >= 12) score += 1;

    const level = Math.max(1, Math.min(4, score));
    const map = {
      1: { label: 'Lemah — gunakan minimal 8 karakter dan variasi angka/huruf', textClass: 'text-danger' },
      2: { label: 'Cukup — tambahkan huruf kapital atau simbol', textClass: 'text-warning' },
      3: { label: 'Kuat — kombinasi karakter sudah baik', textClass: 'text-primary' },
      4: { label: 'Sangat kuat — kata sandi aman', textClass: 'text-success' }
    };

    return { level, ...map[level] };
  }

  /**
   * Initialize Login Form & Forgot Password Modal.
   */
  function initLoginForm() {
    const form = document.getElementById('loginForm');
    if (!form) return;

    const emailInput = document.getElementById('loginEmail');
    const passwordInput = document.getElementById('loginPassword');
    const rememberCheck = document.getElementById('rememberMe');
    const feedbackBanner = document.getElementById('loginBanner');

    function validateEmail() {
      const val = emailInput.value.trim();
      if (!val) {
        setFieldState(emailInput, false, 'Alamat email wajib diisi.');
        return false;
      }
      if (!EMAIL_REGEX.test(val)) {
        setFieldState(emailInput, false, 'Masukkan format email yang valid (contoh: nama@its.ac.id).');
        return false;
      }
      setFieldState(emailInput, true);
      return true;
    }

    function validatePassword() {
      const val = passwordInput.value;
      if (!val) {
        setFieldState(passwordInput, false, 'Kata sandi wajib diisi.');
        return false;
      }
      if (val.length < MIN_PASSWORD_LENGTH) {
        setFieldState(
          passwordInput,
          false,
          `Kata sandi minimal ${MIN_PASSWORD_LENGTH} karakter.`
        );
        return false;
      }
      setFieldState(passwordInput, true);
      return true;
    }

    emailInput.addEventListener('blur', validateEmail);
    passwordInput.addEventListener('blur', validatePassword);

    form.addEventListener('submit', (event) => {
      event.preventDefault();
      clearBanner(feedbackBanner);

      const isEmailValid = validateEmail();
      const isPasswordValid = validatePassword();

      if (!isEmailValid || !isPasswordValid) {
        showBanner(
          feedbackBanner,
          'danger',
          'Periksa kembali formulir masuk Anda',
          'Pastikan email valid dan kata sandi memenuhi panjang minimal 8 karakter.'
        );
        const firstInvalid = form.querySelector('.is-invalid');
        if (firstInvalid) firstInvalid.focus();
        return;
      }

      const rememberText = rememberCheck && rememberCheck.checked
        ? 'Sesi Anda akan diingat pada perangkat ini.'
        : 'Sesi standar aktif untuk kunjungan ini.';

      showBanner(
        feedbackBanner,
        'success',
        'Validasi berhasil (Mode Demo)',
        `Selamat datang kembali, ${emailInput.value.trim()}. ${rememberText}`
      );
    });

    // Forgot Password Modal Form
    const forgotForm = document.getElementById('forgotPasswordForm');
    if (forgotForm) {
      const resetEmail = document.getElementById('resetEmail');
      const resetBanner = document.getElementById('resetBanner');

      forgotForm.addEventListener('submit', (event) => {
        event.preventDefault();
        clearBanner(resetBanner);

        const val = resetEmail.value.trim();
        if (!EMAIL_REGEX.test(val)) {
          setFieldState(resetEmail, false, 'Masukkan alamat email yang valid untuk menerima tautan reset.');
          resetEmail.focus();
          return;
        }

        setFieldState(resetEmail, true);
        showBanner(
          resetBanner,
          'success',
          'Tautan reset dikirim (Mode Demo)',
          `Instruksi pemulihan kata sandi telah disiapkan untuk ${val}.`
        );
      });
    }
  }

  /**
   * Initialize Registration Form, Password Strength Meter, and Terms Modal.
   */
  function initRegisterForm() {
    const form = document.getElementById('registerForm');
    if (!form) return;

    const fullNameInput = document.getElementById('fullName');
    const usernameInput = document.getElementById('username');
    const emailInput = document.getElementById('registerEmail');
    const passwordInput = document.getElementById('registerPassword');
    const confirmInput = document.getElementById('confirmPassword');
    const termsCheck = document.getElementById('termsCheck');
    const acceptTermsBtn = document.getElementById('acceptTermsBtn');
    const feedbackBanner = document.getElementById('registerBanner');

    const strengthBar = document.getElementById('passwordStrengthBar');
    const strengthText = document.getElementById('passwordStrengthText');

    function updateStrengthUI() {
      if (!strengthBar || !strengthText) return;
      const result = evaluatePasswordStrength(passwordInput.value);
      strengthBar.setAttribute('data-level', String(result.level));
      strengthBar.setAttribute('aria-valuenow', String(result.level * 25));
      strengthText.textContent = result.label;
      strengthText.className = `strength-label mt-1 ${result.textClass}`;
    }

    function validateFullName() {
      const val = fullNameInput.value.trim();
      if (val.length < 3) {
        setFieldState(fullNameInput, false, 'Nama lengkap minimal 3 karakter.');
        return false;
      }
      setFieldState(fullNameInput, true);
      return true;
    }

    function validateUsername() {
      const val = usernameInput.value.trim();
      if (!USERNAME_REGEX.test(val)) {
        setFieldState(
          usernameInput,
          false,
          'Username terdiri dari 3–24 karakter (huruf, angka, atau garis bawah).'
        );
        return false;
      }
      setFieldState(usernameInput, true);
      return true;
    }

    function validateEmail() {
      const val = emailInput.value.trim();
      if (!EMAIL_REGEX.test(val)) {
        setFieldState(emailInput, false, 'Masukkan format email yang valid.');
        return false;
      }
      setFieldState(emailInput, true);
      return true;
    }

    function validatePassword() {
      const val = passwordInput.value;
      if (val.length < MIN_PASSWORD_LENGTH) {
        setFieldState(
          passwordInput,
          false,
          `Kata sandi minimal ${MIN_PASSWORD_LENGTH} karakter.`
        );
        return false;
      }
      setFieldState(passwordInput, true);
      return true;
    }

    function validateConfirmPassword() {
      const val = confirmInput.value;
      if (!val) {
        setFieldState(confirmInput, false, 'Konfirmasi kata sandi wajib diisi.');
        return false;
      }
      if (val !== passwordInput.value) {
        setFieldState(confirmInput, false, 'Konfirmasi kata sandi tidak cocok.');
        return false;
      }
      setFieldState(confirmInput, true);
      return true;
    }

    function validateTerms() {
      if (!termsCheck.checked) {
        setFieldState(termsCheck, false, 'Anda harus menyetujui Syarat & Ketentuan terlebih dahulu.');
        return false;
      }
      setFieldState(termsCheck, true);
      return true;
    }

    fullNameInput.addEventListener('blur', validateFullName);
    usernameInput.addEventListener('blur', validateUsername);
    emailInput.addEventListener('blur', validateEmail);
    passwordInput.addEventListener('input', () => {
      updateStrengthUI();
      if (confirmInput.value) validateConfirmPassword();
    });
    passwordInput.addEventListener('blur', validatePassword);
    confirmInput.addEventListener('input', () => {
      if (confirmInput.classList.contains('is-invalid') || confirmInput.classList.contains('is-valid')) {
        validateConfirmPassword();
      }
    });
    confirmInput.addEventListener('blur', validateConfirmPassword);
    termsCheck.addEventListener('change', validateTerms);

    if (acceptTermsBtn) {
      acceptTermsBtn.addEventListener('click', () => {
        termsCheck.checked = true;
        validateTerms();
      });
    }

    form.addEventListener('submit', (event) => {
      event.preventDefault();
      clearBanner(feedbackBanner);

      const checks = [
        validateFullName(),
        validateUsername(),
        validateEmail(),
        validatePassword(),
        validateConfirmPassword(),
        validateTerms()
      ];

      if (checks.includes(false)) {
        showBanner(
          feedbackBanner,
          'danger',
          'Formulir pendaftaran belum lengkap',
          'Perbaiki kolom yang ditandai merah sebelum melanjutkan pendaftaran.'
        );
        const firstInvalid = form.querySelector('.is-invalid');
        if (firstInvalid) firstInvalid.focus();
        return;
      }

      showBanner(
        feedbackBanner,
        'success',
        'Akun berhasil divalidasi (Mode Demo)',
        `Pendaftaran atas nama ${fullNameInput.value.trim()} (@${usernameInput.value.trim()}) siap diproses.`
      );
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initPasswordToggles();
    initLoginForm();
    initRegisterForm();
  });
})();
