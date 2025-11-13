<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
requireRole('usuario');

// Conexión a la base de datos
try {
    $database = new Database();
    $pdo = $database->getConnection();
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Obtener datos del usuario actual
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$user_id]);
$usuario = $stmt->fetch();

// Obtener membresía actual
$stmt = $pdo->prepare("
    SELECT m.nombre, m.descripcion, um.fecha_inicio, um.fecha_fin 
    FROM usuario_membresias um
    JOIN membresias m ON um.membresia_id = m.id
    WHERE um.usuario_id = ? AND um.estado = 'activa'
    ORDER BY um.fecha_fin DESC
    LIMIT 1
");
$stmt->execute([$user_id]);
$membresia = $stmt->fetch();

// Obtener estadísticas de asistencia para el sidebar
$query = "SELECT 
            COUNT(*) as total_reservas,
            SUM(CASE WHEN asistencia = 1 THEN 1 ELSE 0 END) as asistidas
          FROM reservas 
          WHERE usuario_id = :user_id 
          AND fecha_reserva <= CURDATE()";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);

$total = $result['total_reservas'] ?? 1;
$asistidas = $result['asistidas'] ?? 0;
$attendance_rate = $total > 0 ? round(($asistidas / $total) * 100) : 0;

$error = '';
$success = '';

// Procesar actualización de perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_perfil'])) {
    $nombre = trim($_POST['nombre']);
    $apellidos = trim($_POST['apellidos']);
    $telefono = trim($_POST['telefono']);
    $fecha_nacimiento = $_POST['fecha_nacimiento'];
    $genero = $_POST['genero'];
    
    try {
        $stmt = $pdo->prepare("
            UPDATE usuarios 
            SET nombre = ?, apellidos = ?, telefono = ?, fecha_nacimiento = ?, genero = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$nombre, $apellidos, $telefono, $fecha_nacimiento, $genero, $user_id]);
        
        // Actualizar datos de sesión
        $_SESSION['user_name'] = $nombre;
        $_SESSION['user_lastname'] = $apellidos;
        
        $success = 'Perfil actualizado correctamente.';
    } catch (PDOException $e) {
        $error = 'Error al actualizar el perfil: ' . $e->getMessage();
    }
}

