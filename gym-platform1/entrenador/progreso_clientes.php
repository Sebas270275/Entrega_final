<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
requireRole('entrenador');

$error = '';
$success = '';

// Obtener ID del cliente si se especificó
$cliente_id = isset($_GET['cliente_id']) ? intval($_GET['cliente_id']) : 0;


    try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Intentar primero obtener clientes de sesiones_entrenamiento
    $stmt_clientes = $conn->prepare("SELECT DISTINCT u.id, CONCAT(u.nombre, ' ', u.apellidos) AS nombre_completo, u.foto_perfil
                                    FROM sesiones_entrenamiento s
                                    JOIN usuarios u ON s.usuario_id = u.id
                                    WHERE s.entrenador_id = :entrenador_id
                                    ORDER BY nombre_completo");
    
    $stmt_clientes->bindParam(':entrenador_id', $_SESSION['user_id']);
    $stmt_clientes->execute();
    $clientes = $stmt_clientes->fetchAll(PDO::FETCH_ASSOC);
    
    // Si no hay resultados, intentar con entrenador_clientes
    if (empty($clientes)) {
        $stmt_clientes = $conn->prepare("SELECT u.id, CONCAT(u.nombre, ' ', u.apellidos) AS nombre_completo, u.foto_perfil
                                       FROM entrenador_clientes ec
                                       JOIN usuarios u ON ec.usuario_id = u.id
                                       WHERE ec.entrenador_id = :entrenador_id AND ec.estado = 'activo'
                                       ORDER BY nombre_completo");
        $stmt_clientes->bindParam(':entrenador_id', $_SESSION['user_id']);
        $stmt_clientes->execute();
        $clientes = $stmt_clientes->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Después de las dos consultas existentes...
if (empty($clientes)) {
    $stmt_clientes = $conn->prepare("SELECT id, CONCAT(nombre, ' ', apellidos) AS nombre_completo, foto_perfil 
                                   FROM usuarios 
                                   WHERE rol_id = 3 AND estado = 'activo'
                                   ORDER BY nombre_completo");
    $stmt_clientes->execute();
    $clientes = $stmt_clientes->fetchAll(PDO::FETCH_ASSOC);
}
    
    // Si se seleccionó un cliente, obtener su progreso
    $progreso = [];
    $cliente_actual = null;
    $grafico_peso = null;
    $grafico_grasa_musculo = null;
    
    if ($cliente_id > 0) {
        // Verificar que el cliente está asignado al entrenador
        $cliente_valido = false;
        foreach ($clientes as $cliente) {
            if ($cliente['id'] == $cliente_id) {
                $cliente_valido = true;
                $cliente_actual = $cliente;
                break;
            }
        }
        
        if ($cliente_valido) {
            // Obtener progreso del cliente
            $stmt_progreso = $conn->prepare("SELECT * FROM progreso_usuarios 
                                            WHERE usuario_id = :usuario_id 
                                            ORDER BY fecha DESC");
            $stmt_progreso->bindParam(':usuario_id', $cliente_id);
            $stmt_progreso->execute();
            $progreso = $stmt_progreso->fetchAll(PDO::FETCH_ASSOC);
            
            // Preparar datos para gráficos
            if (!empty($progreso)) {
                $grafico_peso = [
                    'labels' => [],
                    'data' => []
                ];
                
                $grafico_grasa_musculo = [
                    'labels' => [],
                    'grasa' => [],
                    'musculo' => []
                ];
                
                // Ordenar por fecha ascendente para gráficos
                $progreso_asc = array_reverse($progreso);
                
                foreach ($progreso_asc as $registro) {
                    $fecha = date('d/m/Y', strtotime($registro['fecha']));
                    $grafico_peso['labels'][] = $fecha;
                    $grafico_peso['data'][] = $registro['peso'];
                    
                    $grafico_grasa_musculo['labels'][] = $fecha;
                    $grafico_grasa_musculo['grasa'][] = $registro['grasa_corporal'];
                    $grafico_grasa_musculo['musculo'][] = $registro['musculo'];
                }
            }
            
            // Procesar nuevo registro de progreso
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agregar_progreso'])) {
                $fecha = trim($_POST['fecha']);
                $peso = floatval($_POST['peso']);
                $altura = floatval($_POST['altura']);
                $grasa_corporal = floatval($_POST['grasa_corporal']);
                $musculo = floatval($_POST['musculo']);
                $medidas = trim($_POST['medidas']);
                $notas = trim($_POST['notas']);
                
                $stmt = $conn->prepare("INSERT INTO progreso_usuarios (usuario_id, fecha, peso, altura, grasa_corporal, musculo, medidas, notas) VALUES (:usuario_id, :fecha, :peso, :altura, :grasa_corporal, :musculo, :medidas, :notas)");
                
                $stmt->bindParam(':usuario_id', $cliente_id);
                $stmt->bindParam(':fecha', $fecha);
                $stmt->bindParam(':peso', $peso);
                $stmt->bindParam(':altura', $altura);
                $stmt->bindParam(':grasa_corporal', $grasa_corporal);
                $stmt->bindParam(':musculo', $musculo);
                $stmt->bindParam(':medidas', $medidas);
                $stmt->bindParam(':notas', $notas);
                
                if ($stmt->execute()) {
                    $success = 'Registro de progreso agregado exitosamente.';
                    // Recargar la página para mostrar el nuevo registro
                    header("Location: progreso_clientes.php?cliente_id=$cliente_id");
                    exit();
                } else {
                    $error = 'Error al agregar el registro de progreso.';
                }
            }
        } else {
            $error = 'Cliente no válido o no asignado a ti.';
            $cliente_id = 0; // Resetear para mostrar lista de clientes
        }
    }
} catch (PDOException $e) {
    $error = 'Error de conexión: ' . $e->getMessage();
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progreso de Clientes | Gym Platform</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* ========== Variables y Configuración Global ========== */
        :root {
            --primary: #1a237e;
            --primary-light: #534bae;
            --primary-dark: #000051;
            --secondary: #ffab00;
            --secondary-light: #ffdd4b;
            --secondary-dark: #c67c00;
            --success: #00c853;
            --info: #00b8d4;
            --warning: #ff9100;
            --error: #d50000;
            --text-primary: #212121;
            --text-secondary: #757575;
            --bg-light: #f5f5f7;
            --bg-dark: #121212;
            --border-radius: 12px;
            --box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-light);
            color: var(--text-primary);
            line-height: 1.6;
            margin: 0;
            padding: 0;
        }
        
        /* ========== Layout Principal ========== */
        .dashboard-container {
            display: grid;
            grid-template-columns: 280px 1fr;
            min-height: 100vh;
        }
        
        /* ========== Sidebar ========== */
        .sidebar {
            background: linear-gradient(180deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 1.5rem 0;
            position: sticky;
            top: 0;
            height: 100vh;
            box-shadow: var(--box-shadow);
            z-index: 100;
            display: flex;
            flex-direction: column;
        }
        
        .profile {
            text-align: center;
            padding: 0 1.5rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .profile-img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 1rem;
            transition: var(--transition);
        }
        
        .profile-img:hover {
            transform: scale(1.05);
            border-color: var(--secondary);
        }
        
        .profile h3 {
            margin: 0.5rem 0 0.25rem;
            font-weight: 500;
        }
        
        .profile p {
            margin: 0;
            font-size: 0.875rem;
            color: rgba(255, 255, 255, 0.7);
        }
        
        .sidebar-nav {
            flex: 1;
            overflow-y: auto;
            padding: 0.5rem 0;
        }
        
        .sidebar-nav ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .sidebar-nav li {
            margin: 0.25rem 1.5rem;
            border-radius: var(--border-radius);
            overflow: hidden;
            transition: var(--transition);
        }
        
        .sidebar-nav li:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-nav li.active {
            background: var(--secondary);
        }
        
        .sidebar-nav li.active a {
            color: var(--primary-dark);
            font-weight: 500;
        }
        
        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            color: white;
            text-decoration: none;
            font-size: 0.9375rem;
        }
        
        .sidebar-nav i {
            width: 24px;
            text-align: center;
            margin-right: 1rem;
            font-size: 1.1rem;
        }
        
        /* ========== Contenido Principal ========== */
        .main-content {
            padding: 2rem;
            background-color: var(--bg-light);
            overflow-y: auto;
        }
        
        .main-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .main-header h1 {
            font-size: 1.75rem;
            font-weight: 600;
            color: var(--primary);
            display: flex;
            align-items: center;
            margin: 0;
        }
        
        .main-header i {
            margin-right: 0.75rem;
            color: var(--secondary-dark);
        }
        
        /* ========== Tarjetas de Estadísticas ========== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            display: flex;
            align-items: center;
            border-left: 4px solid var(--primary);
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }
        
        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-right: 1.5rem;
            flex-shrink: 0;
            background-color: rgba(26, 35, 126, 0.1);
            color: var(--primary);
        }
        
        .stat-info h3 {
            font-size: 1.75rem;
            font-weight: 700;
            margin: 0 0 0.25rem;
            color: var(--primary);
        }
        
        .stat-info p {
            color: var(--text-secondary);
            font-size: 0.875rem;
            margin: 0;
        }
        
        /* ========== Tarjetas Generales ========== */
        .card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            margin-bottom: 2rem;
            overflow: hidden;
            transition: var(--transition);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .card:hover {
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem 2rem;
            border-bottom: 2px solid var(--bg-light);
            background: linear-gradient(to bottom, #ffffff, #fafafa);
        }
        
        .card-header h2 {
            font-size: 1.375rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            margin: 0;
            color: var(--primary);
        }
        
        .card-header h3 {
            font-size: 1.125rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            margin: 0;
            color: var(--primary);
        }
        
        .card-header i {
            margin-right: 0.75rem;
            color: var(--secondary-dark);
            font-size: 1.25rem;
        }
        
        .btn-link {
            color: var(--primary);
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
        }
        
        .btn-link:hover {
            color: var(--primary-light);
            text-decoration: underline;
        }
        
        .btn-link i {
            margin-left: 0.5rem;
            font-size: 0.75rem;
        }
        
        .card-body {
            padding: 2rem;
        }
        
        .card-body p {
            color: var(--text-secondary);
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }
        
        /* ========== Tablas ========== */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border-radius: 8px;
        }
        
        .table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            min-width: 600px;
        }
        
        .table th {
            text-align: left;
            padding: 1rem 1.25rem;
            background: linear-gradient(to bottom, #f8f9fa, #f0f1f3);
            color: var(--primary);
            font-weight: 600;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--secondary);
        }
        
        .table th:first-child {
            border-top-left-radius: 8px;
        }
        
        .table th:last-child {
            border-top-right-radius: 8px;
        }
        
        .table td {
            padding: 1.25rem 1.25rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            vertical-align: middle;
            color: var(--text-primary);
        }
        
        .table tbody tr {
            transition: var(--transition);
        }
        
        .table tbody tr:hover {
            background-color: rgba(26, 35, 126, 0.02);
        }
        
        .table tr:last-child td {
            border-bottom: none;
        }
        
        .table tr:last-child td:first-child {
            border-bottom-left-radius: 8px;
        }
        
        .table tr:last-child td:last-child {
            border-bottom-right-radius: 8px;
        }
        
        /* ========== Badges ========== */
        .badge {
            display: inline-block;
            padding: 0.35rem 0.75rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .badge-success {
            background-color: rgba(0, 200, 83, 0.1);
            color: var(--success);
        }
        
        .badge-warning {
            background-color: rgba(255, 145, 0, 0.1);
            color: var(--warning);
        }
        
        /* ========== Botones ========== */
        .btn-icon {
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
            transition: var(--transition);
            margin-right: 0.5rem;
            font-size: 1rem;
            padding: 0.5rem;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-icon:hover {
            background-color: rgba(0, 0, 0, 0.05);
            color: var(--primary);
        }
        
        /* ========== Progreso de Clientes ========== */
        .progress-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .progress-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            border-top: 3px solid var(--primary);
        }
        
        .progress-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }
        
        .progress-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .progress-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 1rem;
            border: 2px solid rgba(0, 0, 0, 0.05);
        }
        
        .progress-header h4 {
            font-weight: 600;
            margin: 0 0 0.25rem;
        }
        
        .progress-header p {
            color: var(--text-secondary);
            font-size: 0.875rem;
            margin: 0;
        }
        
        .progress-bar-container {
            margin-top: 1rem;
        }
        
        .progress-bar {
            height: 8px;
            border-radius: 4px;
            margin-bottom: 0.5rem;
            position: relative;
            overflow: hidden;
            background-color: rgba(0, 0, 0, 0.05);
        }
        
        .progress-bar-fill {
            height: 100%;
            border-radius: 4px;
            width: 0;
            transition: width 1.5s cubic-bezier(0.65, 0, 0.35, 1);
        }
        
        .progress-percentage {
            font-size: 0.875rem;
            color: var(--text-secondary);
            text-align: right;
        }
        
        /* ========== Formularios ========== */
        .form-row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -0.75rem;
        }
        
        .form-group {
            flex: 1 0 0;
            padding: 0 0.75rem;
            margin-bottom: 1rem;
            min-width: 200px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-primary);
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid rgba(0, 0, 0, 0.1);
            border-radius: var(--border-radius);
            font-family: 'Poppins', sans-serif;
            transition: var(--transition);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(26, 35, 126, 0.1);
        }
        
        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }
        
        /* ========== Alertas ========== */
        .alert {
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
        }
        
        .alert i {
            margin-right: 0.75rem;
            font-size: 1.25rem;
        }
        
        .alert-success {
            background-color: rgba(0, 200, 83, 0.1);
            color: var(--success);
            border-left: 4px solid var(--success);
        }
        
        .alert-error {
            background-color: rgba(213, 0, 0, 0.1);
            color: var(--error);
            border-left: 4px solid var(--error);
        }
        
        /* ========== Botones ========== */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.875rem 1.75rem;
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            text-decoration: none;
            font-size: 0.9375rem;
            letter-spacing: 0.3px;
        }
        
        .btn i {
            margin-right: 0.625rem;
            font-size: 1rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(26, 35, 126, 0.2);
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary) 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(26, 35, 126, 0.3);
        }
        
        .btn-primary:active {
            transform: translateY(0);
        }
        
        .btn-outline {
            background-color: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
        }
        
        .btn-outline:hover {
            background-color: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .btn-sm {
            padding: 0.625rem 1.25rem;
            font-size: 0.875rem;
        }
        
        /* ========== Grid de Clientes ========== */
        .clients-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .client-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            border: 1px solid rgba(0, 0, 0, 0.05);
            position: relative;
            overflow: hidden;
        }
        
        .client-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--secondary), var(--secondary-light));
        }
        
        .client-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.15);
            border-color: var(--secondary);
        }
        
        .user-info {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 100%;
        }
        
        .user-info h3 {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--primary);
            margin: 0.75rem 0 0.5rem;
        }
        
        .user-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--bg-light);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: var(--transition);
        }
        
        .client-card:hover .user-avatar {
            transform: scale(1.05);
            border-color: var(--secondary);
        }
        
        .avatar-placeholder {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 2.5rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: var(--transition);
        }
        
        .client-card:hover .avatar-placeholder {
            transform: scale(1.05);
        }
        
        .client-card .btn {
            margin-top: 1.25rem;
            width: 100%;
            padding: 0.875rem 1.5rem;
            font-weight: 600;
        }
        
        /* ========== Gráficos ========== */
        .chart-container {
            position: relative;
            height: 350px;
            width: 100%;
            padding: 1rem 0;
        }
        
        .row {
            display: flex;
            flex-wrap: wrap;
            margin: -0.75rem;
        }
        
        .col-md-6 {
            flex: 1 0 0;
            min-width: 300px;
            padding: 0.75rem;
        }
        
        /* ========== Estado Vacío ========== */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: rgba(26, 35, 126, 0.2);
            margin-bottom: 1.5rem;
            display: block;
        }
        
        .empty-state h3 {
            font-size: 1.5rem;
            color: var(--primary);
            margin-bottom: 0.75rem;
            font-weight: 600;
        }
        
        .empty-state p {
            color: var(--text-secondary);
            font-size: 1rem;
            margin-bottom: 2rem;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* ========== Responsive ========== */
        @media (max-width: 992px) {
            .dashboard-container {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                position: fixed;
                width: 100%;
                height: auto;
                bottom: 0;
                top: auto;
                padding: 0.5rem 0;
                z-index: 100;
            }
            
            .profile {
                display: none;
            }
            
            .sidebar-nav ul {
                display: flex;
                padding: 0;
                justify-content: space-around;
            }
            
            .sidebar-nav li {
                margin: 0;
                flex: 1;
                text-align: center;
            }
            
            .sidebar-nav a {
                flex-direction: column;
                padding: 0.5rem;
                font-size: 0.75rem;
            }
            
            .sidebar-nav i {
                margin-right: 0;
                margin-bottom: 0.25rem;
                font-size: 1rem;
            }
            
            .main-content {
                padding: 1.5rem;
                padding-bottom: 80px;
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            
            .progress-grid {
                grid-template-columns: 1fr;
            }
            
            .form-group {
                flex: 1 0 100%;
            }
        }
        
        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .main-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .header-actions {
                margin-top: 1rem;
                width: 100%;
            }
            
            .card-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .card-header h2 {
                margin-bottom: 0.5rem;
            }
            
            .clients-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="profile">
                <img src="../assets/img/entrenador.jfif<?php echo htmlspecialchars($_SESSION['user_photo'] ?? 'default-profile.jpg'); ?>" alt="Foto de perfil" class="profile-img">
                <h3><?php echo htmlspecialchars($_SESSION['user_name'] . ' ' . $_SESSION['user_lastname']); ?></h3>
                <p>Entrenador Certificado</p>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li>
                        <a href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>

                    <li>
                        <a href="sesiones.php">
                            <i class="fas fa-calendar-check"></i>
                            <span>Sesiones</span>
                        </a>
                    </li>
                    <li>
                        <a href="contenidos.php">
                            <i class="fas fa-dumbbell"></i>
                            <span>Contenidos</span>
                        </a>
                    </li>
                    <li class="active">
                        <a href="progreso_clientes.php">
                            <i class="fas fa-chart-line"></i>
                            <span>Progreso Clientes</span>
                        </a>
                    </li>
                    <li>
                        <a href="../auth/logout.php">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Cerrar Sesión</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
        
        <div class="main-content">
            <header class="main-header">
                <h1><i class="fas fa-chart-line"></i> Progreso de Clientes</h1>
            </header>
            
            <div class="content">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($cliente_id === 0): ?>
                    <div class="card">
                        <div class="card-header">
                            <h2><i class="fas fa-users"></i> Selecciona un Cliente</h2>
                        </div>
                        <div class="card-body">
                            <p>Elige un cliente de la lista para ver y gestionar su progreso:</p>
                            
                            <div class="clients-grid">
                                <?php foreach ($clientes as $cliente): ?>
                                    <div class="client-card">
                                        <div class="user-info">
                                            <?php if ($cliente['foto_perfil']): ?>
                                                <img src="../../assets/img/profiles/<?php echo htmlspecialchars($cliente['foto_perfil']); ?>" alt="Foto cliente" class="user-avatar">
                                            <?php else: ?>
                                                <div class="avatar-placeholder">
                                                    <?php echo substr(explode(' ', $cliente['nombre_completo'])[0], 0, 1); ?>
                                                </div>
                                            <?php endif; ?>
                                            <h3><?php echo htmlspecialchars($cliente['nombre_completo']); ?></h3>
                                        </div>
                                        <a href="progreso_clientes.php?cliente_id=<?php echo $cliente['id']; ?>" class="btn btn-primary btn-sm">
                                            <i class="fas fa-chart-line"></i> Ver Progreso
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                            <h2>
                                <div class="user-info" style="display: flex; align-items: center;">
                                    <?php if ($cliente_actual['foto_perfil']): ?>
                                        <img src="../../assets/img/profiles/<?php echo htmlspecialchars($cliente_actual['foto_perfil']); ?>" alt="Foto cliente" class="user-avatar" style="width: 40px; height: 40px; margin-right: 10px;">
                                    <?php else: ?>
                                        <div class="avatar-placeholder" style="width: 40px; height: 40px; font-size: 16px; margin-right: 10px;">
                                            <?php echo substr(explode(' ', $cliente_actual['nombre_completo'])[0], 0, 1); ?>
                                        </div>
                                    <?php endif; ?>
                                    <span>Progreso de <?php echo htmlspecialchars($cliente_actual['nombre_completo']); ?></span>
                                </div>
                            </h2>
                            <a href="progreso_clientes.php" class="btn btn-outline">
                                <i class="fas fa-arrow-left"></i> Volver
                            </a>
                        </div>
                        
                        <div class="card-body">
                            <?php if (empty($progreso)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-chart-pie" style="font-size: 3rem; color: var(--text-secondary); margin-bottom: 1rem;"></i>
                                    <h3>No hay registros de progreso</h3>
                                    <p>Este cliente aún no tiene registros de progreso. Agrega el primero ahora.</p>
                                    <button class="btn btn-primary" id="mostrarFormularioBtn">
                                        <i class="fas fa-plus"></i> Agregar Primer Registro
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="row" style="display: flex; flex-wrap: wrap; margin: -0.75rem;">
                                    <div class="col-md-6" style="flex: 1 0 0; min-width: 300px; padding: 0.75rem;">
                                        <div class="card">
                                            <div class="card-header">
                                                <h3><i class="fas fa-weight"></i> Evolución de Peso</h3>
                                            </div>
                                            <div class="card-body">
                                                <div class="chart-container">
                                                    <canvas id="pesoChart"></canvas>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6" style="flex: 1 0 0; min-width: 300px; padding: 0.75rem;">
                                        <div class="card">
                                            <div class="card-header">
                                                <h3><i class="fas fa-percentage"></i> Grasa Corporal vs Músculo</h3>
                                            </div>
                                            <div class="card-body">
                                                <div class="chart-container">
                                                    <canvas id="grasaMusculoChart"></canvas>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="card" style="margin-top: 1.5rem;">
                                    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                                        <h3><i class="fas fa-history"></i> Historial de Mediciones</h3>
                                        <button class="btn btn-primary" id="mostrarFormularioBtn">
                                            <i class="fas fa-plus"></i> Nueva Medición
                                        </button>
                                    </div>
                                    
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table">
                                                <thead>
                                                    <tr>
                                                        <th>Fecha</th>
                                                        <th>Peso (kg)</th>
                                                        <th>Altura (cm)</th>
                                                        <th>Grasa (%)</th>
                                                        <th>Músculo (%)</th>
                                                        <th>Notas</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($progreso as $registro): ?>
                                                        <tr>
                                                            <td><?php echo date('d/m/Y', strtotime($registro['fecha'])); ?></td>
                                                            <td><?php echo $registro['peso'] ?? 'N/A'; ?></td>
                                                            <td><?php echo $registro['altura'] ?? 'N/A'; ?></td>
                                                            <td><?php echo $registro['grasa_corporal'] ?? 'N/A'; ?></td>
                                                            <td><?php echo $registro['musculo'] ?? 'N/A'; ?></td>
                                                            <td><?php echo htmlspecialchars(substr($registro['notas'] ?? '', 0, 30)); ?><?php echo strlen($registro['notas'] ?? '') > 30 ? '...' : ''; ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="card" id="formularioProgreso" style="display: none; margin-top: 1.5rem;">
                                <div class="card-header">
                                    <h3><i class="fas fa-plus-circle"></i> Agregar Nuevo Registro</h3>
                                </div>
                                <div class="card-body">
                                    <form action="" method="POST">
                                        <div class="form-row">
                                            <div class="form-group">
                                                <label class="form-label" for="fecha">Fecha</label>
                                                <input type="date" id="fecha" name="fecha" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                                            </div>
                                            
                                            <div class="form-group">
                                                <label class="form-label" for="peso">Peso (kg)</label>
                                                <input type="number" id="peso" name="peso" class="form-control" step="0.1" required>
                                            </div>
                                            
                                            <div class="form-group">
                                                <label class="form-label" for="altura">Altura (cm)</label>
                                                <input type="number" id="altura" name="altura" class="form-control" step="0.1" value="<?php echo $progreso[0]['altura'] ?? ''; ?>">
                                            </div>
                                        </div>
                                        
                                        <div class="form-row">
                                            <div class="form-group">
                                                <label class="form-label" for="grasa_corporal">Grasa Corporal (%)</label>
                                                <input type="number" id="grasa_corporal" name="grasa_corporal" class="form-control" step="0.1">
                                            </div>
                                            
                                            <div class="form-group">
                                                <label class="form-label" for="musculo">Músculo (%)</label>
                                                <input type="number" id="musculo" name="musculo" class="form-control" step="0.1">
                                            </div>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label class="form-label" for="medidas">Medidas Corporales</label>
                                            <textarea id="medidas" name="medidas" class="form-control" rows="2" placeholder="Ej: Brazo: 30cm, Cintura: 80cm..."></textarea>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label class="form-label" for="notas">Notas</label>
                                            <textarea id="notas" name="notas" class="form-control" rows="3"></textarea>
                                        </div>
                                        
                                        <div class="form-group">
                                            <button type="submit" name="agregar_progreso" class="btn btn-primary">
                                                <i class="fas fa-save"></i> Guardar Registro
                                            </button>
                                            <button type="button" id="cancelarFormularioBtn" class="btn btn-outline">
                                                <i class="fas fa-times"></i> Cancelar
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (!empty($progreso) && $grafico_peso && $grafico_grasa_musculo): ?>
                        <script>
                            // Gráfico de evolución de peso
                            var pesoCtx = document.getElementById('pesoChart').getContext('2d');
                            var pesoChart = new Chart(pesoCtx, {
                                type: 'line',
                                data: {
                                    labels: <?php echo json_encode($grafico_peso['labels']); ?>,
                                    datasets: [{
                                        label: 'Peso (kg)',
                                        data: <?php echo json_encode($grafico_peso['data']); ?>,
                                        borderColor: 'var(--primary)',
                                        backgroundColor: 'rgba(26, 35, 126, 0.1)',
                                        tension: 0.3,
                                        fill: true
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: {
                                        legend: {
                                            position: 'top',
                                        }
                                    },
                                    scales: {
                                        y: {
                                            beginAtZero: false
                                        }
                                    }
                                }
                            });
                            
                            // Gráfico de grasa vs músculo
                            var grasaMusculoCtx = document.getElementById('grasaMusculoChart').getContext('2d');
                            var grasaMusculoChart = new Chart(grasaMusculoCtx, {
                                type: 'bar',
                                data: {
                                    labels: <?php echo json_encode($grafico_grasa_musculo['labels']); ?>,
                                    datasets: [{
                                        label: 'Grasa Corporal (%)',
                                        data: <?php echo json_encode($grafico_grasa_musculo['grasa']); ?>,
                                        backgroundColor: 'rgba(245, 101, 101, 0.7)'
                                    }, {
                                        label: 'Músculo (%)',
                                        data: <?php echo json_encode($grafico_grasa_musculo['musculo']); ?>,
                                        backgroundColor: 'rgba(66, 153, 225, 0.7)'
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: {
                                        legend: {
                                            position: 'top',
                                        }
                                    },
                                    scales: {
                                        y: {
                                            beginAtZero: true,
                                            max: 100
                                        }
                                    }
                                }
                            });
                        </script>
                    <?php endif; ?>
                    
                    <script>
                        // Mostrar/ocultar formulario de nuevo registro
                        document.getElementById('mostrarFormularioBtn').addEventListener('click', function() {
                            document.getElementById('formularioProgreso').style.display = 'block';
                            window.scrollTo({
                                top: document.getElementById('formularioProgreso').offsetTop - 20,
                                behavior: 'smooth'
                            });
                        });
                        
                        document.getElementById('cancelarFormularioBtn').addEventListener('click', function() {
                            document.getElementById('formularioProgreso').style.display = 'none';
                        });
                    </script>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/script.js"></script>
</body>
</html>