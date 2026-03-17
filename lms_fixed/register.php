<?php
$base_path = '';
require_once 'includes/db.php';
require_once 'includes/auth.php';

if (isLoggedIn()) { header('Location: dashboard.php'); exit; }

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = sanitize($_POST['name'] ?? '');
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $role     = in_array($_POST['role'] ?? '', ['student','instructor']) ? $_POST['role'] : 'student';

    if (!$name || !$email || !$password) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Check duplicate email
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'An account with this email already exists.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $hashed, $role);
            if ($stmt->execute()) {
                $success = 'Account created successfully! <a href="login.php" style="color:var(--success);font-weight:700">Sign in now</a>';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join LearnHub — Create Your Account</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Syne:wght@400;500;600;700;800&family=Space+Grotesk:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root {
            --register-primary: #4f46e5;
            --register-primary-dark: #4338ca;
            --register-primary-light: #818cf8;
            --register-secondary: #06b6d4;
            --register-accent: #8b5cf6;
            --register-success: #10b981;
            --register-warning: #f59e0b;
            --register-danger: #ef4444;
            --register-dark: #0f172a;
            --register-darker: #020617;
            --register-light: #f8fafc;
            --register-border: #e2e8f0;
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
            position: relative;
            overflow: hidden;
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
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: radial-gradient(circle, rgba(255,255,255,0.05) 0%, transparent 70%);
            animation: float 35s infinite;
        }

        .shape-4 {
            width: 200px;
            height: 200px;
            top: 20%;
            right: 15%;
            background: radial-gradient(circle, rgba(255,255,255,0.12) 0%, transparent 70%);
            animation: float 22s infinite;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            25% { transform: translate(50px, -50px) rotate(90deg); }
            50% { transform: translate(0, -100px) rotate(180deg); }
            75% { transform: translate(-50px, -50px) rotate(270deg); }
        }

        /* Main Container */
        .auth-container-modern {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 1300px;
            margin: 20px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 50px;
            overflow: hidden;
            box-shadow: 0 50px 100px rgba(0, 0, 0, 0.3);
        }

        /* Left Side - Brand Showcase */
        .brand-side-modern {
            background: linear-gradient(135deg, rgba(79, 70, 229, 0.95), rgba(139, 92, 246, 0.95));
            padding: 60px 40px;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
        }

        .brand-side-modern::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, transparent 60%);
            animation: rotate 40s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .brand-content-modern {
            position: relative;
            z-index: 2;
            color: white;
        }

        .logo-modern {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 50px;
        }

        .logo-icon-modern {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .logo-text-modern {
            font-family: 'Syne', sans-serif;
            font-size: 1.5rem;
            font-weight: 800;
            color: white;
        }

        .welcome-text-modern {
            margin-bottom: 40px;
        }

        .welcome-text-modern h2 {
            font-family: 'Syne', sans-serif;
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 15px;
            line-height: 1.2;
        }

        .welcome-text-modern p {
            font-size: 1.1rem;
            opacity: 0.9;
            max-width: 400px;
        }

        /* Feature List */
        .feature-list-modern {
            display: flex;
            flex-direction: column;
            gap: 20px;
            margin-bottom: 50px;
        }

        .feature-item-modern {
            display: flex;
            align-items: center;
            gap: 15px;
            animation: slideIn 0.5s ease forwards;
            opacity: 0;
            transform: translateX(-20px);
        }

        .feature-item-modern:nth-child(1) { animation-delay: 0.1s; }
        .feature-item-modern:nth-child(2) { animation-delay: 0.2s; }
        .feature-item-modern:nth-child(3) { animation-delay: 0.3s; }
        .feature-item-modern:nth-child(4) { animation-delay: 0.4s; }

        @keyframes slideIn {
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .feature-icon-modern {
            width: 48px;
            height: 48px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(5px);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .feature-text-modern h4 {
            font-weight: 700;
            font-size: 1.1rem;
            margin-bottom: 4px;
            color: white;
        }

        .feature-text-modern p {
            font-size: 0.85rem;
            opacity: 0.8;
            color: white;
        }

        /* Stats */
        .stats-modern {
            display: flex;
            gap: 30px;
            margin-top: auto;
        }

        .stat-item-modern {
            text-align: center;
        }

        .stat-number-modern {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 2rem;
            font-weight: 800;
            color: white;
            line-height: 1;
            margin-bottom: 5px;
        }

        .stat-label-modern {
            font-size: 0.8rem;
            opacity: 0.8;
            color: white;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Right Side - Form */
        .form-side-modern {
            background: white;
            padding: 60px 50px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .form-container-modern {
            width: 100%;
            max-width: 450px;
        }

        .back-link-modern {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #6b7280;
            text-decoration: none;
            font-size: 0.9rem;
            margin-bottom: 30px;
            transition: all 0.3s ease;
            padding: 8px 16px;
            border-radius: 50px;
            background: #f3f4f6;
        }

        .back-link-modern:hover {
            background: #e5e7eb;
            transform: translateX(-5px);
            color: var(--register-primary);
        }

        .form-header-modern {
            margin-bottom: 35px;
        }

        .form-header-modern h2 {
            font-family: 'Syne', sans-serif;
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--register-dark);
            margin-bottom: 10px;
        }

        .form-header-modern p {
            color: #6b7280;
            font-size: 0.95rem;
        }

        .form-header-modern a {
            color: var(--register-primary);
            font-weight: 700;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .form-header-modern a:hover {
            color: var(--register-primary-dark);
            text-decoration: underline;
        }

        /* Alert Messages */
        .alert-modern {
            padding: 16px 24px;
            border-radius: 20px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideInAlert 0.3s ease;
        }

        @keyframes slideInAlert {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-modern.error {
            background: #fef2f2;
            border: 1px solid #fee2e2;
            color: #991b1b;
        }

        .alert-modern.success {
            background: #d1fae5;
            border: 1px solid #a7f3d0;
            color: #065f46;
        }

        .alert-modern i {
            font-size: 1.2rem;
        }

        /* Form Groups */
        .form-group-modern {
            margin-bottom: 25px;
        }

        .form-label-modern {
            display: block;
            font-size: 0.85rem;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--register-dark);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .input-wrapper-modern {
            position: relative;
        }

        .input-icon-modern {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control-modern {
            width: 100%;
            padding: 16px 20px 16px 48px;
            border: 2px solid var(--register-border);
            border-radius: 16px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: #f9fafb;
        }

        .form-control-modern:focus {
            outline: none;
            border-color: var(--register-primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
        }

        .form-control-modern:hover {
            border-color: var(--register-primary-light);
        }

        /* Role Selection Cards */
        .role-grid-modern {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 10px;
        }

        .role-card-modern {
            position: relative;
            cursor: pointer;
        }

        .role-card-modern input[type="radio"] {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }

        .role-content-modern {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px 20px;
            border: 2px solid var(--register-border);
            border-radius: 20px;
            transition: all 0.3s ease;
            background: #f9fafb;
        }

        .role-card-modern input[type="radio"]:checked + .role-content-modern {
            border-color: var(--register-primary);
            background: rgba(79, 70, 229, 0.05);
            box-shadow: 0 10px 20px rgba(79, 70, 229, 0.1);
        }

        .role-icon-modern {
            width: 40px;
            height: 40px;
            background: rgba(79, 70, 229, 0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--register-primary);
            font-size: 1.2rem;
        }

        .role-text-modern h4 {
            font-size: 1rem;
            font-weight: 700;
            color: var(--register-dark);
            margin-bottom: 4px;
        }

        .role-text-modern p {
            font-size: 0.75rem;
            color: #6b7280;
        }

        /* Password Strength Indicator */
        .password-strength-modern {
            margin-top: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .strength-bar-modern {
            flex: 1;
            height: 4px;
            background: #e5e7eb;
            border-radius: 50px;
            overflow: hidden;
        }

        .strength-fill-modern {
            height: 100%;
            width: 0;
            transition: all 0.3s ease;
        }

        .strength-text-modern {
            font-size: 0.75rem;
            color: #6b7280;
            min-width: 80px;
        }

        /* Submit Button */
        .btn-register-modern {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--register-primary), var(--register-accent));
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

        .btn-register-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s ease;
        }

        .btn-register-modern:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 40px rgba(79, 70, 229, 0.3);
        }

        .btn-register-modern:hover::before {
            left: 100%;
        }

        .btn-register-modern i {
            transition: transform 0.3s ease;
        }

        .btn-register-modern:hover i {
            transform: translateX(5px);
        }

        /* Terms Text */
        .terms-text-modern {
            font-size: 0.8rem;
            color: #6b7280;
            text-align: center;
            margin-top: 20px;
        }

        .terms-text-modern a {
            color: var(--register-primary);
            text-decoration: none;
            font-weight: 600;
        }

        .terms-text-modern a:hover {
            text-decoration: underline;
        }

        /* Responsive */
        @media (max-width: 968px) {
            .auth-container-modern {
                grid-template-columns: 1fr;
                max-width: 550px;
            }
            
            .brand-side-modern {
                display: none;
            }
            
            .form-side-modern {
                padding: 40px 30px;
            }
        }

        @media (max-width: 480px) {
            .form-side-modern {
                padding: 30px 20px;
            }
            
            .form-header-modern h2 {
                font-size: 1.8rem;
            }
            
            .role-grid-modern {
                grid-template-columns: 1fr;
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
        <div class="floating-shape shape-4"></div>
    </div>

    <!-- Main Container -->
    <div class="auth-container-modern">
        <!-- Left Side - Brand Showcase -->
        <div class="brand-side-modern">
            <div class="brand-content-modern">
                <div class="logo-modern">
                    <div class="logo-icon-modern">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <span class="logo-text-modern">LearnHub</span>
                </div>
                
                <div class="welcome-text-modern">
                    <h2>Start Your Journey</h2>
                    <p>Join our community of learners and take the next step in your career.</p>
                </div>

                <div class="feature-list-modern">
                    <div class="feature-item-modern">
                        <div class="feature-icon-modern">
                            <i class="fas fa-video"></i>
                        </div>
                        <div class="feature-text-modern">
                            <h4>10,000+ Video Courses</h4>
                            <p>Expert-led content across all topics</p>
                        </div>
                    </div>
                    <div class="feature-item-modern">
                        <div class="feature-icon-modern">
                            <i class="fas fa-rocket"></i>
                        </div>
                        <div class="feature-text-modern">
                            <h4>Learn at Your Pace</h4>
                            <p>Self-paced learning with lifetime access</p>
                        </div>
                    </div>
                    <div class="feature-item-modern">
                        <div class="feature-icon-modern">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="feature-text-modern">
                            <h4>Community Support</h4>
                            <p>Connect with 50,000+ learners</p>
                        </div>
                    </div>
                    <div class="feature-item-modern">
                        <div class="feature-icon-modern">
                            <i class="fas fa-certificate"></i>
                        </div>
                        <div class="feature-text-modern">
                            <h4>Get Certified</h4>
                            <p>Earn recognized certificates</p>
                        </div>
                    </div>
                </div>

                <div class="stats-modern">
                    <div class="stat-item-modern">
                        <div class="stat-number-modern">50K+</div>
                        <div class="stat-label-modern">Students</div>
                    </div>
                    <div class="stat-item-modern">
                        <div class="stat-number-modern">500+</div>
                        <div class="stat-label-modern">Courses</div>
                    </div>
                    <div class="stat-item-modern">
                        <div class="stat-number-modern">95%</div>
                        <div class="stat-label-modern">Satisfaction</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side - Form -->
        <div class="form-side-modern">
            <div class="form-container-modern">
                <a href="index.php" class="back-link-modern">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>

                <div class="form-header-modern">
                    <h2>Create Account</h2>
                    <p>Already have one? <a href="login.php">Sign in</a></p>
                </div>

                <?php if ($error): ?>
                <div class="alert-modern error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= $error ?>
                </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                <div class="alert-modern success">
                    <i class="fas fa-check-circle"></i>
                    <?= $success ?>
                </div>
                <?php endif; ?>

                <form method="POST" id="register-form">
                    <div class="form-group-modern">
                        <label class="form-label-modern">Full Name</label>
                        <div class="input-wrapper-modern">
                            <i class="fas fa-user input-icon-modern"></i>
                            <input type="text" name="name" class="form-control-modern" placeholder="John Doe" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="form-group-modern">
                        <label class="form-label-modern">Email Address</label>
                        <div class="input-wrapper-modern">
                            <i class="fas fa-envelope input-icon-modern"></i>
                            <input type="email" name="email" class="form-control-modern" placeholder="you@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="form-group-modern">
                        <label class="form-label-modern">I want to join as</label>
                        <div class="role-grid-modern">
                            <label class="role-card-modern">
                                <input type="radio" name="role" value="student" <?= ($_POST['role'] ?? 'student') === 'student' ? 'checked' : '' ?>>
                                <div class="role-content-modern">
                                    <div class="role-icon-modern">
                                        <i class="fas fa-user-graduate"></i>
                                    </div>
                                    <div class="role-text-modern">
                                        <h4>Student</h4>
                                        <p>Take courses</p>
                                    </div>
                                </div>
                            </label>
                            <label class="role-card-modern">
                                <input type="radio" name="role" value="instructor" <?= ($_POST['role'] ?? '') === 'instructor' ? 'checked' : '' ?>>
                                <div class="role-content-modern">
                                    <div class="role-icon-modern">
                                        <i class="fas fa-chalkboard-teacher"></i>
                                    </div>
                                    <div class="role-text-modern">
                                        <h4>Instructor</h4>
                                        <p>Teach courses</p>
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="form-group-modern">
                        <label class="form-label-modern">Password</label>
                        <div class="input-wrapper-modern">
                            <i class="fas fa-lock input-icon-modern"></i>
                            <input type="password" name="password" id="password" class="form-control-modern" placeholder="Min. 6 characters" required>
                        </div>
                        <div class="password-strength-modern">
                            <div class="strength-bar-modern">
                                <div class="strength-fill-modern" id="strength-bar"></div>
                            </div>
                            <span class="strength-text-modern" id="strength-text">Enter password</span>
                        </div>
                    </div>

                    <div class="form-group-modern">
                        <label class="form-label-modern">Confirm Password</label>
                        <div class="input-wrapper-modern">
                            <i class="fas fa-lock input-icon-modern"></i>
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control-modern" placeholder="Repeat your password" required>
                        </div>
                        <div id="match-indicator" style="margin-top: 5px; font-size: 0.75rem;"></div>
                    </div>

                    <button type="submit" class="btn-register-modern">
                        <i class="fas fa-user-plus"></i> Create Account
                    </button>

                    <p class="terms-text-modern">
                        By registering you agree to our <a href="#">Terms</a> and <a href="#">Privacy Policy</a>
                    </p>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Password strength checker
        const password = document.getElementById('password');
        const confirm = document.getElementById('confirm_password');
        const strengthBar = document.getElementById('strength-bar');
        const strengthText = document.getElementById('strength-text');
        const matchIndicator = document.getElementById('match-indicator');

        password.addEventListener('input', checkStrength);
        confirm.addEventListener('input', checkMatch);

        function checkStrength() {
            const val = password.value;
            let strength = 0;
            
            if (val.length >= 6) strength += 25;
            if (val.match(/[a-z]+/)) strength += 25;
            if (val.match(/[A-Z]+/)) strength += 25;
            if (val.match(/[0-9]+/) || val.match(/[$@#&!]+/)) strength += 25;

            strengthBar.style.width = strength + '%';
            
            if (strength <= 25) {
                strengthBar.style.background = '#ef4444';
                strengthText.textContent = 'Weak';
            } else if (strength <= 50) {
                strengthBar.style.background = '#f59e0b';
                strengthText.textContent = 'Fair';
            } else if (strength <= 75) {
                strengthBar.style.background = '#3b82f6';
                strengthText.textContent = 'Good';
            } else {
                strengthBar.style.background = '#10b981';
                strengthText.textContent = 'Strong';
            }
        }

        function checkMatch() {
            if (confirm.value.length === 0) {
                matchIndicator.innerHTML = '';
                return;
            }
            
            if (password.value === confirm.value) {
                matchIndicator.innerHTML = '<i class="fas fa-check-circle" style="color: #10b981;"></i> <span style="color: #10b981;">Passwords match</span>';
            } else {
                matchIndicator.innerHTML = '<i class="fas fa-times-circle" style="color: #ef4444;"></i> <span style="color: #ef4444;">Passwords do not match</span>';
            }
        }

        // Animated form submission
        document.getElementById('register-form').addEventListener('submit', function(e) {
            const btn = this.querySelector('.btn-register-modern');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Account...';
            btn.style.opacity = '0.8';
        });

        // Role selection styling
        document.querySelectorAll('.role-card-modern input[type="radio"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.querySelectorAll('.role-card-modern').forEach(card => {
                    card.querySelector('.role-content-modern').style.borderColor = 'var(--register-border)';
                    card.querySelector('.role-content-modern').style.background = '#f9fafb';
                });
                
                if (this.checked) {
                    this.parentElement.querySelector('.role-content-modern').style.borderColor = 'var(--register-primary)';
                    this.parentElement.querySelector('.role-content-modern').style.background = 'rgba(79, 70, 229, 0.05)';
                }
            });
        });

        // Trigger initial state for role selection
        document.querySelectorAll('.role-card-modern input[type="radio"]:checked').forEach(radio => {
            radio.parentElement.querySelector('.role-content-modern').style.borderColor = 'var(--register-primary)';
            radio.parentElement.querySelector('.role-content-modern').style.background = 'rgba(79, 70, 229, 0.05)';
        });
    </script>
</body>
</html>