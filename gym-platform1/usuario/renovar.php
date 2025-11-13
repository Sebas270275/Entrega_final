<?php
// membresias/renovar.php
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

// Obtener membresía actual del usuario
$stmt = $pdo->prepare("
    SELECT m.*, um.fecha_inicio, um.fecha_fin, um.id as usuario_membresia_id
    FROM usuario_membresias um
    JOIN membresias m ON um.membresia_id = m.id
    WHERE um.usuario_id = ? AND um.estado = 'activa'
    ORDER BY um.fecha_fin DESC
    LIMIT 1
");
$stmt->execute([$user_id]);
$membresia_actual = $stmt->fetch();

// Obtener todas las membresías disponibles para renovación
$stmt = $pdo->prepare("SELECT * FROM membresias WHERE estado = 'activo' ORDER BY precio ASC");
$stmt->execute();
$membresias = $stmt->fetchAll();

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
$selected_membresia = null;

// Verificar si el usuario tiene membresía activa
if (!$membresia_actual) {
    $error = 'No tienes una membresía activa para renovar. <a href="contratar.php" style="color: inherit; text-decoration: underline;">Contratar una nueva membresía</a>';
}

// Procesar selección de renovación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['seleccionar_renovacion'])) {
    $membresia_id = $_POST['membresia_id'];
    
    // Validar que la membresía existe y está activa
    $stmt = $pdo->prepare("SELECT * FROM membresias WHERE id = ? AND estado = 'activo'");
    $stmt->execute([$membresia_id]);
    $selected_membresia = $stmt->fetch();
    
    if (!$selected_membresia) {
        $error = 'La membresía seleccionada no está disponible.';
    }
}

