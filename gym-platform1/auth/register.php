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

// Si ya está logueado, redirigir
if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

// Procesar el formulario de registro
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre']);
    $apellidos = trim($_POST['apellidos']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $telefono = trim($_POST['telefono']);
    $fecha_nacimiento = $_POST['fecha_nacimiento'];
    $genero = $_POST['genero'];
    
    // Validaciones
    if (empty($nombre) || empty($apellidos) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Por favor, completa todos los campos obligatorios.';
    } elseif ($password !== $confirm_password) {
        $error = 'Las contraseñas no coinciden.';
    } elseif (strlen($password) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';
    } else {
        try {
            // Verificar si el email ya existe
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() > 0) {
                $error = 'Este correo electrónico ya está registrado.';
            } else {
                // Hash de la contraseña
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insertar nuevo usuario (rol_id 3 = usuario)
                $stmt = $pdo->prepare("
                    INSERT INTO usuarios 
                    (nombre, apellidos, email, password, telefono, fecha_nacimiento, genero, rol_id, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 3, NOW(), NOW())
                ");
                
                $stmt->execute([
                    $nombre, 
                    $apellidos, 
                    $email, 
                    $hashed_password,
                    $telefono,
                    $fecha_nacimiento,
                    $genero
                ]);
                
                // Obtener ID del nuevo usuario
                $user_id = $pdo->lastInsertId();
                
                // Registrar en logs
                try {
                    $stmt = $pdo->prepare("INSERT INTO logs (usuario_id, accion, detalles, created_at) VALUES (?, 'registro', 'Nuevo usuario registrado', NOW())");
                    $stmt->execute([$user_id]);
                } catch (PDOException $e) {
                    // Si la tabla logs no existe, continuar sin error
                }
                
                // Redirigir a login con mensaje de éxito
                header('Location: login.php?registered=1');
                exit();
            }
        } catch (PDOException $e) {
            $error = 'Error en el sistema. Por favor, intenta nuevamente.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - PowerGym</title>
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
        
        .register-container {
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
        
        .register-image {
            flex: 1;
            background: url('../assets/img/login-side.jpg') center/cover no-repeat;
            display: none;
            position: relative;
            z-index: 1;
            order: 2; /* Mover la imagen al lado derecho */
        }
        
        @media (min-width: 992px) {
            .register-image {
                display: block;
            }
        }
        
        .register-form {
            flex: 1;
            padding: 60px 40px;
            background: var(--glass-bg);
            position: relative;
            z-index: 1;
            order: 1; /* Mover el formulario al lado izquierdo */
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
        
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 25px;
            position: relative;
            flex: 1;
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
        
        /* Estilos específicos para el select de género */
        select.form-control {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 16px;
            padding-right: 45px;
            cursor: pointer;
        }
        
        select.form-control option {
            background-color: var(--primary-dark);
            color: white;
            padding: 10px;
        }
        
        /* Para navegadores que no soportan estilización de opciones */
        select.form-control:focus option:checked {
            background: var(--primary-red) linear-gradient(0deg, var(--primary-red) 0%, var(--primary-red) 100%);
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
        
        .password-toggle {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.5);
            cursor: pointer;
            transition: color 0.3s;
            background: none;
            border: none;
        }
        
        .password-toggle:hover {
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
        
        .login-link {
            text-align: center;
            margin-top: 30px;
            color: var(--light-blue);
            font-size: 0.95rem;
        }
        
        .login-link a {
            color: white;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .login-link a:hover {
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
        
        .register-form {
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
            .register-form {
                padding: 40px 25px;
            }
            
            .form-row {
                flex-direction: column;
                gap: 0;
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
    <div class="register-container">
        <div class="register-form">
            <div class="wave"></div>
            
            <!-- Partículas decorativas -->
            <div class="particles" id="particles"></div>
            
            <div class="logo">
                <img src="../assets/img/logo.png" alt="PowerGym Logo">
                <h1>CREAR CUENTA</h1>
                <p>Regístrate para comenzar tu transformación</p>
            </div>

            <!-- Alertas -->
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Formulario de registro -->
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nombre" class="form-label">Nombre *</label>
                        <input type="text" id="nombre" name="nombre" class="form-control" 
                               placeholder="Tu nombre" required 
                               value="<?php echo isset($_POST['nombre']) ? htmlspecialchars($_POST['nombre']) : ''; ?>">
                        <i class="fas fa-user input-icon"></i>
                    </div>
                    
                    <div class="form-group">
                        <label for="apellidos" class="form-label">Apellidos *</label>
                        <input type="text" id="apellidos" name="apellidos" class="form-control" 
                               placeholder="Tus apellidos" required 
                               value="<?php echo isset($_POST['apellidos']) ? htmlspecialchars($_POST['apellidos']) : ''; ?>">
                        <i class="fas fa-user input-icon"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Correo Electrónico *</label>
                    <input type="email" id="email" name="email" class="form-control" 
                           placeholder="tu@email.com" required 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    <i class="fas fa-envelope input-icon"></i>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="password" class="form-label">Contraseña *</label>
                        <input type="password" id="password" name="password" class="form-control" 
                               placeholder="Mínimo 8 caracteres" required>
                        <button type="button" class="password-toggle" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password" class="form-label">Confirmar Contraseña *</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                               placeholder="Confirma tu contraseña" required>
                        <button type="button" class="password-toggle" id="toggleConfirmPassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="telefono" class="form-label">Teléfono</label>
                    <input type="tel" id="telefono" name="telefono" class="form-control" 
                           placeholder="Tu número de teléfono" 
                           value="<?php echo isset($_POST['telefono']) ? htmlspecialchars($_POST['telefono']) : ''; ?>">
                    <i class="fas fa-phone input-icon"></i>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="fecha_nacimiento" class="form-label">Fecha de Nacimiento</label>
                        <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" class="form-control" 
                               value="<?php echo isset($_POST['fecha_nacimiento']) ? htmlspecialchars($_POST['fecha_nacimiento']) : ''; ?>">
                        <i class="fas fa-birthday-cake input-icon"></i>
                    </div>
                    
                    <div class="form-group">
                        <label for="genero" class="form-label">Género</label>
                        <select id="genero" name="genero" class="form-control">
                            <option value="">Seleccionar</option>
                            <option value="masculino" <?php echo (isset($_POST['genero']) && $_POST['genero'] === 'masculino') ? 'selected' : ''; ?>>Masculino</option>
                            <option value="femenino" <?php echo (isset($_POST['genero']) && $_POST['genero'] === 'femenino') ? 'selected' : ''; ?>>Femenino</option>
                            <option value="otro" <?php echo (isset($_POST['genero']) && $_POST['genero'] === 'otro') ? 'selected' : ''; ?>>Otro</option>
                        </select>
                        <i class="fas fa-venus-mars input-icon"></i>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> REGISTRARSE
                </button>

                <div class="login-link">
                    ¿Ya tienes una cuenta? <a href="login.php">Inicia sesión</a>
                </div>

                <div class="back-home">
                    <a href="../index.php">
                        <i class="fas fa-arrow-left"></i> Volver al inicio
                    </a>
                </div>
            </form>
        </div>
        
        <div class="register-image"></div>
    </div>

    <script>
    // Toggle para mostrar/ocultar contraseñas
    function setupPasswordToggle(inputId, buttonId) {
        const passwordInput = document.getElementById(inputId);
        const toggleButton = document.getElementById(buttonId);
        
        if (passwordInput && toggleButton) {
            toggleButton.addEventListener('click', function() {
                const icon = this.querySelector('i');
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    passwordInput.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            });
        }
    }

    setupPasswordToggle('password', 'togglePassword');
    setupPasswordToggle('confirm_password', 'toggleConfirmPassword');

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

    // Efectos de foco en los inputs
    document.querySelectorAll('.form-control').forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.style.transform = 'scale(1.02)';
            this.parentElement.style.transition = 'transform 0.2s ease';
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.style.transform = 'scale(1)';
        });
    });
    </script>
</body>
</html>