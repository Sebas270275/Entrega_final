<?php
require_once '../includes/auth.php';
requireRole('usuario');
require_once '../config/database.php';

// Obtener ID del usuario desde la sesión
$user_id = $_SESSION['user_id'];

// Conectar a la base de datos
$database = new Database();
$db = $database->getConnection();

// Función para obtener estadísticas del usuario (ACTUALIZADA)
function getUserStats($db, $user_id) {
    $stats = [];
    
    // Sesiones este mes (usando reservas como sesiones)
    $query = "SELECT COUNT(*) as sessions FROM reservas 
              WHERE usuario_id = :user_id 
              AND MONTH(fecha_reserva) = MONTH(CURRENT_DATE()) 
              AND YEAR(fecha_reserva) = YEAR(CURRENT_DATE())
              AND estado = 'confirmada'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['sessions'] = $result['sessions'] ?? 0;

    // Asistencia (porcentaje de sesiones asistidas)
    $query = "SELECT 
                COUNT(*) as total_reservas,
                SUM(CASE WHEN asistencia = 1 THEN 1 ELSE 0 END) as asistidas
              FROM reservas 
              WHERE usuario_id = :user_id 
              AND fecha_reserva <= CURDATE()";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $total = $result['total_reservas'] ?? 1;
    $asistidas = $result['asistidas'] ?? 0;
    $stats['attendance'] = $total > 0 ? round(($asistidas / $total) * 100) : 0;

    // Próximas clases
    $query = "SELECT COUNT(*) as upcoming FROM reservas 
              WHERE usuario_id = :user_id 
              AND fecha_reserva >= CURDATE() 
              AND estado = 'confirmada'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['upcoming_classes'] = $result['upcoming'] ?? 0;

    // Membresía activa
    $query = "SELECT COUNT(*) as membresias_activas FROM usuario_membresias 
              WHERE usuario_id = :user_id 
              AND estado = 'activa'
              AND fecha_fin >= CURDATE()";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['active_membership'] = ($result['membresias_activas'] ?? 0) > 0;

    // Calcular logros (usando la función actualizada)
    $achievements = getUserAchievements($db, $user_id);
    $stats['achievements'] = count($achievements);

    return $stats;
}

// Función para obtener próximas clases
function getUpcomingClasses($db, $user_id) {
    $query = "SELECT 
                r.fecha_reserva,
                r.id as reserva_id,
                hc.hora_inicio as time,
                c.nombre as title,
                e.nombre as trainer,
                hc.sala as location
              FROM reservas r
              INNER JOIN horarios_clases hc ON r.horario_clase_id = hc.id
              INNER JOIN clases c ON hc.clase_id = c.id
              INNER JOIN entrenadores e ON c.entrenador_id = e.id
              WHERE r.usuario_id = :user_id 
              AND r.fecha_reserva >= CURDATE()
              AND r.estado = 'confirmada'
              ORDER BY r.fecha_reserva, hc.hora_inicio
              LIMIT 3";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    
    $classes = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // Formatear el día
        $reservation_date = new DateTime($row['fecha_reserva']);
        $today = new DateTime();
        $tomorrow = new DateTime('tomorrow');
        
        if ($reservation_date->format('Y-m-d') == $today->format('Y-m-d')) {
            $day = 'Hoy';
        } elseif ($reservation_date->format('Y-m-d') == $tomorrow->format('Y-m-d')) {
            $day = 'Mañana';
        } else {
            $day = $reservation_date->format('l');
            // Traducir días al español
            $days_es = [
                'Monday' => 'Lunes',
                'Tuesday' => 'Martes',
                'Wednesday' => 'Miércoles',
                'Thursday' => 'Jueves',
                'Friday' => 'Viernes',
                'Saturday' => 'Sábado',
                'Sunday' => 'Domingo'
            ];
            $day = $days_es[$day] ?? $day;
        }
        
        $classes[] = [
            'time' => date('g:i A', strtotime($row['time'])),
            'day' => $day,
            'title' => $row['title'],
            'trainer' => $row['trainer'],
            'location' => $row['location'],
            'reserva_id' => $row['reserva_id']
        ];
    }
    
    return $classes;
}

