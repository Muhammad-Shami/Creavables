// Basic browser-side form validation foundation. Server-side validation is still required.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.needs-validation').forEach(form => {
        form.addEventListener('submit', event => {
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirmPassword');
            if (password && confirmPassword && password.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity('Passwords do not match.');
            } else if (confirmPassword) {
                confirmPassword.setCustomValidity('');
            }
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            } else {
                const action = form.getAttribute('action');
                if (!action || action === '#' || action === '') {
                    // Prevent placeholder forms from appearing to submit real data.
                    event.preventDefault();
                    const notice = form.querySelector('.form-notice');
                    if (notice) notice.textContent = 'Form layout validated. Backend processing will be added later.';
                }
            }
            form.classList.add('was-validated');
        });
    });
});
