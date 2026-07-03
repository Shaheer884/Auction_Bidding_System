document.addEventListener('DOMContentLoaded', () => {
    // 1. Dynamic Countdown Timers
    const countdownElements = document.querySelectorAll('[data-countdown]');
    
    if (countdownElements.length > 0) {
        const updateTimers = () => {
            const now = new Date().getTime();
            
            countdownElements.forEach(el => {
                const endTime = new Date(el.dataset.countdown).getTime();
                const distance = endTime - now;
                
                if (distance < 0) {
                    el.innerHTML = '<span class="text-danger fw-bold">Expired</span>';
                    // Optional: auto-refresh page if it is a detail page and just expired
                    if (el.dataset.refresh === "true") {
                        el.dataset.refresh = "false"; // prevent infinite reload loops
                        setTimeout(() => location.reload(), 2000);
                    }
                } else {
                    const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                    const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                    const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                    const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                    
                    let timeStr = "";
                    if (days > 0) timeStr += `${days}d `;
                    if (hours > 0 || days > 0) timeStr += `${hours}h `;
                    if (minutes > 0 || hours > 0 || days > 0) timeStr += `${minutes}m `;
                    timeStr += `${seconds}s`;
                    
                    el.innerHTML = `<span class="text-info font-monospace">${timeStr}</span>`;
                }
            });
        };
        
        updateTimers();
        setInterval(updateTimers, 1000);
    }

    // 2. Image Upload Preview
    const imageInput = document.querySelector('.image-preview-input');
    const imagePreview = document.querySelector('.image-preview-target');
    
    if (imageInput && imagePreview) {
        imageInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.addEventListener('load', function() {
                    imagePreview.setAttribute('src', this.result);
                    imagePreview.style.display = 'block';
                    
                    // Hide placeholder text icon if present
                    const placeholder = document.querySelector('.preview-placeholder');
                    if (placeholder) placeholder.style.display = 'none';
                });
                reader.readAsDataURL(file);
            }
        });
    }

    // 3. Password Strength and Confirm Validation
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    const strengthIndicator = document.getElementById('password-strength');
    const matchIndicator = document.getElementById('password-match');
    const registerForm = document.getElementById('register-form');

    if (password) {
        password.addEventListener('input', () => {
            const val = password.value;
            let score = 0;
            
            if (val.length >= 6) score++;
            if (/[A-Z]/.test(val)) score++;
            if (/[0-9]/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;

            if (strengthIndicator) {
                if (val.length === 0) {
                    strengthIndicator.innerHTML = '';
                    strengthIndicator.className = '';
                } else if (score < 2) {
                    strengthIndicator.innerHTML = 'Weak Password';
                    strengthIndicator.className = 'text-danger small mt-1';
                } else if (score < 4) {
                    strengthIndicator.innerHTML = 'Medium Password';
                    strengthIndicator.className = 'text-warning small mt-1';
                } else {
                    strengthIndicator.innerHTML = 'Strong Password';
                    strengthIndicator.className = 'text-success small mt-1';
                }
            }
        });
    }

    if (password && confirmPassword && matchIndicator) {
        const checkMatch = () => {
            if (confirmPassword.value.length === 0) {
                matchIndicator.innerHTML = '';
            } else if (password.value === confirmPassword.value) {
                matchIndicator.innerHTML = 'Passwords match';
                matchIndicator.className = 'text-success small mt-1';
            } else {
                matchIndicator.innerHTML = 'Passwords do not match';
                matchIndicator.className = 'text-danger small mt-1';
            }
        };
        password.addEventListener('input', checkMatch);
        confirmPassword.addEventListener('input', checkMatch);
    }

    if (registerForm) {
        registerForm.addEventListener('submit', (e) => {
            if (password && confirmPassword && password.value !== confirmPassword.value) {
                e.preventDefault();
                alert('Passwords do not match. Please verify.');
            }
        });
    }
});