// Función para obtener logros del usuario (ACTUALIZADA)
function getUserAchievements($db, $user_id) {
    // Obtener total de reservas
    $query = "SELECT COUNT(*) as total_reservas FROM reservas 
              WHERE usuario_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_reservas = $result['total_reservas'] ?? 0;
    
    // Obtener información de membresías
    $query = "SELECT COUNT(*) as total_membresias, 
                     MAX(membresia_id) as ultima_membresia,
                     SUM(CASE WHEN membresia_id IN (7,8) THEN 1 ELSE 0 END) as membresias_premium
              FROM usuario_membresias 
              WHERE usuario_id = :user_id 
              AND estado = 'activa'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $membresia_result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_membresias = $membresia_result['total_membresias'] ?? 0;
    $membresias_premium = $membresia_result['membresias_premium'] ?? 0;
    
    // Obtener tasa de asistencia
    $query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN asistencia = 1 THEN 1 ELSE 0 END) as asistidas
              FROM reservas 
              WHERE usuario_id = :user_id 
              AND fecha_reserva <= CURDATE()";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $total = $result['total'] ?? 0;
    $asistidas = $result['asistidas'] ?? 0;
    $attendance_rate = $total > 0 ? ($asistidas / $total) * 100 : 0;
    
    $achievements = [];
    
    // Logro: Primera clase
    if ($total_reservas >= 1) {
        $achievements[] = [
            'title' => 'Primera Clase',
            'description' => 'Completaste tu primera clase en Quibdó Fitness',
            'icon' => 'fire',
            'color' => 'primary-red'
        ];
    }
    
    // Logro: 5 clases
    if ($total_reservas >= 5) {
        $achievements[] = [
            'title' => '5 Clases',
            'description' => 'Completaste 5 clases en el gimnasio',
            'icon' => 'dumbbell',
            'color' => 'success'
        ];
    }
    
    // Logro: 10 clases
    if ($total_reservas >= 10) {
        $achievements[] = [
            'title' => '10 Clases',
            'description' => 'Completaste 10 clases en el gimnasio',
            'icon' => 'trophy',
            'color' => 'warning'
        ];
    }
    
    // Logro: Primera membresía
    if ($total_membresias >= 1) {
        $achievements[] = [
            'title' => 'Miembro Activo',
            'description' => 'Adquiriste tu primera membresía',
            'icon' => 'user-check',
            'color' => 'info'
        ];
    }
    
    // Logro: Membresía premium
    if ($membresias_premium >= 1) {
        $achievements[] = [
            'title' => 'Miembro Premium',
            'description' => 'Eres parte de nuestro programa premium',
            'icon' => 'crown',
            'color' => 'warning'
        ];
    }
    
    // Logro: Fidelidad (múltiples membresías)
    if ($total_membresias >= 3) {
        $achievements[] = [
            'title' => 'Miembro Fiel',
            'description' => 'Has renovado tu membresía múltiples veces',
            'icon' => 'heart',
            'color' => 'danger'
        ];
    }
    
    // Logro: Asistencia perfecta
    if ($attendance_rate >= 80) {
        $achievements[] = [
            'title' => 'Asistencia Excelente',
            'description' => 'Mantienes una asistencia superior al 80%',
            'icon' => 'medal',
            'color' => 'info'
        ];
    }
    
    // Logro: Asistencia perfecta (100%)
    if ($attendance_rate == 100 && $total >= 5) {
        $achievements[] = [
            'title' => 'Asistencia Perfecta',
            'description' => 'No has faltado a ninguna clase programada',
            'icon' => 'star',
            'color' => 'success'
        ];
    }
    
    // Si no hay logros, mostrar algunos por defecto
    if (empty($achievements)) {
        $achievements[] = [
            'title' => 'Bienvenido',
            'description' => 'Comienza tu viaje fitness con nosotros',
            'icon' => 'user-plus',
            'color' => 'primary-red'
        ];
    }
    
    return $achievements;
}

