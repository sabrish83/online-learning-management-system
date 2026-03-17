<?php
$base_path = '';
require_once 'includes/db.php';
require_once 'includes/auth.php';

if (isLoggedIn()) { header('Location: dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();

        if ($result && password_verify($password, $result['password'])) {
            $_SESSION['user_id'] = $result['id'];
            $_SESSION['name'] = $result['name'];
            $_SESSION['email'] = $result['email'];
            $_SESSION['role'] = $result['role'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — LearnHub LMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Syne:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root {
            --auth-primary: #4f46e5;
            --auth-primary-dark: #4338ca;
            --auth-primary-light: #818cf8;
            --auth-secondary: #06b6d4;
            --auth-accent: #8b5cf6;
            --auth-success: #10b981;
            --auth-warning: #f59e0b;
            --auth-danger: #ef4444;
            --auth-dark: #0f172a;
            --auth-darker: #020617;
            --auth-light: #f8fafc;
            --auth-border: #e2e8f0;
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
            background: linear-gradient(135deg, rgba(79, 70, 229, 0.9), rgba(139, 92, 246, 0.9));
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

        /* Feature Cards */
        .feature-grid-modern {
            display: grid;
            gap: 15px;
            margin-bottom: 40px;
        }

        .feature-card-modern {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 18px 22px;
            display: flex;
            align-items: center;
            gap: 15px;
            transition: all 0.3s ease;
            animation: slideIn 0.5s ease forwards;
            opacity: 0;
            transform: translateX(-20px);
        }

        .feature-card-modern:nth-child(1) { animation-delay: 0.1s; }
        .feature-card-modern:nth-child(2) { animation-delay: 0.2s; }
        .feature-card-modern:nth-child(3) { animation-delay: 0.3s; }
        .feature-card-modern:nth-child(4) { animation-delay: 0.4s; }

        @keyframes slideIn {
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .feature-card-modern:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateX(5px);
            border-color: rgba(255, 255, 255, 0.4);
        }

        .feature-icon-modern {
            width: 40px;
            height: 40px;
            background: rgba(16, 185, 129, 0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--auth-success);
            font-size: 1.2rem;
        }

        .feature-text-modern {
            flex: 1;
            font-size: 0.95rem;
            font-weight: 500;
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
            font-family: 'Syne', sans-serif;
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
            max-width: 400px;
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
            color: var(--auth-primary);
        }

        .form-header-modern {
            margin-bottom: 35px;
        }

        .form-header-modern h2 {
            font-family: 'Syne', sans-serif;
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--auth-dark);
            margin-bottom: 10px;
        }

        .form-header-modern p {
            color: #6b7280;
            font-size: 0.95rem;
        }

        .form-header-modern a {
            color: var(--auth-primary);
            font-weight: 700;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .form-header-modern a:hover {
            color: var(--auth-primary-dark);
            text-decoration: underline;
        }

        /* Alert */
        .alert-modern {
            background: #fef2f2;
            border: 1px solid #fee2e2;
            border-radius: 16px;
            padding: 16px 20px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #991b1b;
            font-size: 0.9rem;
            animation: shake 0.5s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
            20%, 40%, 60%, 80% { transform: translateX(5px); }
        }

        .alert-modern i {
            font-size: 1.2rem;
            color: var(--auth-danger);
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
            color: var(--auth-dark);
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
            border: 2px solid var(--auth-border);
            border-radius: 16px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: #f9fafb;
        }

        .form-control-modern:focus {
            outline: none;
            border-color: var(--auth-primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
        }

        .form-control-modern:hover {
            border-color: var(--auth-primary-light);
        }

        .password-toggle-modern {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #9ca3af;
            cursor: pointer;
            padding: 5px;
            transition: all 0.3s ease;
        }

        .password-toggle-modern:hover {
            color: var(--auth-primary);
        }

        .forgot-link-modern {
            display: inline-block;
            font-size: 0.85rem;
            color: var(--auth-primary);
            text-decoration: none;
            margin-top: 8px;
            transition: all 0.3s ease;
        }

        .forgot-link-modern:hover {
            color: var(--auth-primary-dark);
            text-decoration: underline;
        }

        /* Checkbox */
        .checkbox-wrapper-modern {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 25px;
            cursor: pointer;
        }

        .checkbox-wrapper-modern input {
            width: 20px;
            height: 20px;
            accent-color: var(--auth-primary);
            cursor: pointer;
        }

        .checkbox-wrapper-modern label {
            font-size: 0.9rem;
            color: #4b5563;
            cursor: pointer;
        }

        /* Submit Button */
        .btn-submit-modern {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--auth-primary), var(--auth-accent));
            color: white;
            border: none;
            border-radius: 60px;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-submit-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s ease;
        }

        .btn-submit-modern:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 40px rgba(79, 70, 229, 0.3);
        }

        .btn-submit-modern:hover::before {
            left: 100%;
        }

        .btn-submit-modern i {
            margin-right: 8px;
            transition: all 0.3s ease;
        }

        .btn-submit-modern:hover i {
            transform: translateX(5px);
        }

        /* Demo Accounts */
        .demo-box-modern {
            margin-top: 30px;
            padding: 20px;
            background: #f8fafc;
            border-radius: 20px;
            border: 1px solid var(--auth-border);
        }

        .demo-title-modern {
            font-weight: 700;
            color: var(--auth-dark);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .demo-title-modern i {
            color: var(--auth-warning);
        }

        .demo-accounts-modern {
            font-size: 0.85rem;
            color: #4b5563;
            line-height: 1.8;
        }

        .demo-accounts-modern strong {
            color: var(--auth-primary);
        }

        .demo-password-modern {
            display: inline-block;
            background: #e5e7eb;
            padding: 2px 8px;
            border-radius: 6px;
            font-family: monospace;
            font-size: 0.8rem;
            color: var(--auth-dark);
        }

        /* Responsive */
        @media (max-width: 968px) {
            .auth-container-modern {
                grid-template-columns: 1fr;
                max-width: 500px;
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
                    <h2>Welcome Back!</h2>
                    <p>Continue your learning journey and access all your courses</p>
                </div>

                <div class="feature-grid-modern">
                    <div class="feature-card-modern">
                        <div class="feature-icon-modern">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <span class="feature-text-modern">10,000+ courses available</span>
                    </div>
                    <div class="feature-card-modern">
                        <div class="feature-icon-modern">
                            <i class="fas fa-clock"></i>
                        </div>
                        <span class="feature-text-modern">Learn at your own pace</span>
                    </div>
                    <div class="feature-card-modern">
                        <div class="feature-icon-modern">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <span class="feature-text-modern">Expert instructors</span>
                    </div>
                    <div class="feature-card-modern">
                        <div class="feature-icon-modern">
                            <i class="fas fa-certificate"></i>
                        </div>
                        <span class="feature-text-modern">Certificates on completion</span>
                    </div>
                </div>

                <div class="stats-modern">
                    <div class="stat-item-modern">
                        <div class="stat-number-modern">50K+</div>
                        <div class="stat-label-modern">Active Students</div>
                    </div>
                    <div class="stat-item-modern">
                        <div class="stat-number-modern">500+</div>
                        <div class="stat-label-modern">Expert Teachers</div>
                    </div>
                    <div class="stat-item-modern">
                        <div class="stat-number-modern">95%</div>
                        <div class="stat-label-modern">Success Rate</div>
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
                    <h2>Sign In</h2>
                    <p>New here? <a href="register.php">Create an account</a></p>
                </div>

                <?php if ($error): ?>
                <div class="alert-modern">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>

                <form method="POST" id="login-form">
                    <div class="form-group-modern">
                        <label class="form-label-modern">Email Address</label>
                        <div class="input-wrapper-modern">
                            <i class="fas fa-envelope input-icon-modern"></i>
                            <input type="email" name="email" class="form-control-modern" placeholder="you@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="form-group-modern">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <label class="form-label-modern">Password</label>
                            <a href="#" class="forgot-link-modern">Forgot password?</a>
                        </div>
                        <div class="input-wrapper-modern">
                            <i class="fas fa-lock input-icon-modern"></i>
                            <input type="password" name="password" id="pwd-input" class="form-control-modern" placeholder="••••••••" required>
                            <button type="button" onclick="togglePassword()" class="password-toggle-modern">
                                <i class="fas fa-eye" id="eye-icon"></i>
                            </button>
                        </div>
                    </div>

                    <label class="checkbox-wrapper-modern">
                        <input type="checkbox" id="remember" name="remember">
                        <label for="remember">Remember me for 30 days</label>
                    </label>

                    <button type="submit" class="btn-submit-modern">
                        <i class="fas fa-arrow-right"></i> Sign In to Dashboard
                    </button>
                </form>

                <div class="demo-box-modern">
                    <div class="demo-title-modern">
                        <i class="fas fa-flask"></i> Demo Accounts
                    </div>
                    <div class="demo-accounts-modern">
                        <div><strong>Admin:</strong> admin@lms.com</div>
                        <div><strong>Instructor:</strong> instructor@lms.com</div>
                        <div><strong>Student:</strong> student@lms.com</div>
                        <div style="margin-top: 8px; padding-top: 8px; border-top: 1px dashed var(--auth-border);">
                            <span style="color: #6b7280;">Password for all: </span>
                            <span class="demo-password-modern">password</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('pwd-input');
            const icon = document.getElementById('eye-icon');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fas fa-eye-slash';
            } else {
                input.type = 'password';
                icon.className = 'fas fa-eye';
            }
        }

        // Add floating label animation
        document.querySelectorAll('.form-control-modern').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.querySelector('.input-icon-modern').style.color = 'var(--auth-primary)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.querySelector('.input-icon-modern').style.color = '#9ca3af';
            });
        });

        // Animated form submission
        document.getElementById('login-form').addEventListener('submit', function(e) {
            const btn = this.querySelector('.btn-submit-modern');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing In...';
            btn.style.opacity = '0.8';
        });
    </script>
</body>
</html>