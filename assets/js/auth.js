// RESHIRE - Authentication JavaScript (PHP Backend)

const API_BASE_URL = 'http://localhost/Reshare/api';

// Password visibility toggle
function togglePassword() {
    const passwordInputs = document.querySelectorAll('input[type="password"]');
    passwordInputs.forEach(input => {
        const icon = input.parentElement.querySelector('.password-toggle i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    });
}

// Handle login form submission
async function handleLogin(event) {
    event.preventDefault();

    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;

    if (!email || !password) {
        showToast('Please fill in all fields', 'error');
        return;
    }

    const submitBtn = event.target.querySelector('button[type="submit"]');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Signing in...';
    submitBtn.disabled = true;

    try {
        const response = await fetch(`${API_BASE_URL}/auth/login`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, password })
        });

        const data = await response.json();

        if (response.ok) {
            localStorage.setItem('reshire_token', data.token);
            localStorage.setItem('reshire_user', JSON.stringify(data.user));
            showToast('Login successful! Redirecting...', 'success');

            setTimeout(() => {
                window.location.href = 'dashboard/dashboard.html';
            }, 1000);
        } else {
            showToast(data.error || 'Login failed', 'error');
            submitBtn.innerHTML = 'Sign In';
            submitBtn.disabled = false;
        }
    } catch (error) {
        showToast('Network error. Please try again.', 'error');
        submitBtn.innerHTML = 'Sign In';
        submitBtn.disabled = false;
    }
}

// Handle registration
async function handleRegister(event) {
    event.preventDefault();

    const companyName = document.getElementById('companyName').value;
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirmPassword').value;

    if (!companyName || !email || !password || !confirmPassword) {
        showToast('Please fill in all fields', 'error');
        return;
    }

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        showToast('Invalid email format', 'error');
        return;
    }

    if (password.length < 8) {
        showToast('Password must be at least 8 characters', 'error');
        return;
    }

    if (password !== confirmPassword) {
        showToast('Passwords do not match', 'error');
        return;
    }

    const submitBtn = event.target.querySelector('button[type="submit"]');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Creating account...';
    submitBtn.disabled = true;

    try {
        const response = await fetch(`${API_BASE_URL}/auth/register`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                company_name: companyName,
                email: email,
                password: password,
                confirm_password: confirmPassword
            })
        });

        const data = await response.json();

        if (response.ok) {
            localStorage.setItem('reshire_token', data.token);
            localStorage.setItem('reshire_user', JSON.stringify(data.user));
            showToast('Account created successfully! Welcome to RESHIRE.', 'success');
            setTimeout(() => {
                window.location.href = 'dashboard/dashboard.html';
            }, 1000);
        } else {
            showToast(data.error || 'Registration failed', 'error');
            submitBtn.innerHTML = 'Create Account';
            submitBtn.disabled = false;
        }
    } catch (error) {
        showToast('Network error. Please try again.', 'error');
        submitBtn.innerHTML = 'Create Account';
        submitBtn.disabled = false;
    }
}

// Handle forgot password
async function handleForgotPassword(event) {
    event.preventDefault();

    const email = document.getElementById('email').value;

    if (!email) {
        showToast('Please enter your email', 'error');
        return;
    }

    const submitBtn = event.target.querySelector('button[type="submit"]');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Sending...';
    submitBtn.disabled = true;

    try {
        const response = await fetch(`${API_BASE_URL}/auth/forgot-password`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email })
        });

        const data = await response.json();

        showToast(data.message || 'Reset link sent!', 'success');
        submitBtn.innerHTML = 'Reset Password';
        submitBtn.disabled = false;
    } catch (error) {
        showToast('Network error. Please try again.', 'error');
        submitBtn.innerHTML = 'Reset Password';
        submitBtn.disabled = false;
    }
}

// Logout
function logout() {
    if (confirm('Are you sure you want to logout?')) {
        localStorage.removeItem('reshire_token');
        localStorage.removeItem('reshire_user');
        showToast('Logged out successfully', 'info');
        setTimeout(() => {
            window.location.href = '../index.html';
        }, 1000);
    }
}

// Check if user is authenticated
function isAuthenticated() {
    const token = localStorage.getItem('reshire_token');
    const user = localStorage.getItem('reshire_user');

    if (!token || !user) {
        window.location.href = '../auth/login.html';
        return false;
    }

    return JSON.parse(user);
}

// Get auth header for API calls
function getAuthHeader() {
    const token = localStorage.getItem('reshire_token');
    return token ? { 'Authorization': 'Bearer ' + token } : {};
}

// Export functions
window.togglePassword = togglePassword;
window.handleLogin = handleLogin;
window.handleRegister = handleRegister;
window.handleForgotPassword = handleForgotPassword;
window.logout = logout;
window.isAuthenticated = isAuthenticated;
window.getAuthHeader = getAuthHeader;