// Función para obtener datos de progreso físico
function getUserProgress($db, $user_id) {
    $query = "SELECT fecha, peso, grasa_corporal 
              FROM progreso_usuarios 
              WHERE usuario_id = :user_id 
              ORDER BY fecha ASC 
              LIMIT 6";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    
    $progress_data = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $progress_data[] = [
            'fecha' => $row['fecha'],
            'peso' => $row['peso'],
            'grasa_corporal' => $row['grasa_corporal']
        ];
    }
    
    return $progress_data;
}

// Procesar cancelación de clase si se envió el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancelar_reserva'])) {
    $reserva_id = $_POST['reserva_id'];
    
    $query = "UPDATE reservas SET estado = 'cancelada' 
              WHERE id = :reserva_id AND usuario_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':reserva_id', $reserva_id);
    $stmt->bindParam(':user_id', $user_id);
    
    if ($stmt->execute()) {
        // Recargar los datos
        $upcomingClasses = getUpcomingClasses($db, $user_id);
        $userStats = getUserStats($db, $user_id);
        
        // Mostrar mensaje de éxito
        echo "<script>alert('Reserva cancelada exitosamente');</script>";
    } else {
        echo "<script>alert('Error al cancelar la reserva');</script>";
    }
}

// Obtener datos reales
$userStats = getUserStats($db, $user_id);
$upcomingClasses = getUpcomingClasses($db, $user_id);
$achievements = getUserAchievements($db, $user_id);
$userProgress = getUserProgress($db, $user_id);

// Preparar datos para el gráfico
$chart_labels = [];
$chart_peso = [];
$chart_grasa = [];

foreach ($userProgress as $progress) {
    $chart_labels[] = date('M', strtotime($progress['fecha']));
    $chart_peso[] = $progress['peso'];
    $chart_grasa[] = $progress['grasa_corporal'];
}