// Procesar renovación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['renovar_membresia'])) {
    $membresia_id = $_POST['membresia_id'];
    $metodo_pago = $_POST['metodo_pago'];
    $tipo_renovacion = $_POST['tipo_renovacion']; // 'misma' o 'nueva'
    
    try {
        $pdo->beginTransaction();
        
        // Obtener detalles de la membresía seleccionada
        $stmt = $pdo->prepare("SELECT * FROM membresias WHERE id = ?");
        $stmt->execute([$membresia_id]);
        $membresia = $stmt->fetch();
        
        if (!$membresia) {
            throw new Exception('Membresía no encontrada.');
        }
        
        // Calcular fechas según el tipo de renovación
        if ($tipo_renovacion === 'misma' && $membresia_actual) {
            // Renovar la misma membresía - extender desde la fecha de vencimiento
            $fecha_inicio = $membresia_actual['fecha_fin'];
            $fecha_fin = date('Y-m-d', strtotime("{$fecha_inicio} +{$membresia['duracion_dias']} days"));
        } else {
            // Cambiar a nueva membresía - empezar inmediatamente
            $fecha_inicio = date('Y-m-d');
            $fecha_fin = date('Y-m-d', strtotime("+{$membresia['duracion_dias']} days"));
            
            // Si la membresía actual aún está vigente, calcular días restantes para crédito
            if ($membresia_actual && strtotime($membresia_actual['fecha_fin']) > time()) {
                $dias_restantes = (strtotime($membresia_actual['fecha_fin']) - time()) / (60 * 60 * 24);
                // Podrías implementar aquí un sistema de crédito por días no usados
            }
        }
        
        // Desactivar membresía anterior
        $stmt = $pdo->prepare("UPDATE usuario_membresias SET estado = 'expirada' WHERE usuario_id = ? AND estado = 'activa'");
        $stmt->execute([$user_id]);
        
        // Crear nueva membresía
        $stmt = $pdo->prepare("
            INSERT INTO usuario_membresias (usuario_id, membresia_id, fecha_inicio, fecha_fin, estado, created_at, updated_at)
            VALUES (?, ?, ?, ?, 'activa', NOW(), NOW())
        ");
        $stmt->execute([$user_id, $membresia_id, $fecha_inicio, $fecha_fin]);
        
        // Registrar pago
        $referencia = 'REN' . time() . rand(100, 999);
        $stmt = $pdo->prepare("
            INSERT INTO pagos (usuario_id, membresia_id, monto, metodo_pago, referencia, estado, fecha_pago, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, 'completado', NOW(), NOW(), NOW())
        ");
        $stmt->execute([$user_id, $membresia_id, $membresia['precio'], $metodo_pago, $referencia]);
        
        $pdo->commit();
        
        $fecha_fin_formateada = date('d/m/Y', strtotime($fecha_fin));
        $success = "¡Membresía renovada exitosamente! Tu nueva membresía es válida hasta {$fecha_fin_formateada}";
        
        // Actualizar información de membresía actual
        $membresia_actual = $membresia;
        $membresia_actual['fecha_fin'] = $fecha_fin;
        
        // Redirigir después de 3 segundos
        header("Refresh: 3; url=../usuario/dashboard.php");
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = 'Error al procesar la renovación: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es" class="has-smooth-scroll">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Renovar membresía - Quibdó Fitness - Mantén tu acceso al gimnasio sin interrupciones">
    <title>Renovar Membresía - Quibdó Fitness</title>
    
    <!-- Preload recursos críticos -->
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" as="style">
    
    <!-- Estilos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="icon" type="image/x-icon" href="../assets/img/favicon.ico">
    
    <!-- Metas para redes sociales -->
    <meta property="og:title" content="Quibdó Fitness - Renovar Membresía">
    <meta property="og:description" content="Renueva tu membresía y continúa tu journey fitness sin interrupciones">
    <meta property="og:image" content="../assets/img/social-preview.jpg">
    <meta property="og:url" content="https://quibdofitness.com/membresias/renovar">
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
    
    .btn-secondary {
        background: var(--gray-light);
        color: var(--dark);
        border: none;
        padding: 0.75rem 1.25rem;
        border-radius: var(--radius-md);
        font-weight: 500;
        cursor: pointer;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .btn-secondary:hover {
        background: var(--gray);
        color: var(--white);
    }
    
    .btn-success {
        background: var(--success);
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
    }
    
    .btn-success:hover {
        background: #218838;
        transform: translateY(-1px);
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
    
    .alert-warning {
        background-color: rgba(255, 193, 7, 0.1);
        border-left: 4px solid var(--warning);
        color: #856404;
    }
    
    /* Current Membership Card */
    .current-membership {
        background: linear-gradient(135deg, rgba(74, 107, 255, 0.05), rgba(255, 107, 74, 0.05));
        border-radius: var(--radius-lg);
        padding: 1.5rem;
        border: 1px solid rgba(74, 107, 255, 0.1);
        margin-bottom: 2rem;
    }
    
    .current-membership h3 {
        color: var(--primary);
        font-size: 1.3rem;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .membership-details {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    
    .detail-item {
        display: flex;
        flex-direction: column;
    }
    
    .detail-label {
        font-size: 0.8rem;
        color: var(--gray);
        margin-bottom: 0.25rem;
    }
    
    .detail-value {
        font-weight: 600;
        color: var(--dark);
    }
    
    .status-badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: var(--radius-full);
        font-size: 0.75rem;
        font-weight: 600;
    }
    
    .status-active {
        background: rgba(40, 167, 69, 0.1);
        color: var(--success);
    }
    
    .status-expiring {
        background: rgba(255, 193, 7, 0.1);
        color: #856404;
    }
    
    .status-expired {
        background: rgba(220, 53, 69, 0.1);
        color: var(--danger);
    }
    
    /* Progress Bar */
    .progress-container {
        margin: 1.5rem 0;
    }
    
    .progress-info {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.5rem;
        font-size: 0.9rem;
    }
    
    .progress-bar-container {
        background-color: var(--gray-light);
        border-radius: 20px;
        height: 10px;
        position: relative;
        overflow: hidden;
    }
    
    .progress-bar {
        height: 100%;
        background: linear-gradient(90deg, var(--primary), var(--secondary));
        border-radius: 20px;
        transition: width 0.6s ease;
    }
    
    /* Membership Cards */
    .membership-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .membership-card {
        background: var(--white);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-sm);
        transition: var(--transition);
        overflow: hidden;
        border: 2px solid transparent;
        position: relative;
    }
    
    .membership-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-lg);
    }
    
    .membership-card.selected {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(74, 107, 255, 0.2);
    }
    
    .membership-card.recommended {
        border-color: var(--success);
        transform: scale(1.05);
    }
    
    .membership-card.recommended::before {
        content: 'RECOMENDADO';
        position: absolute;
        top: 15px;
        right: -30px;
        background: var(--success);
        color: var(--white);
        padding: 5px 30px;
        font-size: 0.75rem;
        font-weight: bold;
        transform: rotate(45deg);
        z-index: 1;
    }
    
    .membership-header {
        padding: 1.5rem;
        text-align: center;
        background: linear-gradient(135deg, var(--primary-light), rgba(255, 107, 74, 0.1));
        border-bottom: 1px solid var(--gray-light);
    }
    
    .membership-name {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--dark);
        margin-bottom: 0.5rem;
    }
    
    .membership-price {
        font-size: 2.5rem;
        font-weight: 800;
        color: var(--primary);
        margin-bottom: 0.5rem;
    }
    
    .membership-price span {
        font-size: 1rem;
        color: var(--gray);
        font-weight: normal;
    }
    
    .membership-duration {
        color: var(--gray);
        font-size: 0.9rem;
    }
    
    .membership-features {
        padding: 1.5rem;
    }
    
    .membership-features ul {
        list-style: none;
        margin-bottom: 1.5rem;
    }
    
    .membership-features li {
        padding: 0.5rem 0;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .membership-features li i {
        color: var(--success);
        width: 20px;
    }
    
    .membership-features li.disabled {
        color: var(--gray);
    }
    
    .membership-features li.disabled i {
        color: var(--gray-light);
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
    
    /* Payment Methods */
    .payment-methods {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    
    .payment-method {
        border: 2px solid var(--gray-light);
        border-radius: var(--radius-md);
        padding: 1rem;
        text-align: center;
        cursor: pointer;
        transition: var(--transition);
    }
    
    .payment-method:hover {
        border-color: var(--primary);
    }
    
    .payment-method.selected {
        border-color: var(--primary);
        background-color: var(--primary-light);
    }
    
    .payment-method i {
        font-size: 2rem;
        margin-bottom: 0.5rem;
        color: var(--gray);
    }
    
    .payment-method.selected i {
        color: var(--primary);
    }
    
    .payment-method span {
        display: block;
        font-weight: 500;
    }
    
    /* Renewal Options */
    .renewal-options {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    
    .renewal-option {
        border: 2px solid var(--gray-light);
        border-radius: var(--radius-md);
        padding: 1.5rem;
        cursor: pointer;
        transition: var(--transition);
    }
    
    .renewal-option:hover {
        border-color: var(--primary);
    }
    
    .renewal-option.selected {
        border-color: var(--primary);
        background-color: var(--primary-light);
    }
    
    .renewal-option h4 {
        margin-bottom: 0.5rem;
        color: var(--dark);
    }
    
    .renewal-option p {
        color: var(--gray);
        font-size: 0.9rem;
        margin-bottom: 0;
    }
    
    /* Summary */
    .summary-card {
        background: linear-gradient(135deg, rgba(74, 107, 255, 0.05), rgba(255, 107, 74, 0.05));
        border-radius: var(--radius-lg);
        padding: 1.5rem;
        border: 1px solid rgba(74, 107, 255, 0.1);
    }
    
    .summary-item {
        display: flex;
        justify-content: space-between;
        padding: 0.75rem 0;
        border-bottom: 1px solid var(--gray-light);
    }
    
    .summary-item:last-child {
        border-bottom: none;
        font-weight: bold;
        font-size: 1.1rem;
        color: var(--primary);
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
        
        .membership-cards {
            grid-template-columns: 1fr;
        }
        
        .membership-card.recommended {
            transform: none;
        }
    }
    
    @media (max-width: 768px) {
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
        
        .payment-methods {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .renewal-options {
            grid-template-columns: 1fr;
        }
        
        .membership-details {
            grid-template-columns: 1fr;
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
                        <a href="../usuario/dashboard.php">
                            <i class="fas fa-tachometer-alt" aria-hidden="true"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="../usuario/perfil.php">
                            <i class="fas fa-user" aria-hidden="true"></i>
                            <span>Mi Perfil</span>
                        </a>
                    </li>
                    <li class="active">
                        <a href="renovar.php" aria-current="page">
                            <i class="fas fa-sync-alt" aria-hidden="true"></i>
                            <span>Renovar Membresía</span>
                        </a>
                    </li>
                    <li>
                        <a href="../usuario/calendario.php">
                            <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                            <span>Calendario</span>
                        </a>
                    </li>
                    <li>
                        <a href="../usuario/reservas.php">
                            <i class="fas fa-calendar-check" aria-hidden="true"></i>
                            <span>Mis Reservas</span>
                        </a>
                    </li>
                    <li>
                        <a href="../usuario/progreso.php">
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
                    <h1><i class="fas fa-sync-alt" aria-hidden="true"></i> Renovar Membresía</h1>
                    <p class="welcome-message">Mantén tu acceso al gimnasio sin interrupciones</p>
                </div>
                <div class="header-actions">
                    <div class="quick-access">
                        <button class="btn-secondary" onclick="window.location.href='../usuario/dashboard.php'">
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
                        <?= $error ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($membresia_actual && !$success): ?>
                    <!-- Información de membresía actual -->
                    <div class="current-membership">
                        <h3><i class="fas fa-id-badge"></i> Tu Membresía Actual</h3>
                        
                        <div class="membership-details">
                            <div class="detail-item">
                                <span class="detail-label">Plan Actual</span>
                                <span class="detail-value"><?= htmlspecialchars($membresia_actual['nombre']) ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Fecha de Inicio</span>
                                <span class="detail-value"><?= date('d/m/Y', strtotime($membresia_actual['fecha_inicio'])) ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Fecha de Vencimiento</span>
                                <span class="detail-value"><?= date('d/m/Y', strtotime($membresia_actual['fecha_fin'])) ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Estado</span>
                                <?php
                                $dias_restantes = (strtotime($membresia_actual['fecha_fin']) - time()) / (60 * 60 * 24);
                                if ($dias_restantes > 7) {
                                    echo '<span class="status-badge status-active">Activa</span>';
                                } elseif ($dias_restantes > 0) {
                                    echo '<span class="status-badge status-expiring">Por vencer</span>';
                                } else {
                                    echo '<span class="status-badge status-expired">Expirada</span>';
                                }
                                ?>
                            </div>
                        </div>
                        
                        <div class="progress-container">
                            <div class="progress-info">
                                <span>Días transcurridos</span>
                                <span>Días restantes: <?= max(0, ceil($dias_restantes)) ?></span>
                            </div>
                            <div class="progress-bar-container">
                                <?php
                                $total_dias = (strtotime($membresia_actual['fecha_fin']) - strtotime($membresia_actual['fecha_inicio'])) / (60 * 60 * 24);
                                $dias_transcurridos = $total_dias - $dias_restantes;
                                $porcentaje = min(100, max(0, ($dias_transcurridos / $total_dias) * 100));
                                ?>
                                <div class="progress-bar" style="width: <?= $porcentaje ?>%;"></div>
                            </div>
                        </div>
                        
                        <?php if ($dias_restantes <= 7): ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                                Tu membresía <?= $dias_restantes > 0 ? "vencerá en " . ceil($dias_restantes) . " días" : "ha expirado" ?>. 
                                Renueva ahora para mantener tu acceso sin interrupciones.
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!$selected_membresia): ?>
                        <!-- Selección de renovación -->
                        <div class="card">
                            <div class="card-header">
                                <h2><i class="fas fa-list-alt"></i> Opciones de Renovación</h2>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="membership-cards">
                                        <?php foreach ($membresias as $index => $membresia): ?>
                                            <label class="membership-card <?= $membresia['id'] == $membresia_actual['id'] ? 'recommended' : '' ?>" for="membresia_<?= $membresia['id'] ?>">
                                                <input type="radio" name="membresia_id" id="membresia_<?= $membresia['id'] ?>" 
                                                       value="<?= $membresia['id'] ?>" class="sr-only" 
                                                       onchange="this.closest('form').submit()"
                                                       <?= $membresia['id'] == $membresia_actual['id'] ? 'checked' : '' ?>>
                                                <div class="membership-header">
                                                    <h3 class="membership-name"><?= htmlspecialchars($membresia['nombre']) ?></h3>
                                                    <div class="membership-price">
                                                        $<?= number_format($membresia['precio'], 0) ?>
                                                        <span>/<?= $membresia['duracion_dias'] ?> días</span>
                                                    </div>
                                                    <p class="membership-duration"><?= round($membresia['duracion_dias'] / 30) ?> meses</p>
                                                </div>
                                                <div class="membership-features">
                                                    <ul>
                                                        <li>
                                                            <i class="fas fa-check"></i>
                                                            <span><?= $membresia['clases_incluidas'] ?? 0 ?> clases grupales incluidas</span>
                                                        </li>
                                                        <li>
                                                            <i class="fas fa-check"></i>
                                                            <span><?= $membresia['entrenamientos_personales'] ?? 0 ?> entrenamientos personales</span>
                                                        </li>
                                                        <li class="<?= $membresia['acceso_24h'] ? '' : 'disabled' ?>">
                                                            <i class="fas <?= $membresia['acceso_24h'] ? 'fa-check' : 'fa-times' ?>"></i>
                                                            <span>Acceso 24/7</span>
                                                        </li>
                                                        <li>
                                                            <i class="fas fa-check"></i>
                                                            <span>Área de cardio y pesas</span>
                                                        </li>
                                                        <li>
                                                            <i class="fas fa-check"></i>
                                                            <span>Asesoría nutricional básica</span>
                                                        </li>
                                                    </ul>
                                                    <button type="submit" name="seleccionar_renovacion" class="btn-primary" style="width: 100%;">
                                                        <i class="fas fa-arrow-right"></i> 
                                                        <?= $membresia['id'] == $membresia_actual['id'] ? 'Renovar Plan Actual' : 'Cambiar a este Plan' ?>
                                                    </button>
                                                </div>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Proceso de pago para renovación -->
                        <div class="row">
                            <div class="col-md-8">
                                <div class="card">
                                    <div class="card-header">
                                        <h2><i class="fas fa-credit-card"></i> Confirmar Renovación</h2>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST">
                                            <input type="hidden" name="membresia_id" value="<?= $selected_membresia['id'] ?>">
                                            
                                            <!-- Opciones de renovación -->
                                            <div class="form-group">
                                                <label>Tipo de Renovación:</label>
                                                <div class="renewal-options">
                                                    <label class="renewal-option <?= $selected_membresia['id'] == $membresia_actual['id'] ? 'selected' : '' ?>" for="renovacion_misma">
                                                        <input type="radio" name="tipo_renovacion" id="renovacion_misma" value="misma" 
                                                               class="sr-only" <?= $selected_membresia['id'] == $membresia_actual['id'] ? 'checked' : '' ?> required>
                                                        <h4><i class="fas fa-calendar-plus"></i> Renovación Continua</h4>
                                                        <p>Extiende tu membresía actual desde la fecha de vencimiento. Ideal si quieres continuar sin interrupciones.</p>
                                                    </label>
                                                    
                                                    <label class="renewal-option <?= $selected_membresia['id'] != $membresia_actual['id'] ? 'selected' : '' ?>" for="renovacion_nueva">
                                                        <input type="radio" name="tipo_renovacion" id="renovacion_nueva" value="nueva" 
                                                               class="sr-only" <?= $selected_membresia['id'] != $membresia_actual['id'] ? 'checked' : '' ?> required>
                                                        <h4><i class="fas fa-sync-alt"></i> Cambio de Plan</h4>
                                                        <p>Cambia a un nuevo plan que comenzará inmediatamente. Perfecto si quieres mejorar o ajustar tu membresía.</p>
                                                    </label>
                                                </div>
                                            </div>
                                            
                                            <!-- Método de pago -->
                                            <div class="form-group">
                                                <label>Selecciona tu método de pago:</label>
                                                <div class="payment-methods">
                                                    <label class="payment-method" for="pago_efectivo">
                                                        <input type="radio" name="metodo_pago" id="pago_efectivo" value="efectivo" class="sr-only" required>
                                                        <i class="fas fa-money-bill-wave"></i>
                                                        <span>Efectivo</span>
                                                    </label>
                                                    <label class="payment-method" for="pago_tarjeta">
                                                        <input type="radio" name="metodo_pago" id="pago_tarjeta" value="tarjeta" class="sr-only" required>
                                                        <i class="fas fa-credit-card"></i>
                                                        <span>Tarjeta</span>
                                                    </label>
                                                    <label class="payment-method" for="pago_transferencia">
                                                        <input type="radio" name="metodo_pago" id="pago_transferencia" value="transferencia" class="sr-only" required>
                                                        <i class="fas fa-university"></i>
                                                        <span>Transferencia</span>
                                                    </label>
                                                </div>
                                            </div>
                                            
                                            <div class="form-group">
                                                <button type="submit" name="renovar_membresia" class="btn-success" style="width: 100%; padding: 1rem;">
                                                    <i class="fas fa-sync-alt"></i> Confirmar Renovación
                                                </button>
                                            </div>
                                            
                                            <div style="text-align: center; margin-top: 1rem;">
                                                <a href="renovar.php" class="btn-secondary">
                                                    <i class="fas fa-arrow-left"></i> Volver a selección
                                                </a>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-header">
                                        <h2><i class="fas fa-receipt"></i> Resumen de Renovación</h2>
                                    </div>
                                    <div class="card-body">
                                        <div class="summary-card">
                                            <div class="summary-item">
                                                <span>Nuevo Plan:</span>
                                                <span><?= htmlspecialchars($selected_membresia['nombre']) ?></span>
                                            </div>
                                            <div class="summary-item">
                                                <span>Duración:</span>
                                                <span><?= $selected_membresia['duracion_dias'] ?> días</span>
                                            </div>
                                            <div class="summary-item">
                                                <span>Clases incluidas:</span>
                                                <span><?= $selected_membresia['clases_incluidas'] ?? 0 ?></span>
                                            </div>
                                            <div class="summary-item">
                                                <span>Entrenamientos:</span>
                                                <span><?= $selected_membresia['entrenamientos_personales'] ?? 0 ?></span>
                                            </div>
                                            <div class="summary-item">
                                                <span>Acceso 24/7:</span>
                                                <span><?= $selected_membresia['acceso_24h'] ? 'Sí' : 'No' ?></span>
                                            </div>
                                            <div class="summary-item">
                                                <span>Total a pagar:</span>
                                                <span>$<?= number_format($selected_membresia['precio'], 0) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php elseif (!$success): ?>
                    <!-- Mensaje cuando no hay membresía activa -->
                    <div class="card">
                        <div class="card-body" style="text-align: center; padding: 3rem;">
                            <i class="fas fa-id-card" style="font-size: 4rem; color: var(--gray-light); margin-bottom: 1.5rem;"></i>
                            <h3 style="margin-bottom: 1rem; color: var(--dark);">No tienes una membresía activa</h3>
                            <p style="color: var(--gray); margin-bottom: 2rem; max-width: 500px; margin-left: auto; margin-right: auto;">
                                Para renovar tu membresía, primero necesitas tener una membresía activa. 
                                Puedes contratar una nueva membresía y comenzar tu journey fitness hoy mismo.
                            </p>
                            <a href="contratar.php" class="btn-primary" style="font-size: 1.1rem; padding: 1rem 2rem;">
                                <i class="fas fa-crown"></i> Contratar Nueva Membresía
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
    // Selección de métodos de pago
    document.querySelectorAll('.payment-method').forEach(method => {
        method.addEventListener('click', function() {
            // Remover selección anterior
            document.querySelectorAll('.payment-method').forEach(m => {
                m.classList.remove('selected');
            });
            
            // Agregar selección actual
            this.classList.add('selected');
            
            // Marcar el radio button
            const radio = this.querySelector('input[type="radio"]');
            radio.checked = true;
        });
    });

    // Selección de opciones de renovación
    document.querySelectorAll('.renewal-option').forEach(option => {
        option.addEventListener('click', function() {
            // Remover selección anterior
            document.querySelectorAll('.renewal-option').forEach(o => {
                o.classList.remove('selected');
            });
            
            // Agregar selección actual
            this.classList.add('selected');
            
            // Marcar el radio button
            const radio = this.querySelector('input[type="radio"]');
            radio.checked = true;
        });
    });

    // Selección de membresías
    document.querySelectorAll('.membership-card').forEach(card => {
        card.addEventListener('click', function() {
            // Remover selección anterior
            document.querySelectorAll('.membership-card').forEach(c => {
                c.classList.remove('selected');
            });
            
            // Agregar selección actual
            this.classList.add('selected');
            
            // Marcar el radio button
            const radio = this.querySelector('input[type="radio"]');
            radio.checked = true;
        });
    });

    // Auto-seleccionar el primer método de pago si existe
    document.addEventListener('DOMContentLoaded', function() {
        const firstPaymentMethod = document.querySelector('.payment-method');
        if (firstPaymentMethod) {
            firstPaymentMethod.click();
        }
        
        // Auto-seleccionar la primera opción de renovación si existe
        const firstRenewalOption = document.querySelector('.renewal-option');
        if (firstRenewalOption) {
            firstRenewalOption.click();
        }
    });
    </script>
</body>
</html>