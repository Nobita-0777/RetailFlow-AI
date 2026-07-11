document.getElementById('loginForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const username = document.getElementById('username').value;
    const password = document.getElementById('password').value;

    // Admin Login
    if (username === 'admin' && password === 'admin123') {
        localStorage.setItem('isLoggedIn', 'true');
        localStorage.setItem('username', 'admin');
        localStorage.setItem('userRole', 'admin');
        window.location.href = 'dashboard.html';
    }
    // Staff Login - Redirect to staff dashboard
    else if (username === 'staff' && password === 'staff123') {
        localStorage.setItem('isLoggedIn', 'true');
        localStorage.setItem('username', 'staff');
        localStorage.setItem('userRole', 'staff');
        window.location.href = 'staff-dashboard.html';
    }
    else {
        alert('Invalid credentials!\n\nAdmin: admin / admin123\nStaff: staff / staff123');
    }
});