// Si no hay datos de progreso, usar datos de ejemplo
if (empty($userProgress)) {
    $chart_labels = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun'];
    $chart_peso = [70, 69, 68, 67, 66, 65];
    $chart_grasa = [25, 24, 23, 22, 21, 20];
}
?>
<!DOCTYPE html>
<html lang="es" class="has-smooth-scroll">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Panel de usuario de Quibdó Fitness - Controla tu progreso y actividades">
    <title>Mi Panel - Quibdó Fitness</title>
    
    <!-- Preload recursos críticos -->
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" as="style">
    
    <!-- Estilos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="icon" type="image/x-icon" href="../assets/img/favicon.ico">
    
    <!-- Metas para redes sociales -->
    <meta property="og:title" content="Quibdó Fitness - Panel de Usuario">
    <meta property="og:description" content="Controla tu progreso fitness con Quibdó Fitness">
    <meta property="og:image" content="../assets/img/social-preview.jpg">
    <meta property="og:url" content="https://quibdofitness.com/dashboard">
    <meta name="twitter:card" content="summary_large_image">
    
    <style>
    /* Reset y estilos base */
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
    
    /* Sidebar mejorado */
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
    
    .btn-icon {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: transparent;
        border: none;
        color: var(--gray);
        cursor: pointer;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    
    .btn-icon:hover {
        background: var(--gray-light);
        color: var(--dark);
    }
    
    .btn-danger {
        color: var(--danger);
    }
    
    .btn-danger:hover {
        background: rgba(220,53,69,0.1);
    }
    
    .btn-link {
        color: var(--primary);
        font-weight: 500;
        font-size: 0.9rem;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
    }
    
    .btn-link:hover {
        text-decoration: underline;
    }
    
    .btn-text {
        background: none;
        border: none;
        color: var(--primary);
        font-weight: 500;
        cursor: pointer;
        padding: 0;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        font-size: 0.9rem;
    }
    
    .btn-text:hover {
        text-decoration: underline;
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
    
    .card-actions {
        display: flex;
        gap: 0.5rem;
    }
    
    .card-body {
        padding: 1.5rem;
    }
    
    /* Estadísticas */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .stat-card {
        background: var(--white);
        border-radius: var(--radius-lg);
        padding: 1.5rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        box-shadow: var(--shadow-sm);
        transition: var(--transition);
    }
    
    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow-md);
    }
    
    .stat-icon {
        width: 56px;
        height: 56px;
        border-radius: var(--radius-md);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        flex-shrink: 0;
    }
    
    .stat-icon-primary {
        background: rgba(74, 107, 255, 0.1);
        color: var(--primary);
    }
    
    .stat-icon-success {
        background: rgba(40, 167, 69, 0.1);
        color: var(--success);
    }
    
    .stat-icon-info {
        background: rgba(23, 162, 184, 0.1);
        color: var(--info);
    }
    
    .stat-icon-warning {
        background: rgba(255, 193, 7, 0.1);
        color: var(--warning);
    }
    
    .stat-info h3 {
        font-size: 1.75rem;
        font-weight: 700;
        color: var(--dark);
        line-height: 1;
        margin-bottom: 0.25rem;
    }
    
    .stat-info p {
        font-size: 0.9rem;
        color: var(--gray);
        margin-bottom: 0.5rem;
    }
    
    .stat-trend {
        font-size: 0.8rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
    }
    
    .trend-up {
        color: var(--success);
    }
    
    .trend-down {
        color: var(--danger);
    }
    
    /* Próximas clases */
    .classes-grid {
        display: grid;
        gap: 1rem;
    }
    
    .class-card {
        display: flex;
        align-items: center;
        background: var(--white);
        border-radius: var(--radius-md);
        padding: 1rem;
        transition: var(--transition);
        border: 1px solid var(--gray-light);
    }
    
    .class-card:hover {
        border-color: var(--primary-light);
        box-shadow: var(--shadow-sm);
    }
    
    .class-time {
        text-align: center;
        padding: 0 1rem;
        border-right: 1px solid var(--gray-light);
        min-width: 90px;
    }
    
    .class-time .time {
        display: block;
        font-weight: 600;
        color: var(--dark);
        font-size: 1rem;
    }
    
    .class-time .day {
        display: block;
        font-size: 0.8rem;
        color: var(--gray);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .class-info {
        flex: 1;
        padding: 0 1.5rem;
    }
    
    .class-info h3 {
        font-size: 1.1rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: var(--dark);
    }
    
    .class-info p {
        font-size: 0.9rem;
        color: var(--gray);
        margin-bottom: 0.25rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .class-info p i {
        width: 16px;
        color: var(--primary);
    }
    
    .class-actions {
        display: flex;
        gap: 0.5rem;
    }
    
    /* Grid de dashboard */
    .dashboard-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
        margin-bottom: 1.5rem;
    }
    
    @media (max-width: 1200px) {
        .dashboard-grid {
            grid-template-columns: 1fr;
        }
    }
    
    /* Logros */
    .achievements-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 1rem;
    }
    
    .achievement-card {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem;
        background: var(--white);
        border-radius: var(--radius-md);
        border: 1px solid var(--gray-light);
        transition: var(--transition);
    }
    
    .achievement-card:hover {
        border-color: var(--primary-light);
        box-shadow: var(--shadow-sm);
    }
    
    .achievement-icon {
        width: 48px;
        height: 48px;
        border-radius: var(--radius-md);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
    }
    
    .achievement-icon-primary-red {
        background: rgba(229, 62, 62, 0.1);
        color: #e53e3e;
    }
    
    .achievement-icon-success {
        background: rgba(40, 167, 69, 0.1);
        color: var(--success);
    }
    
    .achievement-icon-info {
        background: rgba(23, 162, 184, 0.1);
        color: var(--info);
    }
    
    .achievement-icon-warning {
        background: rgba(255, 193, 7, 0.1);
        color: var(--warning);
    }
    
    .achievement-icon-danger {
        background: rgba(220, 53, 69, 0.1);
        color: var(--danger);
    }
    
    .achievement-info h3 {
        font-size: 1rem;
        font-weight: 600;
        margin-bottom: 0.25rem;
        color: var(--dark);
    }
    
    .achievement-info p {
        font-size: 0.85rem;
        color: var(--gray);
        margin-bottom: 0.25rem;
    }
    
    .achievement-date {
        font-size: 0.75rem;
        color: var(--gray);
    }
    
    /* Gráfico */
    .chart-container {
        position: relative;
        height: 300px;
        width: 100%;
    }
    
    .chart-legend {
        display: flex;
        justify-content: center;
        gap: 1.5rem;
        margin-top: 1rem;
    }
    
    .legend-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.85rem;
        color: var(--gray);
    }
    
    .legend-color {
        width: 12px;
        height: 12px;
        border-radius: 2px;
    }
    
    /* Recomendaciones */
    .recommendations-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 1.5rem;
    }
    
    .recommendation-card {
        display: flex;
        gap: 1.25rem;
        padding: 1.5rem;
        background: var(--white);
        border-radius: var(--radius-lg);
        border: 1px solid var(--gray-light);
        transition: var(--transition);
    }
    
    .recommendation-card:hover {
        border-color: var(--primary-light);
        box-shadow: var(--shadow-sm);
    }
    
    .recommendation-icon {
        width: 48px;
        height: 48px;
        border-radius: var(--radius-md);
        background: var(--primary-light);
        color: var(--primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
    }
    
    .recommendation-content h3 {
        font-size: 1.1rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: var(--dark);
    }
    
    .recommendation-content p {
        font-size: 0.9rem;
        color: var(--gray);
        margin-bottom: 1rem;
    }
    
    /* Notificaciones dropdown */
    .notifications-dropdown {
        position: fixed;
        top: 80px;
        right: 1.5rem;
        width: 360px;
        max-height: 80vh;
        background: var(--white);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        z-index: 1000;
        overflow: hidden;
        display: none;
        flex-direction: column;
    }
    
    .notifications-dropdown[aria-hidden="false"] {
        display: flex;
    }
    
    .notifications-header {
        padding: 1rem 1.5rem;
        border-bottom: 1px solid var(--gray-light);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .notifications-header h3 {
        font-size: 1.1rem;
        font-weight: 600;
        color: var(--dark);
    }
    
    .notifications-list {
        flex: 1;
        overflow-y: auto;
    }
    
    .notification-item {
        padding: 1rem 1.5rem;
        border-bottom: 1px solid var(--gray-light);
        display: flex;
        gap: 1rem;
        transition: var(--transition);
    }
    
    .notification-item:hover {
        background: var(--light);
    }
    
    .notification-item.unread {
        background: rgba(74, 107, 255, 0.05);
    }
    
    .notification-icon {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: var(--primary-light);
        color: var(--primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }
    
    .notification-content {
        flex: 1;
    }
    
    .notification-content p {
        font-size: 0.9rem;
        color: var(--dark);
        margin-bottom: 0.25rem;
    }
    
    .notification-time {
        font-size: 0.75rem;
        color: var(--gray);
    }
    
    .notifications-footer {
        padding: 1rem 1.5rem;
        border-top: 1px solid var(--gray-light);
        text-align: center;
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
        .stats-grid {
            grid-template-columns: 1fr 1fr;
        }
        
        .class-card {
            flex-direction: column;
            text-align: center;
        }
        
        .class-time {
            border-right: none;
            border-bottom: 1px solid var(--gray-light);
            padding-bottom: 0.5rem;
            margin-bottom: 0.5rem;
            width: 100%;
        }
        
        .class-info {
            padding: 0.5rem 0;
        }
        
        .notifications-dropdown {
            width: 280px;
            right: 0.5rem;
        }
    }
    
    @media (max-width: 576px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .achievements-grid {
            grid-template-columns: 1fr;
        }
    }
    </style>
</head>
<body class="dashboard-layout">
    <div class="dashboard-container">
        <!-- Sidebar mejorado -->
        <aside class="sidebar" aria-label="Menú principal">
            <div class="sidebar-header">
                <div class="profile">
                    <img src="../assets/img/ney.jfif" alt="Foto de perfil de <?php echo htmlspecialchars($_SESSION['user_name']); ?>" class="profile-img" width="80" height="80">
                    <div class="profile-info">
                        <h3 class="profile-name"><?php echo htmlspecialchars($_SESSION['user_name'] . ' ' . $_SESSION['user_lastname']); ?></h3>
                        <p class="profile-role">Miembro desde <?php echo date('M Y'); ?></p>
                        <div class="profile-progress">
                            <div class="progress-bar" style="width: <?php echo $userStats['attendance']; ?>%"></div>
                            <span>Asistencia: <?php echo $userStats['attendance']; ?>%</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li class="active">
                        <a href="dashboard.php" aria-current="page">
                            <i class="fas fa-tachometer-alt" aria-hidden="true"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="perfil.php">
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
                    <h1><i class="fas fa-tachometer-alt" aria-hidden="true"></i> Mi Dashboard</h1>
                    <p class="welcome-message">Bienvenido de nuevo, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
                </div>
                <div class="header-actions">
                    </button>
                    <div class="quick-access">
                        <button class="btn-primary" onclick="window.location.href='calendario.php'">
                            <i class="fas fa-plus" aria-hidden="true"></i> Nueva Reserva
                        </button>
                    </div>
                </div>
            </header>
            
            <div class="content">
                <!-- Estadísticas rápidas mejoradas -->
                <section class="stats-grid" aria-label="Estadísticas rápidas">
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-primary">
                            <i class="fas fa-dumbbell" aria-hidden="true"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $userStats['sessions']; ?></h3>
                            <p>Sesiones este mes</p>
                            <div class="stat-trend trend-up">
                                <i class="fas fa-arrow-up" aria-hidden="true"></i> 15%
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-success">
                            <i class="fas fa-fire" aria-hidden="true"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $userStats['attendance']; ?>%</h3>
                            <p>Asistencia</p>
                            <div class="stat-trend trend-up">
                                <i class="fas fa-arrow-up" aria-hidden="true"></i> 5%
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-info">
                            <i class="fas fa-calendar-check" aria-hidden="true"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $userStats['upcoming_classes']; ?></h3>
                            <p>Próximas clases</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-<?php echo $userStats['active_membership'] ? 'success' : 'warning'; ?>">
                            <i class="fas fa-id-card" aria-hidden="true"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $userStats['active_membership'] ? 'Activa' : 'Inactiva'; ?></h3>
                            <p>Membresía</p>
                            <?php if ($userStats['active_membership']): ?>
                            <div class="stat-trend trend-up">
                                <i class="fas fa-check" aria-hidden="true"></i> Vigente
                            </div>
                            <?php else: ?>
                            <div class="stat-trend trend-down">
                                <i class="fas fa-exclamation" aria-hidden="true"></i> Renovar
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-warning">
                            <i class="fas fa-medal" aria-hidden="true"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $userStats['achievements']; ?></h3>
                            <p>Logros</p>
                            <div class="stat-trend trend-up">
                                <i class="fas fa-arrow-up" aria-hidden="true"></i> 2 nuevos
                            </div>
                        </div>
                    </div>
                </section>
                
                <!-- Próximas clases con mejor diseño -->
                <section class="dashboard-section" aria-labelledby="upcoming-classes-title">
                    <div class="card">
                        <div class="card-header">
                            <h2 id="upcoming-classes-title"><i class="fas fa-calendar-day" aria-hidden="true"></i> Mis Próximas Clases</h2>
                            <a href="calendario.php" class="btn-link">Ver Calendario Completo <i class="fas fa-chevron-right" aria-hidden="true"></i></a>
                        </div>
                        <div class="card-body">
                            <div class="classes-grid">
                                <?php if (!empty($upcomingClasses)): ?>
                                    <?php foreach ($upcomingClasses as $class): ?>
                                    <div class="class-card">
                                        <div class="class-time">
                                            <span class="time"><?php echo htmlspecialchars($class['time']); ?></span>
                                            <span class="day"><?php echo htmlspecialchars($class['day']); ?></span>
                                        </div>
                                        <div class="class-info">
                                            <h3><?php echo htmlspecialchars($class['title']); ?></h3>
                                            <p><i class="fas fa-user-shield" aria-hidden="true"></i> Entrenador: <?php echo htmlspecialchars($class['trainer']); ?></p>
                                            <p><i class="fas fa-map-marker-alt" aria-hidden="true"></i> <?php echo htmlspecialchars($class['location']); ?></p>
                                        </div>
                                        <div class="class-actions">
                                            <button class="btn-icon" aria-label="Más información">
                                                <i class="fas fa-info-circle" aria-hidden="true"></i>
                                            </button>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="reserva_id" value="<?php echo $class['reserva_id']; ?>">
                                                <button type="submit" name="cancelar_reserva" class="btn-icon btn-danger" 
                                                        aria-label="Cancelar clase" 
                                                        onclick="return confirm('¿Estás seguro de que quieres cancelar esta clase?')">
                                                    <i class="fas fa-times" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="no-classes" style="text-align: center; padding: 2rem; color: var(--gray);">
                                        <i class="fas fa-calendar-times" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                                        <h3>No tienes clases programadas</h3>
                                        <p>Reserva tu primera clase para comenzar tu entrenamiento</p>
                                        <button class="btn-primary" onclick="window.location.href='calendario.php'" style="margin-top: 1rem;">
                                            <i class="fas fa-plus" aria-hidden="true"></i> Reservar Clase
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </section>
                
                <!-- Mi progreso y logros en grid mejorado -->
                <section class="dashboard-grid" aria-label="Progreso y logros">
                    <div class="grid-col">
                        <div class="card">
                            <div class="card-header">
                                <h2><i class="fas fa-chart-line" aria-hidden="true"></i> Mi Progreso Físico</h2>
                                <div class="card-actions">
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="progressChart" aria-label="Gráfico de progreso físico" role="img"></canvas>
                                </div>
                                <div class="chart-legend">
                                    <div class="legend-item">
                                        <span class="legend-color" style="background-color: rgba(229, 62, 62, 0.7);"></span>
                                        <span>Peso (kg)</span>
                                    </div>
                                    <div class="legend-item">
                                        <span class="legend-color" style="background-color: rgba(26, 32, 44, 0.7);"></span>
                                        <span>Grasa Corporal (%)</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="grid-col">
                        <div class="card">
                            <div class="card-header">
                                <h2><i class="fas fa-trophy" aria-hidden="true"></i> Mis Logros</h2>
                                <a href="#" class="btn-link">Ver todos <i class="fas fa-chevron-right" aria-hidden="true"></i></a>
                            </div>
                            <div class="card-body">
                                <div class="achievements-grid">
                                    <?php foreach ($achievements as $achievement): ?>
                                    <div class="achievement-card">
                                        <div class="achievement-icon achievement-icon-<?php echo $achievement['color']; ?>">
                                            <i class="fas fa-<?php echo $achievement['icon']; ?>" aria-hidden="true"></i>
                                        </div>
                                        <div class="achievement-info">
                                            <h3><?php echo htmlspecialchars($achievement['title']); ?></h3>
                                            <p><?php echo htmlspecialchars($achievement['description']); ?></p>
                                            <span class="achievement-date">Obtenido: <?php echo date('d M Y'); ?></span>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                
                <!-- Recomendaciones personalizadas -->
                <section class="dashboard-section" aria-labelledby="recommendations-title">
                    <div class="card">
                        <div class="card-header">
                            <h2 id="recommendations-title"><i class="fas fa-lightbulb" aria-hidden="true"></i> Recomendaciones Para Ti</h2>
                        </div>
                        <div class="card-body">
                            <div class="recommendations-grid">
                                <div class="recommendation-card">
                                    <div class="recommendation-icon">
                                        <i class="fas fa-heartbeat" aria-hidden="true"></i>
                                    </div>
                                    <div class="recommendation-content">
                                        <h3>Clase de Yoga</h3>
                                        <p>Basado en tu actividad reciente, te recomendamos probar nuestra clase de Yoga los miércoles a las 7 PM.</p>
                                        
                                    </div>
                                </div>
                                <div class="recommendation-card">
                                    <div class="recommendation-icon">
                                        <i class="fas fa-utensils" aria-hidden="true"></i>
                                    </div>
                                    <div class="recommendation-content">
                                        <h3>Plan Nutricional</h3>
                                        <p>Consulta con nuestro nutricionista para optimizar tus resultados con un plan personalizado.</p>
                                        
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- Notificaciones dropdown (oculto por defecto) -->
    <div class="notifications-dropdown" aria-hidden="true">
        <div class="notifications-header">
            <h3>Notificaciones</h3>
            <button class="btn-icon" aria-label="Cerrar notificaciones">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
        </div>
        <div class="notifications-list">
            <div class="notification-item unread">
                <div class="notification-icon">
                    <i class="fas fa-calendar-check" aria-hidden="true"></i>
                </div>
                <div class="notification-content">
                    <p>Tu clase de Crossfit ha sido confirmada para mañana a las 10 AM</p>
                    <span class="notification-time">Hace 2 horas</span>
                </div>
            </div>
            <div class="notification-item">
                <div class="notification-icon">
                    <i class="fas fa-trophy" aria-hidden="true"></i>
                </div>
                <div class="notification-content">
                    <p>¡Nuevo logro desbloqueado! Has completado 10 sesiones este mes</p>
                    <span class="notification-time">Ayer</span>
                </div>
            </div>
        </div>
        <div class="notifications-footer">
            <a href="#" class="btn-text">Ver todas las notificaciones</a>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    // Gráfico de progreso
    document.addEventListener('DOMContentLoaded', function() {
        const progressCtx = document.getElementById('progressChart').getContext('2d');
        const progressChart = new Chart(progressCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chart_labels); ?>,
                datasets: [
                    {
                        label: 'Peso (kg)',
                        data: <?php echo json_encode($chart_peso); ?>,
                        backgroundColor: 'rgba(229, 62, 62, 0.1)',
                        borderColor: 'rgba(229, 62, 62, 1)',
                        borderWidth: 2,
                        tension: 0.3,
                        yAxisID: 'y',
                        pointBackgroundColor: 'rgba(229, 62, 62, 1)',
                        pointRadius: 4,
                        pointHoverRadius: 6
                    },
                    {
                        label: 'Grasa Corporal (%)',
                        data: <?php echo json_encode($chart_grasa); ?>,
                        backgroundColor: 'rgba(26, 32, 44, 0.1)',
                        borderColor: 'rgba(26, 32, 44, 1)',
                        borderWidth: 2,
                        tension: 0.3,
                        yAxisID: 'y1',
                        pointBackgroundColor: 'rgba(26, 32, 44, 1)',
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 20
                        }
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        backgroundColor: 'rgba(0,0,0,0.8)',
                        titleFont: { size: 14, weight: 'bold' },
                        bodyFont: { size: 12 },
                        padding: 12,
                        cornerRadius: 4
                    }
                },
                interaction: {
                    mode: 'nearest',
                    axis: 'x',
                    intersect: false
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Peso (kg)',
                            font: { weight: 'bold' }
                        },
                        grid: {
                            drawOnChartArea: true
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Grasa Corporal (%)',
                            font: { weight: 'bold' }
                        },
                        grid: {
                            drawOnChartArea: false
                        }
                    }
                }
            }
        });

        // Interacción de notificaciones
        const notificationBtn = document.querySelector('.btn-notification');
        const notificationsDropdown = document.querySelector('.notifications-dropdown');
        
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
    });
    </script>
</body>
</html>