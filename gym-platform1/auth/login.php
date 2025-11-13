<?php
session_start();
require_once '../config/database.php';

// Initialize database connection
try {
    $database = new Database();
    $pdo = $database->getConnection();
} catch (Exception $e) {
    die("Database connection error: " . $e->getMessage());
}

$error = '';
$success = '';

// Si ya está logueado, redirigir según el rol
if (isset($_SESSION['user_id'])) {
    switch($_SESSION['user_role']) {
        case 'admin':
            header('Location: ../admin/dashboard.php');
            break;
        case 'entrenador':
            header('Location: ../entrenador/dashboard.php');
            break;
        case 'usuario':
            header('Location: ../usuario/dashboard.php');
            break;
        case 'soporte':
            header('Location: ../soporte/tickets.php');
            break;
        default:
            header('Location: ../index.php');
    }
    exit();
}

// Procesar el formulario de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = 'Por favor, completa todos los campos.';
    } else {
        try {
            // Verificar si el usuario está bloqueado temporalmente
            $stmt = $pdo->prepare("
                SELECT u.id, u.nombre, u.apellidos, u.email, u.password, r.nombre as rol, u.estado,
                       u.intentos_fallidos, u.bloqueado_hasta
                FROM usuarios u 
                INNER JOIN roles r ON u.rol_id = r.id 
                WHERE u.email = ?
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Verificar si el usuario está bloqueado temporalmente
                if ($user['bloqueado_hasta'] && strtotime($user['bloqueado_hasta']) > time()) {
                    $tiempo_restante = strtotime($user['bloqueado_hasta']) - time();
                    $minutos = ceil($tiempo_restante / 60);
                    $error = "Cuenta bloqueada temporalmente. Intenta nuevamente en $minutos minuto(s).";
                } 
                // Verificar si el usuario está activo
                else if ($user['estado'] == 'activo') {
                    // Si estaba bloqueado pero ya pasó el tiempo, resetear el bloqueo
                    if ($user['bloqueado_hasta'] && strtotime($user['bloqueado_hasta']) <= time()) {
                        $stmt = $pdo->prepare("UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?");
                        $stmt->execute([$user['id']]);
                        $user['intentos_fallidos'] = 0;
                    }
                    
                    // Verificar contraseña
                    if (password_verify($password, $user['password'])) {
                        // Login exitoso - resetear intentos fallidos
                        $stmt = $pdo->prepare("UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?");
                        $stmt->execute([$user['id']]);
                        
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['nombre'];
                        $_SESSION['user_lastname'] = $user['apellidos'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_role'] = $user['rol'];
                        
                        // Registrar el login en logs
                        try {
                            $stmt = $pdo->prepare("INSERT INTO logs (usuario_id, accion, detalles, created_at) VALUES (?, 'login', 'Usuario inició sesión', NOW())");
                            $stmt->execute([$user['id']]);
                        } catch (PDOException $e) {
                            // Si la tabla logs no existe, continuar sin error
                        }
                        
                        // Actualizar último acceso
                        $stmt = $pdo->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?");
                        $stmt->execute([$user['id']]);
                        
                        // Redirigir según el rol
                        switch($user['rol']) {
                            case 'admin':
                                header('Location: ../admin/dashboard.php');
                                break;
                            case 'entrenador':
                                header('Location: ../entrenador/dashboard.php');
                                break;
                            case 'usuario':
                                header('Location: ../usuario/dashboard.php');
                                break;
                            case 'soporte':
                                header('Location: ../soporte/tickets.php');
                                break;
                            default:
                                header('Location: ../index.php');
                        }
                        exit();
                    } else {
                        // Contraseña incorrecta - incrementar intentos fallidos
                        $intentos_fallidos = $user['intentos_fallidos'] + 1;
                        $max_intentos = 3;
                        
                        if ($intentos_fallidos >= $max_intentos) {
                            // Bloquear usuario por 2 minutos
                            $bloqueado_hasta = date('Y-m-d H:i:s', time() + 120); // 2 minutos
                            $stmt = $pdo->prepare("UPDATE usuarios SET intentos_fallidos = ?, bloqueado_hasta = ? WHERE id = ?");
                            $stmt->execute([$intentos_fallidos, $bloqueado_hasta, $user['id']]);
                            $error = 'Demasiados intentos fallidos. Tu cuenta ha sido bloqueada por 2 minutos.';
                        } else {
                            // Actualizar contador de intentos fallidos
                            $stmt = $pdo->prepare("UPDATE usuarios SET intentos_fallidos = ? WHERE id = ?");
                            $stmt->execute([$intentos_fallidos, $user['id']]);
                            
                            $intentos_restantes = $max_intentos - $intentos_fallidos;
                            $error = "Credenciales incorrectas. Te quedan $intentos_restantes intento(s).";
                        }
                    }
                } else {
                    $error = 'Tu cuenta está inactiva o suspendida. Contacta al administrador.';
                }
            } else {
                $error = 'Credenciales incorrectas. Verifica tu email y contraseña.';
            }
        } catch (PDOException $e) {
            $error = 'Error en el sistema. Intenta nuevamente.';
        }
    }
}

