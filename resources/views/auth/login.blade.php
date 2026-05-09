<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sales & Collection</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body, html {
            height: 100%;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .main-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            position: relative;
        }
        
        .pln-logo {
            position: absolute;
            top: 30px;
            left: 30px;
            background: #ffeb3b;
            padding: 8px 15px;
            border-radius: 5px;
            font-weight: bold;
            color: #333;
            font-size: 16px;
            z-index: 10;
        }
        
        .login-container {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            padding: 40px;
            width: 90%;
            max-width: 450px;
        }
        
        .app-title {
            text-align: center;
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
            font-weight: 500;
        }
        
        .sign-in-title {
            text-align: center;
            font-size: 32px;
            font-weight: 700;
            color: #333;
            margin-bottom: 40px;
        }
        
        .form-label {
            color: #333;
            font-weight: 500;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .form-control {
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 15px 18px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #fafafa;
        }
        
        .form-control:focus {
            border-color: #00bcd4;
            box-shadow: 0 0 0 3px rgba(0, 188, 212, 0.1);
            background: white;
        }
        
        .input-group .form-control {
            border-right: none;
            border-radius: 12px 0 0 12px;
        }
        
        .input-group .btn {
            border: 2px solid #e0e0e0;
            border-left: none;
            border-radius: 0 12px 12px 0;
            background: #fafafa;
            padding: 15px 18px;
        }
        
        .input-group .btn:hover {
            background: #f0f0f0;
        }
        
        .toggle-icon {
            width: 20px;
            height: 20px;
            opacity: 0.6;
        }
        
        .forgot-password {
            text-align: right;
            margin-top: 10px;
        }
        
        .forgot-password a {
            color: #00bcd4;
            text-decoration: none;
            font-size: 14px;
        }
        
        .forgot-password a:hover {
            text-decoration: underline;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #00acc1 0%, #00838f 100%);
            border: none;
            border-radius: 12px;
            padding: 15px;
            font-size: 16px;
            font-weight: 600;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 172, 193, 0.3);
        }
        
        .divider {
            text-align: center;
            margin: 30px 0;
            color: #999;
            font-size: 14px;
            position: relative;
        }
        
        .divider::before,
        .divider::after {
            content: '';
            position: absolute;
            top: 50%;
            width: 40%;
            height: 1px;
            background: #e0e0e0;
        }
        
        .divider::before {
            left: 0;
        }
        
        .divider::after {
            right: 0;
        }
        
        .btn-google {
            background: #e3f2fd;
            border: 2px solid #e3f2fd;
            border-radius: 12px;
            padding: 15px;
            font-size: 16px;
            font-weight: 500;
            color: #333;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-google:hover {
            background: #bbdefb;
            border-color: #bbdefb;
            color: #333;
            transform: translateY(-1px);
        }
        
        .social-buttons {
            display: flex;
            gap: 15px;
            align-items: center;
            justify-content: center;
            margin-top: 20px;
        }
        
        .social-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .social-icon.facebook {
            background: #1877f2;
            color: white;
        }
        
        .social-icon.github {
            background: #333;
            color: white;
        }
        
        .social-icon:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        .signup-link {
            position: absolute;
            top: 30px;
            right: 30px;
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            font-size: 14px;
        }
        
        .signup-link:hover {
            color: white;
            text-decoration: underline;
        }
        
        @media (max-width: 768px) {
            .login-container {
                padding: 30px 25px;
                margin: 20px;
            }
            
            .pln-logo {
                top: 20px;
                left: 20px;
                font-size: 14px;
                padding: 6px 12px;
            }
            
            .signup-link {
                top: 20px;
                right: 20px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>

<div class="main-container">
    <div class="pln-logo">
        ⚡ PLN Icon Plus
    </div>
    
    <div class="signup-link">
        No Account ? <strong>Sign up</strong>
    </div>
    
    <div class="login-container">
        <div class="app-title">Sales & Collection</div>
        <h1 class="sign-in-title">Sign in</h1>
        
        <form action="{{ url('/login') }}" method="POST">
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label">Enter your username or email address</label>
                <input type="email" class="form-control" id="email" name="email" placeholder="Username or email address" required>
            </div>
            
            <div class="mb-3">
                <label for="password-input" class="form-label">Enter your Password</label>
                <div class="input-group">
                    <input type="password" class="form-control" id="password-input" name="password" placeholder="Password" required>
                  <button class="btn" type="button" id="togglePassword">
                        <img id="password-toggle-icon" src="{{ asset('images/eye.png') }}" alt="Show/Hide Password" class="toggle-icon">
                    </button>
                </div>
                <div class="forgot-password">
                    <a href="#forgot">Forgot Password</a>
                </div>
            </div>
            
            <div class="d-grid mb-3">
                <button type="submit" class="btn btn-primary">Sign in</button>
            </div>
        </form>
        
        <div class="divider">OR</div>
        
        <div class="d-grid">
            <a href="{{ url('google/redirect') }}" class="btn btn-google">
                <img src="{{ asset('images/google_icon.png') }}" alt="Google" style="width: 20px; height: 20px;">
                Sign in with Google
            </a>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const togglePasswordButton = document.querySelector('#togglePassword');
        const passwordInput = document.querySelector('#password-input');
        const passwordToggleIcon = document.querySelector('#password-toggle-icon');

        togglePasswordButton.addEventListener('click', function (e) {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            if (type === 'text') {
                passwordToggleIcon.src = "{{ asset('images/eye-slash.png') }}";
            } else {
                passwordToggleIcon.src = "{{ asset('images/eye.png') }}";
            }
        });
    });
</script>
</body>
</html>
