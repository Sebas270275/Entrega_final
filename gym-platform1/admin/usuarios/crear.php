<?php
require_once '../../includes/auth.php';
require_once '../../config/database.php';
requireRole('admin');

// Conexión a la base de datos
try {
    $database = new Database();
    $pdo = $database->getConnection();
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Obtener roles para el select
$roles = $pdo->query("SELECT id, nombre FROM roles")->fetchAll(PDO::FETCH_ASSOC);

$error = '';
$success = '';

// Procesar el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre']);
    $apellidos = trim($_POST['apellidos']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $rol_id = $_POST['rol_id'];
    $telefono = trim($_POST['telefono']);
    $fecha_nacimiento = $_POST['fecha_nacimiento'];
    $genero = $_POST['genero'];
    
    // Validaciones
    if (empty($nombre) || empty($apellidos) || empty($email) || empty($password) || empty($rol_id)) {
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
                
                // Insertar nuevo usuario
                $stmt = $pdo->prepare("
                    INSERT INTO usuarios 
                    (nombre, apellidos, email, password, telefono, fecha_nacimiento, genero, rol_id, estado, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'activo', NOW(), NOW())
                ");
                
                $stmt->execute([
                    $nombre, 
                    $apellidos, 
                    $email, 
                    $hashed_password,
                    $telefono,
                    $fecha_nacimiento,
                    $genero,
                    $rol_id
                ]);
                
                // Registrar en logs
                $user_id = $pdo->lastInsertId();
                $stmt = $pdo->prepare("INSERT INTO logs (usuario_id, accion, detalles, created_at) VALUES (?, 'creacion', 'Nuevo usuario creado por administrador', NOW())");
                $stmt->execute([$_SESSION['user_id']]);
                
                $success = 'Usuario creado exitosamente.';
                $_POST = []; // Limpiar el formulario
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
    <title>Crear Usuario - PowerGym</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #3a86ff;
            --primary-dark: #2667cc;
            --primary-light: rgba(58, 134, 255, 0.1);
            --secondary: #ff006e;
            --secondary-dark: #cc0058;
            --accent: #8338ec;
            --accent-dark: #6a2dbf;
            --dark: #1a1a2e;
            --darker: #0f0f1a;
            --light: #f8f9fa;
            --lighter: #ffffff;
            --gray: #6c757d;
            --light-gray: #e9ecef;
            --dark-gray: #495057;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --info: #17a2b8;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.08);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            --border-radius: 12px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background-color: #f8fafc;
            color: var(--dark);
            font-family: 'Poppins', sans-serif;
            line-height: 1.6;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar mejorado */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, var(--darker), var(--dark));
            color: white;
            position: fixed;
            height: 100vh;
            z-index: 1000;
            box-shadow: var(--shadow-lg);
            transition: var(--transition);
            overflow-y: auto;
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            background-color: rgba(0, 0, 0, 0.2);
        }

        .sidebar-header h3 {
            font-size: 1.3rem;
            font-weight: 600;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-content {
            padding: 15px;
            height: calc(100vh - 70px);
            display: flex;
            flex-direction: column;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 15px;
            border-radius: var(--border-radius);
            margin: 5px 0;
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            transition: var(--transition);
            font-weight: 500;
            font-size: 0.95rem;
            position: relative;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateX(5px);
        }

        .nav-link.active {
            background: linear-gradient(90deg, rgba(58, 134, 255, 0.2), transparent);
            color: white;
            font-weight: 600;
            border-left: 3px solid var(--primary);
        }

        .nav-link i {
            width: 20px;
            text-align: center;
            font-size: 1rem;
        }

        .sidebar-footer {
            margin-top: auto;
            padding: 15px;
        }

        .support-card {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            border-radius: var(--border-radius);
            padding: 15px;
            color: white;
        }

        .support-card h6 {
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .support-card p {
            font-size: 0.85rem;
            margin-bottom: 15px;
            opacity: 0.9;
        }

        .support-card .btn {
            background-color: white;
            color: var(--primary);
            font-weight: 500;
            width: 100%;
        }

        /* Contenido principal */
        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 30px;
            transition: var(--transition);
            min-height: 100vh;
            background-color: #f8fafc;
        }

        .main-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        .main-header h1 {
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .main-header h1 i {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .header-actions .btn {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Tarjetas */
        .card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-md);
            border: none;
            overflow: hidden;
            transition: var(--transition);
            margin-bottom: 30px;
        }

        .card:hover {
            box-shadow: var(--shadow-lg);
            transform: translateY(-3px);
        }

        .card-header {
            padding: 20px 25px;
            background-color: white;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        .card-header h2 {
            font-size: 1.4rem;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0;
        }

        .card-header h2 i {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .card-body {
            padding: 25px;
        }

        /* Formulario mejorado */
        .form-row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -10px;
        }

        .form-group {
            flex: 1;
            min-width: 250px;
            margin-bottom: 20px;
            padding: 0 10px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark-gray);
            position: relative;
        }

        .form-label.required:after {
            content: " *";
            color: var(--danger);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: var(--transition);
            background-color: white;
            font-family: 'Poppins', sans-serif;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-light);
            outline: none;
        }

        .form-text {
            display: block;
            margin-top: 6px;
            font-size: 0.85rem;
            color: var(--gray);
        }

        /* Botones mejorados */
        .btn {
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: var(--transition);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: none;
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            color: white;
            box-shadow: 0 4px 6px rgba(58, 134, 255, 0.2);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary-dark), var(--accent-dark));
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(58, 134, 255, 0.3);
        }

        .btn-outline {
            background-color: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
        }

        .btn-outline:hover {
            background-color: var(--primary-light);
            color: var(--primary-dark);
        }

        .button-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        /* Password toggle */
        .password-wrapper {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--gray);
            cursor: pointer;
            padding: 5px;
        }

        /* Alertas mejoradas */
        .alert {
            padding: 15px 20px;
            border-radius: var(--border-radius);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            box-shadow: var(--shadow-sm);
        }

        .alert i {
            font-size: 1.2rem;
        }

        .alert-error {
            background-color: rgba(220, 53, 69, 0.1);
            border-left: 4px solid var(--danger);
            color: var(--danger);
        }

        .alert-success {
            background-color: rgba(40, 167, 69, 0.1);
            border-left: 4px solid var(--success);
            color: var(--success);
        }

        /* Validación en tiempo real */
        .is-invalid {
            border-color: var(--danger) !important;
        }

        .invalid-feedback {
            color: var(--danger);
            font-size: 0.85rem;
            margin-top: 5px;
            display: none;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .main-content {
                padding: 20px;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
                z-index: 1050;
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                width: 100%;
            }

            .form-row {
                flex-direction: column;
                margin: 0;
            }

            .form-group {
                padding: 0;
                margin-right: 0 !important;
            }

            .button-group {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }

        /* Animaciones */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card {
            animation: fadeIn 0.4s ease-out forwards;
        }

        /* Mejoras para selects */
        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 16px;
            padding-right: 35px;
        }

        /* Mejoras para file input */
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
        }

        .file-input-wrapper input[type="file"] {
            position: absolute;
            font-size: 100px;
            opacity: 0;
            right: 0;
            top: 0;
            cursor: pointer;
        }

        .file-input-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 15px;
            border: 1px dashed #ddd;
            border-radius: 8px;
            background-color: #f9fafb;
            cursor: pointer;
            transition: var(--transition);
        }

        .file-input-label:hover {
            border-color: var(--primary);
            background-color: var(--primary-light);
        }

        .file-input-text {
            color: var(--gray);
            font-size: 0.95rem;
        }

        .file-input-button {
            background-color: var(--primary);
            color: white;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.85rem;
            transition: var(--transition);
        }

        .file-input-label:hover .file-input-button {
            background-color: var(--primary-dark);
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <nav id="sidebar" class="sidebar">
            <div class="sidebar-header">
                <h3>
                    <i class="fas fa-dumbbell"></i>
                    PowerGym
                </h3>
                <button id="sidebarCollapse" class="btn btn-sm btn-outline-light d-md-none">
                    <i class="fas fa-bars"></i>
                </button>
            </div>

            <div class="sidebar-content">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="../dashboard.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link active" href="../admin/usuarios/listar.php">
                            <i class="fas fa-users"></i>
                            <span>Usuarios</span>
                            <span class="badge bg-primary ms-auto">3</span>
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link" href="../entrenadores/listar.php">
                            <i class="fas fa-user-tie"></i>
                            <span>Entrenadores</span>
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link" href="../clases/listar.php">
                            <i class="fas fa-dumbbell"></i>
                            <span>Clases</span>
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link" href="../pagos/listar.php">
                            <i class="fas fa-money-bill-wave"></i>
                            <span>Pagos</span>
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link" href="../reportes/index.php">
                            <i class="fas fa-chart-bar"></i>
                            <span>Reportes</span>
                        </a>
                    </li>
                </ul>
                
            </div>
        </nav>
        
        <div class="main-content">
            <header class="main-header">
                <h1><i class="fas fa-user-plus"></i> Crear Nuevo Usuario</h1>
                <div class="header-actions">
                    <a href="listar.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </header>
            
            <div class="content">
                <!-- Alertas -->
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <span><?= htmlspecialchars($success) ?></span>
                    </div>
                <?php endif; ?>
                
                <!-- Formulario -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-user"></i> Información del Usuario</h2>
                    </div>
                    <div class="card-body">
                        <form id="userForm" method="POST" enctype="multipart/form-data">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="nombre" class="form-label required">Nombre</label>
                                    <input type="text" id="nombre" name="nombre" class="form-control" 
                                           value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" required>
                                    <div class="invalid-feedback">Por favor ingresa un nombre válido</div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="apellidos" class="form-label required">Apellidos</label>
                                    <input type="text" id="apellidos" name="apellidos" class="form-control" 
                                           value="<?= htmlspecialchars($_POST['apellidos'] ?? '') ?>" required>
                                    <div class="invalid-feedback">Por favor ingresa los apellidos</div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="email" class="form-label required">Email</label>
                                    <input type="email" id="email" name="email" class="form-control" 
                                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                                    <div class="invalid-feedback">Por favor ingresa un email válido</div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="rol_id" class="form-label required">Rol</label>
                                    <select id="rol_id" name="rol_id" class="form-control" required>
                                        <option value="">Seleccionar rol</option>
                                        <?php foreach ($roles as $rol): ?>
                                            <option value="<?= $rol['id'] ?>" <?= isset($_POST['rol_id']) && $_POST['rol_id'] == $rol['id'] ? 'selected' : '' ?>>
                                                <?= ucfirst(htmlspecialchars($rol['nombre'])) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">Por favor selecciona un rol</div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="password" class="form-label required">Contraseña</label>
                                    <div class="password-wrapper">
                                        <input type="password" id="password" name="password" class="form-control" required>
                                        <button type="button" id="togglePassword" class="toggle-password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <small class="form-text">Mínimo 8 caracteres</small>
                                    <div class="invalid-feedback">La contraseña debe tener al menos 8 caracteres</div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password" class="form-label required">Confirmar Contraseña</label>
                                    <div class="password-wrapper">
                                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                                        <button type="button" id="toggleConfirmPassword" class="toggle-password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="invalid-feedback">Las contraseñas no coinciden</div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="telefono" class="form-label">Teléfono</label>
                                    <input type="tel" id="telefono" name="telefono" class="form-control" 
                                           value="<?= htmlspecialchars($_POST['telefono'] ?? '') ?>">
                                    <div class="invalid-feedback">Por favor ingresa un teléfono válido</div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="fecha_nacimiento" class="form-label">Fecha de Nacimiento</label>
                                    <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" class="form-control" 
                                           value="<?= htmlspecialchars($_POST['fecha_nacimiento'] ?? '') ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="genero" class="form-label">Género</label>
                                <select id="genero" name="genero" class="form-control">
                                    <option value="">Seleccionar</option>
                                    <option value="masculino" <?= isset($_POST['genero']) && $_POST['genero'] == 'masculino' ? 'selected' : '' ?>>Masculino</option>
                                    <option value="femenino" <?= isset($_POST['genero']) && $_POST['genero'] == 'femenino' ? 'selected' : '' ?>>Femenino</option>
                                    <option value="otro" <?= isset($_POST['genero']) && $_POST['genero'] == 'otro' ? 'selected' : '' ?>>Otro</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="foto_perfil" class="form-label">Foto de Perfil</label>
                                <div class="file-input-wrapper">
                                    <label class="file-input-label">
                                        <span class="file-input-text" id="fileLabel">
                                            <?= empty($_FILES['foto_perfil']['name']) ? 'Seleccionar archivo...' : htmlspecialchars($_FILES['foto_perfil']['name']) ?>
                                        </span>
                                        <span class="file-input-button">
                                            <i class="fas fa-upload"></i> Subir
                                        </span>
                                    </label>
                                    <input type="file" id="foto_perfil" name="foto_perfil" class="form-control" accept="image/jpeg,image/png">
                                </div>
                                <small class="form-text">Formatos aceptados: JPG, PNG. Máx. 2MB</small>
                            </div>
                            
                            <div class="button-group">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Guardar Usuario
                                </button>
                                <button type="reset" class="btn btn-outline">
                                    <i class="fas fa-undo"></i> Limpiar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script>
    // Toggle para mostrar/ocultar contraseñas
    document.getElementById('togglePassword').addEventListener('click', function() {
        const passwordInput = document.getElementById('password');
        const icon = this.querySelector('i');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    });
    
    document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
        const passwordInput = document.getElementById('confirm_password');
        const icon = this.querySelector('i');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    });

    // Validación en tiempo real
    document.getElementById('userForm').addEventListener('input', function(e) {
        const target = e.target;
        
        if (target.id === 'password') {
            validatePassword();
        } else if (target.id === 'confirm_password') {
            validatePasswordMatch();
        } else if (target.hasAttribute('required')) {
            validateRequiredField(target);
        }
    });

    function validateRequiredField(field) {
        const feedback = field.nextElementSibling;
        
        if (field.value.trim() === '') {
            field.classList.add('is-invalid');
            feedback.style.display = 'block';
            return false;
        } else {
            field.classList.remove('is-invalid');
            feedback.style.display = 'none';
            return true;
        }
    }

    function validatePassword() {
        const password = document.getElementById('password');
        const feedback = password.parentElement.nextElementSibling.nextElementSibling;
        
        if (password.value.length > 0 && password.value.length < 8) {
            password.classList.add('is-invalid');
            feedback.style.display = 'block';
            return false;
        } else {
            password.classList.remove('is-invalid');
            feedback.style.display = 'none';
            return true;
        }
    }

    function validatePasswordMatch() {
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirm_password');
        const feedback = confirmPassword.parentElement.nextElementSibling;
        
        if (confirmPassword.value !== password.value) {
            confirmPassword.classList.add('is-invalid');
            feedback.style.display = 'block';
            return false;
        } else {
            confirmPassword.classList.remove('is-invalid');
            feedback.style.display = 'none';
            return true;
        }
    }

    // Validación al enviar el formulario
    document.getElementById('userForm').addEventListener('submit', function(e) {
        let isValid = true;
        
        // Validar campos requeridos
        const requiredFields = this.querySelectorAll('[required]');
        requiredFields.forEach(field => {
            if (!validateRequiredField(field)) {
                isValid = false;
            }
        });
        
        // Validar contraseña
        if (!validatePassword()) {
            isValid = false;
        }
        
        // Validar coincidencia de contraseñas
        if (!validatePasswordMatch()) {
            isValid = false;
        }
        
        if (!isValid) {
            e.preventDefault();
            // Desplazarse al primer error
            const firstError = this.querySelector('.is-invalid');
            if (firstError) {
                firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    });

    // Resetear formulario
    document.getElementById('userForm').addEventListener('reset', function() {
        const invalidFields = this.querySelectorAll('.is-invalid');
        invalidFields.forEach(field => {
            field.classList.remove('is-invalid');
            const feedback = field.nextElementSibling;
            if (feedback && feedback.classList.contains('invalid-feedback')) {
                feedback.style.display = 'none';
            }
        });
        
        // Resetear file input label
        document.getElementById('fileLabel').textContent = 'Seleccionar archivo...';
    });

    // Mostrar nombre de archivo seleccionado
    document.getElementById('foto_perfil').addEventListener('change', function(e) {
        const fileName = e.target.files[0] ? e.target.files[0].name : 'Seleccionar archivo...';
        document.getElementById('fileLabel').textContent = fileName;
    });

    // Toggle sidebar en móviles
    document.getElementById('sidebarCollapse').addEventListener('click', function() {
        document.getElementById('sidebar').classList.toggle('active');
    });
    
    // Cerrar sidebar al hacer clic en un enlace (en móviles)
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth < 768) {
                document.getElementById('sidebar').classList.remove('active');
            }
        });
    });
    </script>
</body>
</html>