// Verificar si viene de registro exitoso
if (isset($_GET['registered']) && $_GET['registered'] == '1') {
    $success = 'Registro exitoso. Ya puedes iniciar sesión.';
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - PowerGym</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="../assets/img/logo-favicon.png">
    <style>
        :root {
            --primary-red: #E63946;
            --primary-dark: #1D3557;
            --primary-blue: #457B9D;
            --light-blue: #A8DADC;
            --light-cream: #F1FAEE;
            --accent-orange: #F4A261;
            --dark-gray: #333;
            --medium-gray: #666;
            --light-gray: #eee;
            --glass-bg: rgba(29, 53, 87, 0.85);
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Poppins', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), url('../assets/img/login.jpg') no-repeat center center fixed;
            background-size: cover;
            color: #fff;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
            line-height: 1.6;
        }
        
        .login-container {
            display: flex;
            max-width: 1200px;
            width: 100%;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            position: relative;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .login-image {
            flex: 1;
            background: url('../assets/img/login-side.jpg') center/cover no-repeat;
            display: none;
            position: relative;
            z-index: 1;
        }
        
        @media (min-width: 992px) {
            .login-image {
                display: block;
            }
        }
        
        .login-form {
            flex: 1;
            padding: 60px 40px;
            background: var(--glass-bg);
            position: relative;
            z-index: 1;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .logo img {
            height: 80px;
            margin-bottom: 15px;
            filter: drop-shadow(0 2px 5px rgba(0, 0, 0, 0.3));
        }
        
        .logo h1 {
            font-size: 2.2rem;
            color: var(--light-cream);
            font-weight: 700;
            margin-bottom: 5px;
            letter-spacing: 1px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }
        
        .logo p {
            color: var(--light-blue);
            font-size: 1rem;
            opacity: 0.9;
        }
        
        .form-group {
            margin-bottom: 25px;
            position: relative;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            color: var(--light-cream);
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .form-control {
            width: 100%;
            padding: 15px 45px 15px 20px;
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.05);
            color: white;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }
        
        .form-control:focus {
            border-color: var(--primary-red);
            background: rgba(255, 255, 255, 0.1);
            outline: none;
            box-shadow: 0 0 0 3px rgba(230, 57, 70, 0.2);
        }
        
        .input-icon {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.5);
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .input-icon:hover {
            color: var(--light-cream);
        }
        
        .btn {
            display: inline-block;
            padding: 15px 30px;
            border-radius: 10px;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            font-size: 1rem;
            position: relative;
            overflow: hidden;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-red), #C53030);
            color: white;
            width: 100%;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #C53030, var(--primary-red));
            transform: translateY(-2px);
            box-shadow: 0 7px 14px rgba(230, 57, 70, 0.3);
        }
        
        .btn-primary:active {
            transform: translateY(0);
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid var(--light-blue);
            color: var(--light-blue);
            width: 100%;
            transition: all 0.3s;
        }
        
        .btn-outline:hover {
            background: rgba(168, 218, 220, 0.1);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(168, 218, 220, 0.2);
            border-color: var(--light-cream);
            color: var(--light-cream);
        }
        
        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .remember-me {
            display: flex;
            align-items: center;
        }
        
        .remember-me input {
            margin-right: 8px;
            accent-color: var(--primary-red);
            cursor: pointer;
        }
        
        .remember-me span {
            color: var(--light-cream);
            font-size: 0.9rem;
            cursor: pointer;
        }
        
        .forgot-password {
            color: var(--light-blue);
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.3s;
        }
        
        .forgot-password:hover {
            color: var(--light-cream);
            text-decoration: underline;
        }
        
        .divider {
            display: flex;
            align-items: center;
            margin: 25px 0;
            color: rgba(255, 255, 255, 0.3);
        }
        
        .divider::before, .divider::after {
            content: "";
            flex: 1;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .divider::before {
            margin-right: 15px;
        }
        
        .divider::after {
            margin-left: 15px;
        }
        
        .register-link {
            text-align: center;
            margin-top: 30px;
            color: var(--light-blue);
            font-size: 0.95rem;
        }
        
        .register-link a {
            color: white;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .register-link a:hover {
            color: var(--primary-red);
            text-decoration: underline;
        }
        
        .back-home {
            text-align: center;
            margin-top: 25px;
        }
        
        .back-home a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 30px;
            color: white;
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        .back-home a:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            font-size: 0.95rem;
            animation: fadeIn 0.5s ease-out;
        }
        
        .alert-error {
            background: rgba(230, 57, 70, 0.2);
            border-left: 4px solid var(--primary-red);
            color: #ffb8b8;
        }
        
        .alert-success {
            background: rgba(72, 199, 116, 0.2);
            border-left: 4px solid #48C774;
            color: #b8ffd1;
        }
        
        .alert i {
            margin-right: 10px;
            font-size: 1.2rem;
        }
        
        /* Animaciones */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }
        
        .login-form {
            animation: fadeIn 0.6s ease-out forwards;
        }
        
        .logo img {
            animation: float 3s ease-in-out infinite;
        }
        
        /* Efecto de onda decorativa */
        .wave {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 100px;
            background: url('data:image/svg+xml;utf8,<svg viewBox="0 0 1200 120" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none"><path d="M0,0V46.29c47.79,22.2,103.59,32.17,158,28,70.36-5.37,136.33-33.31,206.8-37.5C438.64,32.43,512.34,53.67,583,72.05c69.27,18,138.3,24.88,209.4,13.08,36.15-6,69.85-17.84,104.45-29.34C989.49,25,1113-14.29,1200,52.47V0Z" fill="%23e63946" opacity=".25"/><path d="M0,0V15.81C13,36.92,27.64,56.86,47.69,72.05,99.41,111.27,165,111,224.58,91.58c31.15-10.15,60.09-26.07,89.67-39.8,40.92-19,84.73-46,130.83-49.67,36.26-2.85,70.9,9.42,98.6,31.56,31.77,25.39,62.32,62,103.63,73,40.44,10.79,81.35-6.69,119.13-24.28s75.16-39,116.92-43.05c59.73-5.85,113.28,22.88,168.9,38.84,30.2,8.66,59,6.17,87.09-7.5,22.43-10.89,48-26.93,60.65-49.24V0Z" fill="%23e63946" opacity=".5"/><path d="M0,0V5.63C149.93,59,314.09,71.32,475.83,42.57c43-7.64,84.23-20.12,127.61-26.46,59-8.63,112.48,12.24,165.56,35.4C827.93,77.22,886,95.24,951.2,90c86.53-7,172.46-45.71,248.8-84.81V0Z" fill="%23e63946"/></svg>') repeat-x;
            background-size: 1200px 100px;
            opacity: 0.15;
            z-index: -1;
        }
        
        /* Efecto de partículas decorativas */
        .particles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: -1;
        }
        
        .particle {
            position: absolute;
            background: rgba(255, 255, 255, 0.5);
            border-radius: 50%;
            animation: floatParticle 15s infinite linear;
        }
        
        @keyframes floatParticle {
            0% {
                transform: translateY(0) translateX(0);
                opacity: 0;
            }
            10% {
                opacity: 1;
            }
            90% {
                opacity: 1;
            }
            100% {
                transform: translateY(-100vh) translateX(100px);
                opacity: 0;
            }
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .login-form {
                padding: 40px 25px;
            }
            
            .logo img {
                height: 70px;
            }
            
            .logo h1 {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-image"></div>
        
        <div class="login-form">
            <div class="wave"></div>
            
            <!-- Partículas decorativas -->
            <div class="particles" id="particles"></div>
            
            <div class="logo">
                <img src="../assets/img/logo.png" alt="PowerGym Logo">
                <h1>INICIAR SESIÓN</h1>
                <p>Accede a tu cuenta para comenzar tu entrenamiento</p>
            </div>

            <!-- Alertas -->
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <!-- Formulario de login -->
            <form method="POST" action="">
                <div class="form-group">
                    <label for="email" class="form-label">Correo Electrónico</label>
                    <input type="email" id="email" name="email" class="form-control" 
                           placeholder="tu@email.com" required 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    <i class="fas fa-envelope input-icon"></i>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Contraseña</label>
                    <input type="password" id="password" name="password" class="form-control" 
                           placeholder="Tu contraseña" required>
                    <i class="fas fa-lock input-icon" id="togglePassword"></i>
                </div>

                

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i> INICIAR SESIÓN
                </button>

                <div class="divider">O</div>

                <a href="login-entrenadores.php" class="btn btn-outline">
                    <i class="fas fa-user-shield"></i> ACCESO PARA ENTRENADORES
                </a>
            </form>

            <div class="register-link">
                ¿No tienes una cuenta? <a href="register.php">Regístrate ahora</a>
            </div>

            <div class="back-home">
                <a href="../index.php">
                    <i class="fas fa-arrow-left"></i> Volver al inicio
                </a>
            </div>
        </div>
    </div>

    <script>
    // Toggle para mostrar/ocultar contraseña
    document.getElementById('togglePassword').addEventListener('click', function() {
        const passwordInput = document.getElementById('password');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            this.classList.remove('fa-lock');
            this.classList.add('fa-unlock');
        } else {
            passwordInput.type = 'password';
            this.classList.remove('fa-unlock');
            this.classList.add('fa-lock');
        }
    });

    // Efecto de hover en los botones
    const buttons = document.querySelectorAll('.btn');
    buttons.forEach(button => {
        button.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
        });
        
        button.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });

    // Efecto de foco en los inputs
    document.querySelectorAll('.form-control').forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.style.transform = 'scale(1.02)';
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.style.transform = 'scale(1)';
        });
    });

    // Crear partículas decorativas
    function createParticles() {
        const particlesContainer = document.getElementById('particles');
        const particleCount = 15;
        
        for (let i = 0; i < particleCount; i++) {
            const particle = document.createElement('div');
            particle.classList.add('particle');
            
            // Tamaño aleatorio entre 2px y 5px
            const size = Math.random() * 3 + 2;
            particle.style.width = `${size}px`;
            particle.style.height = `${size}px`;
            
            // Posición aleatoria
            particle.style.left = `${Math.random() * 100}%`;
            particle.style.bottom = `-10px`;
            
            // Duración de animación aleatoria
            const duration = Math.random() * 10 + 10;
            particle.style.animationDuration = `${duration}s`;
            
            // Retraso aleatorio
            particle.style.animationDelay = `${Math.random() * 5}s`;
            
            particlesContainer.appendChild(particle);
        }
    }
    
    // Inicializar partículas cuando el DOM esté cargado
    document.addEventListener('DOMContentLoaded', createParticles);
    </script>
</body>
</html>