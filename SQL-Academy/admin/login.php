<?php
// admin/login.php
session_start();
ob_start();

require_once __DIR__ . '/../config/database.php';

// If already logged in as admin, go to dashboard
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['ajax'])) {
    $username_email = trim($_POST['username_email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username_email) || empty($password)) {
        $error = 'Please enter both username/email and password.';
    } else {
        $stmt = $conn->prepare("SELECT user_id, full_name, username, email, password_hash, role FROM users WHERE (username = ? OR email = ?) AND role = 'admin' LIMIT 1");
        $stmt->bind_param("ss", $username_email, $username_email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password_hash'])) {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $user['user_id'];
                $_SESSION['admin_name'] = $user['full_name'];
                $_SESSION['admin_username'] = $user['username'];
                $_SESSION['admin_role'] = $user['role'];
                session_regenerate_id(true);
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Invalid password.';
            }
        } else {
            $error = 'Admin account not found.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | SQL Learning System</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;600;800&family=Rajdhani:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Rajdhani', sans-serif;
            background: #0a0f1e;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        .bg-glow {
            position: fixed;
            inset: 0;
            background: radial-gradient(circle at 20% 40%, rgba(34,211,238,0.08) 0%, transparent 60%),
                        radial-gradient(circle at 80% 70%, rgba(167,139,250,0.08) 0%, transparent 60%);
            z-index: 0;
        }
        .grid-overlay {
            position: fixed;
            inset: 0;
            background-image: linear-gradient(rgba(34,211,238,0.03) 1px, transparent 1px),
                              linear-gradient(90deg, rgba(34,211,238,0.03) 1px, transparent 1px);
            background-size: 50px 50px;
            z-index: 1;
            pointer-events: none;
        }
        .login-container {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 420px;
            padding: 20px;
        }
        .glass-card {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.09);
            border-radius: 24px;
            backdrop-filter: blur(20px);
            padding: 40px 32px;
            position: relative;
            overflow: hidden;
        }
        .glass-card::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 24px;
            padding: 1px;
            background: linear-gradient(135deg, rgba(34,211,238,0.2), rgba(167,139,250,0.1), transparent 60%);
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            pointer-events: none;
        }
        .logo { text-align: center; margin-bottom: 24px; }
        .logo span {
            font-family: 'Orbitron', monospace;
            font-size: 1.2rem;
            font-weight: 800;
            background: linear-gradient(135deg, #22d3ee, #a78bfa);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        h2 {
            font-family: 'Orbitron', monospace;
            font-size: 1.6rem;
            font-weight: 600;
            color: #f0f9ff;
            text-align: center;
            margin-bottom: 8px;
        }
        .sub {
            text-align: center;
            color: #94a3b8;
            margin-bottom: 32px;
            font-size: 0.85rem;
        }
        .form-group { margin-bottom: 20px; }
        label {
            display: block;
            font-family: 'Orbitron', monospace;
            font-size: 0.7rem;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #94a3b8;
            margin-bottom: 8px;
        }
        input {
            width: 100%;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 12px;
            padding: 14px 16px;
            font-family: 'Rajdhani', sans-serif;
            font-size: 1rem;
            color: #f0f9ff;
            outline: none;
            transition: all 0.2s;
        }
        input:focus {
            border-color: rgba(34,211,238,0.4);
            box-shadow: 0 0 0 3px rgba(34,211,238,0.1);
        }
        button {
            width: 100%;
            background: linear-gradient(135deg, #0891b2, #0e7490);
            border: none;
            border-radius: 12px;
            padding: 14px;
            font-family: 'Orbitron', monospace;
            font-size: 0.8rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #ecfeff;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(34,211,238,0.2);
        }
        .error {
            background: rgba(239,68,68,0.15);
            border-left: 3px solid #ef4444;
            padding: 12px 16px;
            border-radius: 8px;
            color: #fca5a5;
            font-size: 0.85rem;
            margin-bottom: 20px;
        }
        .back-link {
            text-align: center;
            margin-top: 24px;
        }
        .back-link a, .register-link {
            color: #22d3ee;
            text-decoration: none;
            font-size: 0.8rem;
            transition: color 0.2s;
            cursor: pointer;
        }
        .back-link a:hover, .register-link:hover { color: #a78bfa; }

        /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(8px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background: #0f172a;
            border: 1px solid rgba(34,211,238,0.3);
            border-radius: 24px;
            max-width: 450px;
            width: 90%;
            padding: 30px;
            position: relative;
            box-shadow: 0 20px 35px rgba(0,0,0,0.5);
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .modal-header h3 {
            font-family: 'Orbitron', monospace;
            color: #22d3ee;
        }
        .close-modal {
            background: none;
            border: none;
            color: #94a3b8;
            font-size: 28px;
            cursor: pointer;
            width: auto;
            padding: 0 8px;
        }
        .close-modal:hover {
            color: #ef4444;
            transform: none;
            box-shadow: none;
        }
        .modal-message {
            margin-top: 15px;
            padding: 10px;
            border-radius: 8px;
            display: none;
        }
        .success { background: rgba(34,197,94,0.2); color: #4ade80; border-left: 3px solid #22c55e; }
        .error-modal { background: rgba(239,68,68,0.2); color: #f87171; border-left: 3px solid #ef4444; }
    </style>
</head>
<body>
<div class="bg-glow"></div>
<div class="grid-overlay"></div>
<div class="login-container">
    <div class="glass-card">
        <div class="logo"><span>◈ ADMIN PANEL ◈</span></div>
        <h2>Access Restricted</h2>
        <div class="sub">Administrator authentication required</div>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="" id="loginForm">
            <div class="form-group">
                <label>Username or Email</label>
                <input type="text" name="username_email" required autofocus>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit">Login →</button>
        </form>
        <div class="back-link">
            <a href="../index.php">← Back to Main Site</a> &nbsp;|&nbsp;
            <span class="register-link" id="openRegisterModal">➕ Register New Admin</span>
        </div>
    </div>
</div>

<!-- Modal for Admin Registration -->
<div id="registerModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Register Administrator</h3>
            <button class="close-modal" id="closeModalBtn">&times;</button>
        </div>
        <form id="registerForm">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" id="full_name" required>
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" id="username" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" id="email" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" id="password" required>
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" id="confirm_password" required>
            </div>
            <button type="submit" id="registerBtn">Register Admin →</button>
        </form>
        <div id="modalMessage" class="modal-message"></div>
    </div>
</div>

<script>
    const modal = document.getElementById('registerModal');
    const openBtn = document.getElementById('openRegisterModal');
    const closeBtn = document.getElementById('closeModalBtn');
    const registerForm = document.getElementById('registerForm');
    const modalMessage = document.getElementById('modalMessage');

    openBtn.onclick = () => {
        modal.style.display = 'flex';
        modalMessage.style.display = 'none';
        registerForm.reset();
    };
    closeBtn.onclick = () => modal.style.display = 'none';
    window.onclick = (e) => { if (e.target === modal) modal.style.display = 'none'; };

    registerForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const full_name = document.getElementById('full_name').value.trim();
        const username = document.getElementById('username').value.trim();
        const email = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value;
        const confirm_password = document.getElementById('confirm_password').value;

        if (!full_name || !username || !email || !password || !confirm_password) {
            showMessage('All fields are required.', 'error');
            return;
        }
        if (password !== confirm_password) {
            showMessage('Passwords do not match.', 'error');
            return;
        }
        if (password.length < 4) {
            showMessage('Password must be at least 4 characters.', 'error');
            return;
        }

        const formData = new FormData();
        formData.append('ajax', 1);
        formData.append('action', 'register_admin');
        formData.append('full_name', full_name);
        formData.append('username', username);
        formData.append('email', email);
        formData.append('password', password);

        try {
            const response = await fetch('register_admin.php', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            if (data.success) {
                showMessage(data.message, 'success');
                setTimeout(() => {
                    modal.style.display = 'none';
                    // Optionally reload page to allow login with new admin
                    location.reload();
                }, 1500);
            } else {
                showMessage(data.message, 'error');
            }
        } catch (err) {
            showMessage('Network error. Please try again.', 'error');
        }
    });

    function showMessage(msg, type) {
        modalMessage.textContent = msg;
        modalMessage.className = `modal-message ${type === 'success' ? 'success' : 'error-modal'}`;
        modalMessage.style.display = 'block';
    }
</script>
</body>
</html>
<?php ob_end_flush(); ?>