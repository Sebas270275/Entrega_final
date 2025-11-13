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
if ($_POST) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = 'Por favor, completa todos los campos.';
    } else {
        try {
            // Verificar si el entrenador está bloqueado temporalmente
            $stmt = $pdo->prepare("
                SELECT id, nombre, apellidos, email, password, estado,
                       intentos_fallidos, bloqueado_hasta 
                FROM entrenadores 
                WHERE email = ?
            ");
            $stmt->execute([$email]);
            $entrenador = $stmt->fetch();
            
            if ($entrenador) {
                // Verificar si el entrenador está bloqueado temporalmente
                if ($entrenador['bloqueado_hasta'] && strtotime($entrenador['bloqueado_hasta']) > time()) {
                    $tiempo_restante = strtotime($entrenador['bloqueado_hasta']) - time();
                    $minutos = ceil($tiempo_restante / 60);
                    $error = "Cuenta bloqueada temporalmente. Intenta nuevamente en $minutos minuto(s).";
                } 
                // Verificar si el entrenador está activo
                else if ($entrenador['estado'] == 'activo') {
                    // Si estaba bloqueado pero ya pasó el tiempo, resetear el bloqueo
                    if ($entrenador['bloqueado_hasta'] && strtotime($entrenador['bloqueado_hasta']) <= time()) {
                        $stmt = $pdo->prepare("UPDATE entrenadores SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?");
                        $stmt->execute([$entrenador['id']]);
                        $entrenador['intentos_fallidos'] = 0;
                    }
                    
                    // Verificar contraseña
                    if (password_verify($password, $entrenador['password'])) {
                        // Login exitoso - resetear intentos fallidos
                        $stmt = $pdo->prepare("UPDATE entrenadores SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?");
                        $stmt->execute([$entrenador['id']]);
                        
                        $_SESSION['user_id'] = $entrenador['id'];
                        $_SESSION['user_name'] = $entrenador['nombre'];
                        $_SESSION['user_lastname'] = $entrenador['apellidos'];
                        $_SESSION['user_email'] = $entrenador['email'];
                        $_SESSION['user_role'] = 'entrenador';
                        
                        // Registrar el login en logs
                        try {
                            $stmt = $pdo->prepare("INSERT INTO logs (usuario_id, accion, detalles, created_at) VALUES (?, 'login', 'Entrenador inició sesión', NOW())");
                            $stmt->execute([$entrenador['id']]);
                        } catch (PDOException $e) {
                            // Si la tabla logs no existe, continuar sin error
                        }
                        
                        // Actualizar último acceso
                        $stmt = $pdo->prepare("UPDATE entrenadores SET updated_at = NOW() WHERE id = ?");
                        $stmt->execute([$entrenador['id']]);
                        
                        header('Location: ../entrenador/dashboard.php');
                        exit();
                    } else {
                        // Contraseña incorrecta - incrementar intentos fallidos
                        $intentos_fallidos = $entrenador['intentos_fallidos'] + 1;
                        $max_intentos = 3;
                        
                        if ($intentos_fallidos >= $max_intentos) {
                            // Bloquear entrenador por 2 minutos
                            $bloqueado_hasta = date('Y-m-d H:i:s', time() + 120); // 2 minutos
                            $stmt = $pdo->prepare("UPDATE entrenadores SET intentos_fallidos = ?, bloqueado_hasta = ? WHERE id = ?");
                            $stmt->execute([$intentos_fallidos, $bloqueado_hasta, $entrenador['id']]);
                            $error = 'Demasiados intentos fallidos. Tu cuenta ha sido bloqueada por 2 minutos.';
                        } else {
                            // Actualizar contador de intentos fallidos
                            $stmt = $pdo->prepare("UPDATE entrenadores SET intentos_fallidos = ? WHERE id = ?");
                            $stmt->execute([$intentos_fallidos, $entrenador['id']]);
                            
                            $intentos_restantes = $max_intentos - $intentos_fallidos;
                            $error = "Credenciales incorrectas. Te quedan $intentos_restantes intento(s).";
                        }
                    }
                } else {
                    $error = 'Tu cuenta está inactiva. Contacta al administrador.';
                }
            } else {
                $error = 'Credenciales incorrectas. Verifica tu email y contraseña.';
            }
        } catch (PDOException $e) {
            $error = 'Error en el sistema. Intenta nuevamente.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Entrenadores - PowerGym</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="../assets/img/favicon.ico">
    <style>
        /* Variables de color */
        :root {
            --primary-dark: #1a365d;
            --primary-blue: #2b6cb0;
            --accent-orange: #ed8936;
            --light-gray: #edf2f7;
            --dark-gray: #2d3748;
            --white: #ffffff;
            --black: #000000;
        }

        /* Estilos base */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), 
                        url('https://images.unsplash.com/photo-1571902943202-507ec2618e8f?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1075&q=80') no-repeat center center fixed;
            background-size: cover;
            color: var(--white);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            line-height: 1.6;
        }

        /* Contenedor principal */
        .auth-container {
            width: 100%;
            max-width: 450px;
            position: relative;
            overflow: hidden;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            animation: fadeInUp 0.6s ease-out forwards;
        }

        /* Tarjeta de autenticación */
        .auth-card {
            background: rgba(255, 255, 255, 0.97);
            backdrop-filter: blur(12px);
            padding: 2.5rem;
            border-radius: 16px;
            position: relative;
            z-index: 1;
        }

        /* Cabecera */
        .auth-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .auth-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary-blue), var(--primary-dark));
            border-radius: 50%;
            margin-bottom: 1.5rem;
            box-shadow: 0 8px 20px rgba(43, 108, 176, 0.3);
        }

        .auth-icon i {
            font-size: 2rem;
            color: var(--white);
        }

        .auth-title {
            color: var(--primary-dark);
            font-weight: 700;
            margin-bottom: 0.5rem;
            font-size: 1.8rem;
        }

        .auth-subtitle {
            color: var(--dark-gray);
            font-size: 0.95rem;
            opacity: 0.9;
        }

        /* Formulario */
        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--dark-gray);
            font-weight: 500;
            font-size: 0.9rem;
        }

        .form-control {
            width: 100%;
            padding: 0.85rem 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background-color: #f8fafc;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(43, 108, 176, 0.2);
            background-color: var(--white);
        }

        /* Botón de mostrar contraseña */
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--dark-gray);
            cursor: pointer;
            opacity: 0.7;
            transition: opacity 0.2s;
        }

        .password-toggle:hover {
            opacity: 1;
        }

        /* Botones */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.85rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue), var(--primary-dark));
            color: var(--white);
            width: 100%;
            box-shadow: 0 4px 15px rgba(43, 108, 176, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(43, 108, 176, 0.4);
            opacity: 0.95;
        }

        .btn-outline {
            background: transparent;
            border: 1px solid var(--primary-blue);
            color: var(--primary-blue);
            width: 100%;
        }

        .btn-outline:hover {
            background: rgba(43, 108, 176, 0.05);
        }

        /* Pie de página */
        .auth-footer {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e2e8f0;
        }

        /* Enlaces y opciones */
        .auth-links {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .remember-me {
            display: flex;
            align-items: center;
            font-size: 0.85rem;
            color: var(--dark-gray);
        }

        .remember-me input {
            margin-right: 0.5rem;
        }

        .forgot-password {
            color: var(--primary-blue);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            transition: color 0.2s;
        }

        .forgot-password:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            color: var(--dark-gray);
            text-decoration: none;
            font-size: 0.85rem;
            margin-top: 1rem;
            transition: color 0.2s;
        }

        .back-link:hover {
            color: var(--primary-blue);
        }

        .back-link i {
            margin-right: 0.5rem;
        }

        /* Elementos decorativos */
        .auth-decoration {
            position: absolute;
            border-radius: 50%;
            opacity: 0.1;
            z-index: 0;
        }

        .decoration-1 {
            width: 150px;
            height: 150px;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-orange));
            top: -50px;
            right: -50px;
        }

        .decoration-2 {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, var(--accent-orange), #f56565);
            bottom: -30px;
            left: -30px;
        }

        /* Alertas */
        .alert {
            padding: 0.85rem 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            font-size: 0.9rem;
        }

        .alert-error {
            background-color: #fff5f5;
            color: #c53030;
            border-left: 4px solid #c53030;
        }

        .alert-success {
            background-color: #f0fff4;
            color: #2f855a;
            border-left: 4px solid #2f855a;
        }

        .alert i {
            margin-right: 0.75rem;
            font-size: 1.1rem;
        }

        /* Animaciones */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Efectos de hover para iconos */
        .form-label i {
            transition: color 0.2s;
        }

        /* Responsividad */
        @media (max-width: 480px) {
            .auth-card {
                padding: 1.5rem;
            }
            
            .auth-icon {
                width: 70px;
                height: 70px;
                margin-bottom: 1rem;
            }
            
            .auth-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
<div class="auth-container">
    <div class="auth-decoration decoration-1"></div>
    <div class="auth-decoration decoration-2"></div>
    
    <div class="auth-card">
        <!-- Header del formulario -->
        <div class="auth-header">
            <div class="auth-icon">
                <i class="fas fa-dumbbell"></i>
            </div>
            <h1 class="auth-title">Acceso Entrenadores</h1>
            <p class="auth-subtitle">Inicia sesión para gestionar tus clientes y rutinas</p>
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
                <label for="email" class="form-label">
                    <i class="fas fa-envelope"></i>
                    Correo Electrónico
                </label>
                <input type="email" id="email" name="email" class="form-control" 
                       placeholder="tu@email.com" required 
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="password" class="form-label">
                    <i class="fas fa-lock"></i>
                    Contraseña
                </label>
                <div style="position: relative;">
                    <input type="password" id="password" name="password" class="form-control" 
                           placeholder="Tu contraseña" required>
                    <button type="button" id="togglePassword" class="password-toggle">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

           

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-sign-in-alt" style="margin-right: 8px;"></i>
                Iniciar Sesión
            </button>
        </form>
            
            <a href="../index.php" class="back-link">
                <i class="fas fa-arrow-left"></i>
                Volver al inicio
            </a>
        </div>
    </div>
</div>

<script>
// Toggle para mostrar/ocultar contraseña
document.getElementById('togglePassword').addEventListener('click', function() {
    const passwordInput = document.getElementById('password');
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

// Efecto de hover en los botones
document.querySelectorAll('.btn').forEach(btn => {
    btn.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-2px)';
    });
    
    btn.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(0)';
    });
});
</script>
</body>
</html>