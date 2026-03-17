<?php
/**
 * LearnHub LMS — One-time Setup Script
 * Visit this page ONCE after importing database.sql
 * It creates the 3 demo user accounts with correct password hashes.
 * DELETE or rename this file after use for security.
 */
require_once 'includes/db.php';

$errors   = [];
$success  = [];
$password = 'password'; // default demo password

$demo_users = [
    ['Admin User',       'admin@lms.com',      'admin'],
    ['John Instructor',  'instructor@lms.com', 'instructor'],
    ['Jane Student',     'student@lms.com',    'student'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_setup'])) {
    foreach ($demo_users as [$name, $email, $role]) {
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE password = VALUES(password), role = VALUES(role)");
        $stmt->bind_param("ssss", $name, $email, $hash, $role);
        if ($stmt->execute()) {
            $success[] = "✅ Created / updated: <strong>$email</strong> (role: $role)";
        } else {
            $errors[] = "❌ Failed for $email: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>LearnHub Setup — Installation Wizard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Syne:wght@400;500;600;700;800&family=Space+Grotesk:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root {
            --setup-primary: #4f46e5;
            --setup-primary-dark: #4338ca;
            --setup-primary-light: #818cf8;
            --setup-success: #10b981;
            --setup-warning: #f59e0b;
            --setup-danger: #ef4444;
            --setup-dark: #0f172a;
            --setup-light: #f8fafc;
            --setup-border: #e2e8f0;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated Background */
        .animated-bg {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            overflow: hidden;
        }

        .floating-shape {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 20s infinite;
        }

        .shape-1 {
            width: 400px;
            height: 400px;
            top: -200px;
            left: -200px;
            background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
            animation: float 25s infinite;
        }

        .shape-2 {
            width: 500px;
            height: 500px;
            bottom: -250px;
            right: -250px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: float 30s infinite reverse;
        }

        .shape-3 {
            width: 300px;
            height: 300px;
            top: 20%;
            right: 10%;
            background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, transparent 70%);
            animation: float 22s infinite;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            33% { transform: translate(30px, -30px) rotate(120deg); }
            66% { transform: translate(-20px, 20px) rotate(240deg); }
        }

        /* Main Container */
        .setup-container {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 650px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 40px;
            padding: 50px;
            box-shadow: 0 50px 100px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.3);
            animation: fadeIn 0.6s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Header */
        .setup-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .setup-icon {
            font-size: 4rem;
            margin-bottom: 15px;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .setup-header h2 {
            font-family: 'Syne', sans-serif;
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--setup-dark);
            margin-bottom: 8px;
        }

        .setup-header p {
            color: #6b7280;
            font-size: 1rem;
        }

        /* Alert Messages */
        .alert-modern {
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 25px;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-modern.success {
            background: #d1fae5;
            border: 1px solid #a7f3d0;
        }

        .alert-modern.warning {
            background: #fef3c7;
            border: 1px solid #fde68a;
        }

        .alert-modern.error {
            background: #fee2e2;
            border: 1px solid #fecaca;
        }

        .alert-message {
            color: #065f46;
            font-size: 0.9rem;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .alert-message i {
            font-size: 1rem;
        }

        /* Success Content */
        .success-content {
            background: rgba(79, 70, 229, 0.05);
            border: 1px solid rgba(79, 70, 229, 0.2);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 25px;
        }

        .success-title {
            font-family: 'Syne', sans-serif;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--setup-dark);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .success-title i {
            color: var(--setup-success);
        }

        .password-box {
            background: #f1f5f9;
            border-radius: 12px;
            padding: 12px 16px;
            margin: 15px 0;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px dashed var(--setup-border);
        }

        .password-box code {
            font-size: 1rem;
            color: var(--setup-primary);
            background: white;
            padding: 4px 10px;
            border-radius: 8px;
            border: 1px solid var(--setup-border);
        }

        /* Table */
        .table-modern {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .table-modern th {
            background: #f1f5f9;
            padding: 12px 15px;
            text-align: left;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #475569;
        }

        .table-modern td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--setup-border);
            font-size: 0.9rem;
        }

        .table-modern tr:last-child td {
            border-bottom: none;
        }

        .table-modern tr:hover td {
            background: #f8fafc;
        }

        .role-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .role-badge.admin { background: #fee2e2; color: #991b1b; }
        .role-badge.instructor { background: #dbeafe; color: #1e40af; }
        .role-badge.student { background: #d1fae5; color: #065f46; }

        /* Warning Box */
        .warning-box {
            background: #fef3c7;
            border: 1px solid #fde68a;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .warning-box p {
            color: #92400e;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .warning-box i {
            color: #f59e0b;
            font-size: 1.2rem;
        }

        /* Demo List */
        .demo-list {
            border: 1px solid var(--setup-border);
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .demo-list h4 {
            font-family: 'Syne', sans-serif;
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 15px;
            color: var(--setup-dark);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .demo-list h4 i {
            color: var(--setup-primary);
        }

        .demo-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid var(--setup-border);
        }

        .demo-item:last-child {
            border-bottom: none;
        }

        .demo-info {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .demo-name {
            font-weight: 600;
            color: var(--setup-dark);
        }

        .demo-role {
            font-size: 0.7rem;
            padding: 2px 8px;
            border-radius: 50px;
            background: #f1f5f9;
            color: #64748b;
        }

        .demo-email {
            font-family: 'Space Grotesk', monospace;
            font-size: 0.85rem;
            color: var(--setup-primary);
            background: #f1f5f9;
            padding: 4px 10px;
            border-radius: 50px;
        }

        .password-note {
            margin-top: 15px;
            padding: 12px;
            background: #f1f5f9;
            border-radius: 12px;
            font-size: 0.85rem;
            color: #475569;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .password-note code {
            background: white;
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 0.9rem;
            color: var(--setup-primary);
        }

        /* Button */
        .btn-setup {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--setup-primary), #8b5cf6);
            color: white;
            border: none;
            border-radius: 60px;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-setup::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s ease;
        }

        .btn-setup:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 40px rgba(79, 70, 229, 0.3);
        }

        .btn-setup:hover::before {
            left: 100%;
        }

        .btn-setup i {
            transition: transform 0.3s ease;
        }

        .btn-setup:hover i {
            transform: rotate(180deg);
        }

        .btn-login {
            display: block;
            text-align: center;
            background: linear-gradient(135deg, var(--setup-success), #059669);
            color: white;
            padding: 16px;
            border-radius: 60px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.3s ease;
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.2);
        }

        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 40px rgba(16, 185, 129, 0.3);
        }

        /* Footer Note */
        .security-note {
            margin-top: 25px;
            padding: 12px;
            background: #fee2e2;
            border-radius: 12px;
            font-size: 0.8rem;
            color: #991b1b;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .security-note i {
            font-size: 1rem;
        }

        /* Responsive */
        @media (max-width: 640px) {
            .setup-container {
                padding: 30px 20px;
            }
            
            .setup-header h2 {
                font-size: 1.8rem;
            }
            
            .demo-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
            
            .table-modern {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="animated-bg">
        <div class="floating-shape shape-1"></div>
        <div class="floating-shape shape-2"></div>
        <div class="floating-shape shape-3"></div>
    </div>

    <!-- Main Container -->
    <div class="setup-container">
        <div class="setup-header">
            <div class="setup-icon">🎓</div>
            <h2>LearnHub Setup Wizard</h2>
            <p>Complete your LMS installation in seconds</p>
        </div>

        <?php if (!empty($success)): ?>
            <!-- Success State -->
            <div class="alert-modern success">
                <?php foreach ($success as $s): ?>
                <div class="alert-message">
                    <i class="fas fa-check-circle" style="color: #10b981;"></i>
                    <?= $s ?>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="success-content">
                <div class="success-title">
                    <i class="fas fa-crown"></i>
                    Setup Complete! 🎉
                </div>
                
                <div class="password-box">
                    <i class="fas fa-key" style="color: var(--setup-primary);"></i>
                    <span>Default password for all accounts:</span>
                    <code>password</code>
                </div>

                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Role</th>
                            <th>Email</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($demo_users as [$name, $email, $role]): ?>
                        <tr>
                            <td>
                                <span class="role-badge <?= $role ?>"><?= ucfirst($role) ?></span>
                            </td>
                            <td><code style="color: var(--setup-primary);"><?= $email ?></code></td>
                            <td><i class="fas fa-check-circle" style="color: #10b981;"></i></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="warning-box">
                    <p>
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Security Notice:</strong> Please delete or rename setup.php immediately after use!
                    </p>
                </div>
            </div>

            <a href="login.php" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> Go to Login Page
            </a>

        <?php elseif (!empty($errors)): ?>
            <!-- Error State -->
            <div class="alert-modern error">
                <?php foreach ($errors as $e): ?>
                <div class="alert-message" style="color: #991b1b;">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= $e ?>
                </div>
                <?php endforeach; ?>
            </div>
            
            <button onclick="location.reload()" class="btn-setup">
                <i class="fas fa-redo-alt"></i> Try Again
            </button>

        <?php else: ?>
            <!-- Initial State -->
            <div class="warning-box">
                <p>
                    <i class="fas fa-info-circle"></i>
                    <strong>Before running:</strong> Make sure you have already imported <code>database.sql</code> into MySQL/phpMyAdmin.
                </p>
            </div>

            <div class="demo-list">
                <h4>
                    <i class="fas fa-users"></i>
                    Demo Accounts to be created:
                </h4>
                
                <?php foreach ($demo_users as [$name, $email, $role]): ?>
                <div class="demo-item">
                    <div class="demo-info">
                        <span class="demo-name"><?= $name ?></span>
                        <span class="demo-role"><?= ucfirst($role) ?></span>
                    </div>
                    <span class="demo-email"><?= $email ?></span>
                </div>
                <?php endforeach; ?>

                <div class="password-note">
                    <i class="fas fa-lock" style="color: var(--setup-primary);"></i>
                    <span>Default password for all accounts:</span>
                    <code>password</code>
                </div>
            </div>

            <form method="POST">
                <button type="submit" name="run_setup" value="1" class="btn-setup">
                    <i class="fas fa-cog"></i> Run Setup Wizard
                    <i class="fas fa-arrow-right"></i>
                </button>
            </form>

            <div class="security-note">
                <i class="fas fa-shield-alt"></i>
                <span>This file should be deleted after installation for security</span>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>