// Procesar cambio de contraseña
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cambiar_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (!password_verify($current_password, $usuario['password'])) {
        $error = 'La contraseña actual es incorrecta.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Las nuevas contraseñas no coinciden.';
    } elseif (strlen($new_password) < 8) {
        $error = 'La nueva contraseña debe tener al menos 8 caracteres.';
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        try {
            $stmt = $pdo->prepare("UPDATE usuarios SET password = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$hashed_password, $user_id]);
            
            $success = 'Contraseña cambiada correctamente.';
        } catch (PDOException $e) {
            $error = 'Error al cambiar la contraseña: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es" class="has-smooth-scroll">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Perfil de usuario de Quibdó Fitness - Gestiona tu información personal">
    <title>Mi Perfil - Quibdó Fitness</title>
    
    <!-- Preload recursos críticos -->
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" as="style">
    
    <!-- Estilos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="icon" type="image/x-icon" href="../assets/img/favicon.ico">
    
    <!-- Metas para redes sociales -->
    <meta property="og:title" content="Quibdó Fitness - Perfil de Usuario">
    <meta property="og:description" content="Gestiona tu información personal en Quibdó Fitness">
    <meta property="og:image" content="../assets/img/social-preview.jpg">
    <meta property="og:url" content="https://quibdofitness.com/perfil">
    <meta name="twitter:card" content="summary_large_image">
    
    <style>
    /* Variables CSS y estilos base del dashboard */
    :root {
        --primary: #4a6bff;
        --primary-dark: #3a56cc;
        --primary-light: #e6eaff;
        --secondary: #ff6b4a;
        --success: #28a745;
        --info: #17a2b8;
        --warning: #ffc107;
        --danger: #dc3545;
        --light: #f8f9fa;
        --dark: #343a40;
        --gray: #6c757d;
        --gray-light: #e9ecef;
        --white: #ffffff;
        --black: #212529;
        
        --shadow-sm: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
        --shadow-md: 0 4px 6px rgba(0,0,0,0.1), 0 1px 3px rgba(0,0,0,0.08);
        --shadow-lg: 0 10px 25px rgba(0,0,0,0.1), 0 5px 10px rgba(0,0,0,0.05);
        --shadow-inset: inset 0 2px 4px rgba(0,0,0,0.05);
        
        --radius-sm: 4px;
        --radius-md: 8px;
        --radius-lg: 12px;
        --radius-full: 9999px;
        
        --transition: all 0.2s ease-in-out;
    }
    
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    
    body {
        font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
        line-height: 1.6;
        color: var(--dark);
        background-color: #f5f7fa;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }
    
    a {
        color: var(--primary);
        text-decoration: none;
        transition: var(--transition);
    }
    
    a:hover {
        color: var(--primary-dark);
    }
    
    img {
        max-width: 100%;
        height: auto;
    }
    
    button, input, select, textarea {
        font-family: inherit;
        font-size: inherit;
    }
    
    /* Layout principal */
    .dashboard-container {
        display: grid;
        grid-template-columns: 280px 1fr;
        min-height: 100vh;
    }
    
    /* Sidebar mejorado - IDÉNTICO AL DASHBOARD */
    .sidebar {
        background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
        color: var(--white);
        padding: 1.5rem 0;
        position: relative;
        z-index: 10;
        box-shadow: var(--shadow-md);
    }
    
    .sidebar-header {
        padding: 0 1.5rem 1.5rem;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }
    
    .profile {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
    }
    
    .profile-img {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid rgba(255,255,255,0.2);
        margin-bottom: 1rem;
        box-shadow: var(--shadow-sm);
    }
    
    .profile-info {
        width: 100%;
    }
    
    .profile-name {
        font-size: 1.1rem;
        font-weight: 600;
        margin-bottom: 0.25rem;
        color: var(--white);
    }
    
    .profile-role {
        font-size: 0.8rem;
        color: rgba(255,255,255,0.7);
        margin-bottom: 1rem;
    }
    
    .profile-progress {
        background: rgba(255,255,255,0.1);
        border-radius: var(--radius-full);
        height: 8px;
        margin-bottom: 0.5rem;
        position: relative;
        overflow: hidden;
    }
    
    .progress-bar {
        position: absolute;
        top: 0;
        left: 0;
        height: 100%;
        background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
        border-radius: var(--radius-full);
    }
    
    .profile-progress span {
        font-size: 0.75rem;
        color: rgba(255,255,255,0.8);
    }
    
    .sidebar-nav {
        padding: 1.5rem 0;
    }
    
    .sidebar-nav ul {
        list-style: none;
    }
    
    .sidebar-nav li {
        margin-bottom: 0.25rem;
    }
    
    .sidebar-nav li a {
        display: flex;
        align-items: center;
        padding: 0.75rem 1.5rem;
        color: rgba(255,255,255,0.8);
        transition: var(--transition);
    }
    
    .sidebar-nav li a:hover {
        background: rgba(255,255,255,0.05);
        color: var(--white);
    }
    
    .sidebar-nav li a i {
        width: 24px;
        margin-right: 0.75rem;
        font-size: 1rem;
        text-align: center;
    }
    
    .sidebar-nav li.active a {
        background: rgba(255,255,255,0.1);
        color: var(--white);
        position: relative;
    }
    
    .sidebar-nav li.active a::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 4px;
        background: var(--primary);
        border-radius: 0 var(--radius-sm) var(--radius-sm) 0;
    }
    
    .sidebar-footer {
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid rgba(255,255,255,0.1);
    }
    
    .logout-btn {
        color: rgba(255,255,255,0.6);
    }
    
    .logout-btn:hover {
        color: var(--danger);
    }
    
    /* Contenido principal */
    .main-content {
        padding: 1.5rem;
        background-color: #f5f7fa;
        overflow-x: hidden;
    }
    
    .main-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        padding-bottom: 1.5rem;
        border-bottom: 1px solid var(--gray-light);
    }
    
    .header-title h1 {
        font-size: 1.75rem;
        font-weight: 700;
        color: var(--dark);
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .header-title h1 i {
        color: var(--primary);
    }
    
    .welcome-message {
        color: var(--gray);
        font-size: 0.9rem;
        margin-top: 0.25rem;
    }
    
    .header-actions {
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    
    .btn-notification {
        position: relative;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: var(--white);
        border: none;
        color: var(--gray);
        cursor: pointer;
        transition: var(--transition);
        box-shadow: var(--shadow-sm);
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .btn-notification:hover {
        background: var(--light);
        color: var(--dark);
    }
    
    .badge {
        position: absolute;
        top: -2px;
        right: -2px;
        background: var(--danger);
        color: var(--white);
        border-radius: var(--radius-full);
        width: 18px;
        height: 18px;
        font-size: 0.6rem;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
    }
    
    /* Botones */
    .btn-primary {
        background: var(--primary);
        color: var(--white);
        border: none;
        padding: 0.75rem 1.25rem;
        border-radius: var(--radius-md);
        font-weight: 500;
        cursor: pointer;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        box-shadow: var(--shadow-sm);
    }
    
    .btn-primary:hover {
        background: var(--primary-dark);
        transform: translateY(-1px);
        box-shadow: var(--shadow-md);
    }
    
    .btn-primary i {
        font-size: 0.9rem;
    }
    
    /* Tarjetas */
    .card {
        background: var(--white);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-sm);
        transition: var(--transition);
        margin-bottom: 1.5rem;
        overflow: hidden;
    }
    
    .card:hover {
        box-shadow: var(--shadow-md);
    }
    
    .card-header {
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid var(--gray-light);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .card-header h2 {
        font-size: 1.25rem;
        font-weight: 600;
        color: var(--dark);
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .card-header h2 i {
        color: var(--primary);
    }
    
    .card-body {
        padding: 1.5rem;
    }
    
    /* Form Styles */
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-row {
        display: flex;
        margin: 0 -10px;
    }
    
    .form-row .form-group {
        flex: 1;
        padding: 0 10px;
    }
    
    label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        color: var(--dark);
        font-size: 0.9rem;
    }
    
    .form-control {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid var(--gray-light);
        border-radius: var(--radius-md);
        font-size: 0.95rem;
        transition: var(--transition);
        background-color: white;
    }
    
    .form-control:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(74, 107, 255, 0.2);
        outline: none;
    }
    
    select.form-control {
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%236c757d' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 15px center;
        background-size: 12px;
    }
    
    /* Alert Styles */
    .alert {
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        font-size: 0.95rem;
    }
    
    .alert i {
        margin-right: 10px;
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
    
    .alert-info {
        background-color: rgba(23, 162, 184, 0.1);
        border-left: 4px solid var(--info);
        color: var(--info);
    }
    
    /* Membership Card Styles */
    .membership-card {
        background: linear-gradient(135deg, rgba(74, 107, 255, 0.05), rgba(255, 107, 74, 0.05));
        border-radius: 10px;
        padding: 20px;
        border: 1px solid rgba(74, 107, 255, 0.1);
    }
    
    .membership-card h3 {
        color: var(--primary);
        font-size: 1.3rem;
        margin-bottom: 10px;
    }
    
    .membership-card p {
        color: var(--gray);
        margin-bottom: 15px;
    }
    
    .membership-dates {
        display: flex;
        margin: 15px 0;
    }
    
    .membership-dates div {
        flex: 1;
    }
    
    .membership-dates span {
        display: block;
        font-size: 0.8rem;
        color: var(--gray);
        margin-bottom: 5px;
    }
    
    .membership-dates strong {
        font-size: 0.95rem;
        color: var(--dark);
    }
    
    /* Progress Bar */
    .progress-bar-container {
        background-color: var(--light-gray);
        border-radius: 20px;
        height: 10px;
        margin-bottom: 5px;
        position: relative;
        overflow: hidden;
    }
    
    .progress-bar {
        height: 100%;
        background: linear-gradient(90deg, var(--primary), var(--secondary));
        border-radius: 20px;
        transition: width 0.6s ease;
    }
    
    .progress-bar-container span {
        font-size: 0.8rem;
        color: var(--gray);
    }
    
    /* Password Toggle */
    .toggle-password {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: var(--gray);
        cursor: pointer;
        padding: 5px;
    }
    
    /* Layout Grid */
    .row {
        display: flex;
        flex-wrap: wrap;
        margin: 0 -15px;
    }
    
    .col-md-6 {
        flex: 0 0 50%;
        max-width: 50%;
        padding: 0 15px;
    }
    
    /* Responsive */
    @media (max-width: 992px) {
        .dashboard-container {
            grid-template-columns: 1fr;
        }
        
        .sidebar {
            position: fixed;
            top: 0;
            left: -280px;
            bottom: 0;
            transition: transform 0.3s ease;
            z-index: 1000;
        }
        
        .sidebar.active {
            transform: translateX(280px);
        }
        
        .main-content {
            margin-left: 0;
            padding: 1rem;
        }
        
        .main-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }
        
        .header-actions {
            width: 100%;
            justify-content: space-between;
        }
    }
    
    @media (max-width: 768px) {
        .col-md-6 {
            flex: 0 0 100%;
            max-width: 100%;
        }
        
        .form-row {
            flex-direction: column;
            margin: 0;
        }
        
        .form-row .form-group {
            padding: 0;
            margin-bottom: 15px;
        }
        
        .form-row .form-group:last-child {
            margin-bottom: 0;
        }
    }
    </style>
</head>
<body class="dashboard-layout">
    <div class="dashboard-container">
        <!-- Sidebar mejorado - IDÉNTICO AL DASHBOARD -->
        <aside class="sidebar" aria-label="Menú principal">
            <div class="sidebar-header">
                <div class="profile">
                    <img src="../assets/img/ney.jfif" alt="Foto de perfil de <?php echo htmlspecialchars($_SESSION['user_name']); ?>" class="profile-img" width="80" height="80">
                    <div class="profile-info">
                        <h3 class="profile-name"><?php echo htmlspecialchars($_SESSION['user_name'] . ' ' . $_SESSION['user_lastname']); ?></h3>
                        <p class="profile-role">Miembro desde <?php echo date('M Y'); ?></p>
                        <div class="profile-progress">
                            <div class="progress-bar" style="width: <?php echo $attendance_rate; ?>%"></div>
                            <span>Asistencia: <?php echo $attendance_rate; ?>%</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li>
                        <a href="dashboard.php">
                            <i class="fas fa-tachometer-alt" aria-hidden="true"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="active">
                        <a href="perfil.php" aria-current="page">
                            <i class="fas fa-user" aria-hidden="true"></i>
                            <span>Mi Perfil</span>
                        </a>
                    </li>
                    <li>
                        <a href="calendario.php">
                            <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                            <span>Calendario</span>
                        </a>
                    </li>
                    <li>
                        <a href="reservas.php">
                            <i class="fas fa-calendar-check" aria-hidden="true"></i>
                            <span>Mis Reservas</span>
                        </a>
                    </li>
                    <li>
                        <a href="progreso.php">
                            <i class="fas fa-chart-line" aria-hidden="true"></i>
                            <span>Mi Progreso</span>
                        </a>
                    </li>
                    <li class="sidebar-footer">
                        <a href="../auth/logout.php" class="logout-btn">
                            <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
                            <span>Cerrar Sesión</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content" role="main">
            <header class="main-header">
                <div class="header-title">
                    <h1><i class="fas fa-user" aria-hidden="true"></i> Mi Perfil</h1>
                    <p class="welcome-message">Gestiona tu información personal y preferencias</p>
                </div>
                <div class="header-actions">
                    
                    </button>
                    <div class="quick-access">
                        <button class="btn-primary" onclick="window.location.href='dashboard.php'">
                            <i class="fas fa-arrow-left" aria-hidden="true"></i> Volver al Dashboard
                        </button>
                    </div>
                </div>
            </header>
            
            <div class="content">
                <!-- Alertas -->
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>
                
                <div class="row">
                    <!-- Información del perfil -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h2><i class="fas fa-id-card"></i> Información Personal</h2>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="form-group">
                                        <label for="nombre">Nombre</label>
                                        <input type="text" id="nombre" name="nombre" class="form-control" 
                                               value="<?= htmlspecialchars($usuario['nombre']) ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="apellidos">Apellidos</label>
                                        <input type="text" id="apellidos" name="apellidos" class="form-control" 
                                               value="<?= htmlspecialchars($usuario['apellidos']) ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="email">Email</label>
                                        <input type="email" id="email" class="form-control" 
                                               value="<?= htmlspecialchars($usuario['email']) ?>" disabled>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="telefono">Teléfono</label>
                                        <input type="tel" id="telefono" name="telefono" class="form-control" 
                                               value="<?= htmlspecialchars($usuario['telefono']) ?>">
                                    </div>
                                    
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="fecha_nacimiento">Fecha de Nacimiento</label>
                                            <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" class="form-control" 
                                                   value="<?= htmlspecialchars($usuario['fecha_nacimiento']) ?>">
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="genero">Género</label>
                                            <select id="genero" name="genero" class="form-control">
                                                <option value="">Seleccionar</option>
                                                <option value="masculino" <?= $usuario['genero'] == 'masculino' ? 'selected' : '' ?>>Masculino</option>
                                                <option value="femenino" <?= $usuario['genero'] == 'femenino' ? 'selected' : '' ?>>Femenino</option>
                                                <option value="otro" <?= $usuario['genero'] == 'otro' ? 'selected' : '' ?>>Otro</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group" style="margin-top: 20px;">
                                        <button type="submit" name="actualizar_perfil" class="btn btn-primary">
                                            <i class="fas fa-save"></i> Guardar Cambios
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Membresía y seguridad -->
                    <div class="col-md-6">
                        <!-- Membresía actual -->
                        <div class="card">
                            <div class="card-header">
                                <h2><i class="fas fa-id-badge"></i> Mi Membresía</h2>
                            </div>
                            <div class="card-body">
                                <?php if ($membresia): ?>
                                    <div class="membership-card">
                                        <h3><?= htmlspecialchars($membresia['nombre']) ?></h3>
                                        <p><?= htmlspecialchars($membresia['descripcion']) ?></p>
                                        
                                        <div class="membership-dates">
                                            <div>
                                                <span>Fecha de inicio:</span>
                                                <strong><?= date('d/m/Y', strtotime($membresia['fecha_inicio'])) ?></strong>
                                            </div>
                                            <div>
                                                <span>Fecha de vencimiento:</span>
                                                <strong><?= date('d/m/Y', strtotime($membresia['fecha_fin'])) ?></strong>
                                            </div>
                                        </div>
                                        
                                        <div class="progress-bar-container">
                                            <?php 
                                                $total_dias = (strtotime($membresia['fecha_fin']) - strtotime($membresia['fecha_inicio'])) / (60 * 60 * 24);
                                                $dias_transcurridos = (time() - strtotime($membresia['fecha_inicio'])) / (60 * 60 * 24);
                                                $porcentaje = min(100, max(0, ($dias_transcurridos / $total_dias) * 100));
                                            ?>
                                            <div class="progress-bar" style="width: <?= $porcentaje ?>%;"></div>
                                        </div>
                                        <span><?= round($porcentaje) ?>% completado</span>
                                        
                                        <div style="margin-top: 20px;">
                                            <a href="../usuario/renovar.php" class="btn btn-primary">
                                                <i class="fas fa-sync-alt"></i> Renovar Membresía
                                            </a>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i>
                                        No tienes una membresía activa.
                                    </div>
                                    <a href="../usuario/contratar.php" class="btn btn-primary">
                                        <i class="fas fa-crown"></i> Contratar Membresía
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Cambio de contraseña -->
                        <div class="card" style="margin-top: 20px;">
                            <div class="card-header">
                                <h2><i class="fas fa-lock"></i> Seguridad</h2>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="form-group">
                                        <label for="current_password">Contraseña Actual</label>
                                        <div style="position: relative;">
                                            <input type="password" id="current_password" name="current_password" class="form-control" required>
                                            <button type="button" class="toggle-password">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="new_password">Nueva Contraseña</label>
                                        <div style="position: relative;">
                                            <input type="password" id="new_password" name="new_password" class="form-control" required>
                                            <button type="button" class="toggle-password">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="confirm_password">Confirmar Nueva Contraseña</label>
                                        <div style="position: relative;">
                                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                                            <button type="button" class="toggle-password">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group" style="margin-top: 20px;">
                                        <button type="submit" name="cambiar_password" class="btn btn-primary">
                                            <i class="fas fa-key"></i> Cambiar Contraseña
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
    // Toggle para mostrar/ocultar contraseñas
    document.querySelectorAll('.toggle-password').forEach(button => {
        button.addEventListener('click', function() {
            const input = this.parentElement.querySelector('input');
            const icon = this.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    });

    // Interacción de notificaciones
    const notificationBtn = document.querySelector('.btn-notification');
    const notificationsDropdown = document.querySelector('.notifications-dropdown');
    
    if (notificationBtn && notificationsDropdown) {
        notificationBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            const isExpanded = notificationsDropdown.getAttribute('aria-hidden') === 'false';
            notificationsDropdown.setAttribute('aria-hidden', !isExpanded);
            notificationBtn.setAttribute('aria-expanded', isExpanded);
        });

        // Cerrar notificaciones al hacer clic fuera
        document.addEventListener('click', function() {
            notificationsDropdown.setAttribute('aria-hidden', 'true');
            notificationBtn.setAttribute('aria-expanded', 'false');
        });
    }
    </script>
</body>
</html>