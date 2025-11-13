<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
requireRole('entrenador');

$error = '';
$success = '';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Obtener contenidos creados por el entrenador
    $stmt = $conn->prepare("SELECT * FROM contenido_entrenamiento WHERE entrenador_id = :entrenador_id ORDER BY created_at DESC");
    $stmt->bindParam(':entrenador_id', $_SESSION['user_id']);
    $stmt->execute();
    
    $contenidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Procesar nuevo contenido
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_contenido'])) {
        $titulo = trim($_POST['titulo']);
        $descripcion = trim($_POST['descripcion']);
        $tipo = trim($_POST['tipo']);
        $contenido = trim($_POST['contenido']);
        $nivel = trim($_POST['nivel']);
        $objetivo = trim($_POST['objetivo']);
        $duracion_min = intval($_POST['duracion_min']);
        
        $stmt = $conn->prepare("INSERT INTO contenido_entrenamiento (entrenador_id, titulo, descripcion, tipo, contenido, nivel, objetivo, duracion_min) VALUES (:entrenador_id, :titulo, :descripcion, :tipo, :contenido, :nivel, :objetivo, :duracion_min)");
        
        $stmt->bindParam(':entrenador_id', $_SESSION['user_id']);
        $stmt->bindParam(':titulo', $titulo);
        $stmt->bindParam(':descripcion', $descripcion);
        $stmt->bindParam(':tipo', $tipo);
        $stmt->bindParam(':contenido', $contenido);
        $stmt->bindParam(':nivel', $nivel);
        $stmt->bindParam(':objetivo', $objetivo);
        $stmt->bindParam(':duracion_min', $duracion_min);
        
        if ($stmt->execute()) {
            header("Location: contenidos.php?success=1");
            exit;
        } else {
            $error = 'Error al crear el contenido.';
        }
    }
    
    // Procesar actualización de contenido
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_contenido'])) {
        $contenido_id = intval($_POST['contenido_id']);
        $titulo = trim($_POST['titulo']);
        $descripcion = trim($_POST['descripcion']);
        $tipo = trim($_POST['tipo']);
        $contenido_text = trim($_POST['contenido']);
        $nivel = trim($_POST['nivel']);
        $objetivo = trim($_POST['objetivo']);
        $duracion_min = intval($_POST['duracion_min']);
        
        // Verificar que el contenido pertenece al entrenador
        $stmt = $conn->prepare("SELECT id FROM contenido_entrenamiento WHERE id = :id AND entrenador_id = :entrenador_id");
        $stmt->bindParam(':id', $contenido_id);
        $stmt->bindParam(':entrenador_id', $_SESSION['user_id']);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $stmt = $conn->prepare("UPDATE contenido_entrenamiento SET titulo = :titulo, descripcion = :descripcion, tipo = :tipo, contenido = :contenido, nivel = :nivel, objetivo = :objetivo, duracion_min = :duracion_min WHERE id = :id");
            
            $stmt->bindParam(':id', $contenido_id);
            $stmt->bindParam(':titulo', $titulo);
            $stmt->bindParam(':descripcion', $descripcion);
            $stmt->bindParam(':tipo', $tipo);
            $stmt->bindParam(':contenido', $contenido_text);
            $stmt->bindParam(':nivel', $nivel);
            $stmt->bindParam(':objetivo', $objetivo);
            $stmt->bindParam(':duracion_min', $duracion_min);
            
            if ($stmt->execute()) {
                $success = 'Contenido actualizado exitosamente.';
                // Recargar contenidos
                $stmt = $conn->prepare("SELECT * FROM contenido_entrenamiento WHERE entrenador_id = :entrenador_id ORDER BY created_at DESC");
                $stmt->bindParam(':entrenador_id', $_SESSION['user_id']);
                $stmt->execute();
                $contenidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $error = 'Error al actualizar el contenido.';
            }
        } else {
            $error = 'No tienes permiso para editar este contenido.';
        }
    }
    
    // Procesar eliminación de contenido
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_contenido'])) {
        $contenido_id = intval($_POST['contenido_id']);
        
        // Verificar que el contenido pertenece al entrenador
        $stmt = $conn->prepare("SELECT id FROM contenido_entrenamiento WHERE id = :id AND entrenador_id = :entrenador_id");
        $stmt->bindParam(':id', $contenido_id);
        $stmt->bindParam(':entrenador_id', $_SESSION['user_id']);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $stmt = $conn->prepare("DELETE FROM contenido_entrenamiento WHERE id = :id");
            $stmt->bindParam(':id', $contenido_id);
            
            if ($stmt->execute()) {
                $success = 'Contenido eliminado exitosamente.';
                // Recargar contenidos
                $stmt = $conn->prepare("SELECT * FROM contenido_entrenamiento WHERE entrenador_id = :entrenador_id ORDER BY created_at DESC");
                $stmt->bindParam(':entrenador_id', $_SESSION['user_id']);
                $stmt->execute();
                $contenidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $error = 'Error al eliminar el contenido.';
            }
        } else {
            $error = 'No tienes permiso para eliminar este contenido.';
        }
    }
    
    if (isset($_GET['success'])) {
        $success = 'Contenido creado exitosamente.';
    }
} catch (PDOException $e) {
    $error = 'Error de conexión: ' . $e->getMessage();
}

// Tipos de contenido para el select
$tipos_contenido = [
    'rutina' => 'Rutina de Ejercicios',
    'video' => 'Video Tutorial',
    'articulo' => 'Artículo Educativo',
    'plan' => 'Plan de Entrenamiento'
];

// Niveles de dificultad
$niveles_dificultad = [
    'principiante' => 'Principiante',
    'intermedio' => 'Intermedio',
    'avanzado' => 'Avanzado'
];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Contenidos | PowerGym</title>
    
    <!-- Preload critical resources -->
    <link rel="preload" href="../assets/css/style.css" as="style">
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" as="style">
    
    <!-- Primary Meta Tags -->
    <meta name="theme-color" content="#1a237e">
    <meta name="description" content="Panel profesional de entrenadores PowerGym">
    
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="../assets/img/favicon.ico">
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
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
            --border-radius: 8px;
            --box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }
        
        /* ========== Estilos generales mejorados ========== */
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-light);
            color: var(--text-primary);
            line-height: 1.6;
        }
        
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* ========== Sidebar con color original del dashboard ========== */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            position: fixed;
            height: 100vh;
            z-index: 100;
        }
        
        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }
        
        .profile-img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 1rem;
            border: 3px solid rgba(255, 255, 255, 0.2);
        }
        
        .sidebar-header h3 {
            margin: 0.5rem 0 0.25rem;
            font-weight: 500;
            font-size: 1.1rem;
            color: white;
        }
        
        .sidebar-header p {
            margin: 0;
            font-size: 0.875rem;
            color: rgba(255, 255, 255, 0.7);
        }
        
        .sidebar-nav ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .sidebar-nav li {
            margin: 0.25rem 1rem;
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
            padding: 0.8rem 1rem;
            color: white;
            text-decoration: none;
            font-size: 0.9375rem;
        }
        
        .sidebar-nav a:hover {
            color: white;
        }
        
        .sidebar-nav i {
            width: 24px;
            text-align: center;
            margin-right: 1rem;
            font-size: 1.1rem;
        }
        
        /* ========== Main Content mejorado ========== */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
            background-color: var(--bg-light);
            min-height: 100vh;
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
            font-size: 1.8rem;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        
        .current-date {
            color: var(--text-secondary);
            font-size: 0.9rem;
            margin-right: 1.5rem;
        }
        
        /* ========== Cards mejoradas ========== */
        .card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 2rem;
            overflow: hidden;
        }
        
        .card-header {
            padding: 1.2rem 1.5rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: white;
        }
        
        .card-header h2 {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        /* ========== Form Styles ========== */
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.9rem;
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e1e5e9;
            border-radius: var(--border-radius);
            font-size: 0.9rem;
            transition: var(--transition);
            background: white;
            font-family: 'Poppins', sans-serif;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(26, 35, 126, 0.1);
        }
        
        .form-footer {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        /* ========== Botones mejorados ========== */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.65rem 1.25rem;
            border-radius: var(--border-radius);
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            font-size: 0.9rem;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(26, 35, 126, 0.2);
        }
        
        .btn-outline {
            background-color: transparent;
            border: 1px solid rgba(0, 0, 0, 0.1);
            color: var(--text-secondary);
        }
        
        .btn-outline:hover {
            background-color: rgba(0, 0, 0, 0.02);
            border-color: var(--primary-light);
            color: var(--primary);
        }
        
        .btn-icon {
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
            font-size: 1rem;
            padding: 0.5rem;
            border-radius: 50%;
            transition: var(--transition);
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-icon:hover {
            background-color: rgba(0, 0, 0, 0.05);
            color: var(--primary);
            transform: scale(1.1);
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
            color: var(--primary-dark);
            text-decoration: underline;
        }
        
        .btn-link i {
            margin-left: 0.5rem;
            font-size: 0.75rem;
        }
        
        /* ========== Tabla mejorada ========== */
        .table-responsive {
            overflow-x: auto;
            border-radius: var(--border-radius);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }
        
        .table th {
            background-color: var(--primary);
            color: white;
            padding: 1rem;
            text-align: left;
            font-weight: 500;
        }
        
        .table td {
            padding: 1rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            vertical-align: middle;
        }
        
        .table tr:last-child td {
            border-bottom: none;
        }
        
        .table tr:hover td {
            background-color: rgba(26, 35, 126, 0.03);
        }
        
        /* ========== Badges mejorados ========== */
        .badge {
            display: inline-block;
            padding: 0.35rem 0.65rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .badge-rutina {
            background-color: rgba(0, 200, 83, 0.1);
            color: var(--success);
        }
        
        .badge-video {
            background-color: rgba(213, 0, 0, 0.1);
            color: var(--error);
        }
        
        .badge-articulo {
            background-color: rgba(0, 184, 212, 0.1);
            color: var(--info);
        }
        
        .badge-plan {
            background-color: rgba(255, 145, 0, 0.1);
            color: var(--warning);
        }
        
        /* ========== Action Buttons ========== */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-view {
            background: rgba(0, 184, 212, 0.1);
            color: var(--info);
        }
        
        .btn-view:hover {
            background: var(--info);
            color: white;
        }
        
        .btn-edit {
            background: rgba(255, 145, 0, 0.1);
            color: var(--warning);
        }
        
        .btn-edit:hover {
            background: var(--warning);
            color: white;
        }
        
        .btn-delete {
            background: rgba(213, 0, 0, 0.1);
            color: var(--error);
        }
        
        .btn-delete:hover {
            background: var(--error);
            color: white;
        }
        
        /* ========== Empty state mejorado ========== */
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: var(--text-secondary);
        }
        
        .empty-state i {
            font-size: 3rem;
            color: var(--primary-light);
            margin-bottom: 1rem;
        }
        
        .empty-state h3 {
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            font-size: 1.3rem;
        }
        
        .empty-state p {
            margin-bottom: 1.5rem;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* ========== Alerts ========== */
        .alert {
            padding: 1rem 1.25rem;
            border-radius: var(--border-radius);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            position: relative;
            overflow: hidden;
        }
        
        .alert::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
        }
        
        .alert-success {
            background: rgba(0, 200, 83, 0.1);
            color: var(--success);
            border: 1px solid rgba(0, 200, 83, 0.3);
        }
        
        .alert-success::before {
            background: var(--success);
        }
        
        .alert-error {
            background: rgba(213, 0, 0, 0.1);
            color: var(--error);
            border: 1px solid rgba(213, 0, 0, 0.3);
        }
        
        .alert-error::before {
            background: var(--error);
        }
        
        .close-alert {
            background: none;
            border: none;
            font-size: 1.125rem;
            cursor: pointer;
            color: inherit;
            opacity: 0.7;
            margin-left: auto;
            padding: 0.25rem;
            border-radius: 50%;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .close-alert:hover {
            opacity: 1;
            background: rgba(0, 0, 0, 0.05);
        }
        
        /* ========== Modal Styles ========== */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            z-index: 2000;
            opacity: 0;
            transition: all 0.3s ease;
        }
        
        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 1;
        }
        
        .modal-dialog {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.25);
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow: hidden;
            transform: scale(0.9);
            transition: transform 0.3s ease;
        }
        
        .modal.show .modal-dialog {
            transform: scale(1);
        }
        
        .modal-lg {
            max-width: 800px;
        }
        
        .modal-header {
            padding: 1.5rem;
            background: linear-gradient(135deg, #f8fafc, #e2e8f0);
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-secondary);
            padding: 0.25rem;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }
        
        .close-modal:hover {
            background: rgba(239, 68, 68, 0.1);
            color: var(--error);
        }
        
        .modal-body {
            padding: 1.5rem;
            max-height: 60vh;
            overflow-y: auto;
        }
        
        .modal-footer {
            padding: 1.25rem 1.5rem;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
            background: rgba(248, 250, 252, 0.5);
        }
        
        /* ========== Content Details ========== */
        .content-details {
            font-size: 0.9rem;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .detail-label {
            font-weight: 600;
            color: var(--text-primary);
            flex: 0 0 120px;
        }
        
        .detail-value {
            color: var(--text-secondary);
            flex: 1;
            text-align: right;
        }
        
        .content-body {
            margin-top: 1.5rem;
        }
        
        .content-body h5 {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.75rem;
            font-size: 1rem;
        }
        
        .content-text {
            background: rgba(248, 250, 252, 0.5);
            padding: 1.25rem;
            border-radius: var(--border-radius);
            border-left: 4px solid var(--primary);
            line-height: 1.8;
            white-space: pre-line;
        }
        
        /* ========== Responsive mejorado ========== */
        @media (max-width: 992px) {
            .sidebar {
                width: 250px;
            }
            
            .main-content {
                margin-left: 250px;
            }
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 0;
                overflow: hidden;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .table th, 
            .table td {
                padding: 0.75rem 0.5rem;
            }
            
            .table-responsive {
                border: 1px solid rgba(0, 0, 0, 0.05);
                border-radius: var(--border-radius);
            }
            
            .modal-dialog {
                margin: 1rem;
                width: calc(100% - 2rem);
            }
        }
        
        @media (max-width: 576px) {
            .main-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .header-actions {
                display: flex;
                flex-direction: column;
                gap: 1rem;
                width: 100%;
            }
            
            .current-date {
                margin-right: 0;
                margin-bottom: 0.5rem;
            }
            
            .card-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
            
            .content {
                padding: 1rem;
            }
            
            .form-footer {
                flex-direction: column;
            }
            
            .action-buttons {
                flex-wrap: wrap;
                justify-content: center;
            }
        }
        
        /* ========== Animations ========== */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease forwards;
        }
        
        /* Loading Spinner */
        .spinner-border {
            width: 2rem;
            height: 2rem;
            border: 0.25em solid currentColor;
            border-right-color: transparent;
            border-radius: 50%;
            animation: spinner 0.75s linear infinite;
        }
        
        @keyframes spinner {
            to {
                transform: rotate(360deg);
            }
        }
        
        .text-primary {
            color: var(--primary);
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="profile">
                    <img src="../assets/img/entrenador.jfif" alt="Foto de perfil" class="profile-img">
                    <h3><?php echo htmlspecialchars($_SESSION['user_name'] . ' ' . $_SESSION['user_lastname']); ?></h3>
                    <p>Entrenador Certificado</p>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                        <a href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    
                    <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'sesiones.php' ? 'active' : ''; ?>">
                        <a href="sesiones.php">
                            <i class="fas fa-calendar-check"></i>
                            <span>Sesiones</span>
                        </a>
                    </li>
                    
                    <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'contenidos.php' ? 'active' : ''; ?>">
                        <a href="contenidos.php">
                            <i class="fas fa-dumbbell"></i>
                            <span>Contenidos</span>
                        </a>
                    </li>
                    
                    <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'progreso_clientes.php' ? 'active' : ''; ?>">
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
        
        <!-- Main Content -->
        <div class="main-content">
            <header class="main-header">
                <h1><i class="fas fa-dumbbell"></i> Mis Contenidos</h1>
                <div class="header-actions">
                    <span class="current-date"><?php echo date('l, j F Y'); ?></span>
                    <button class="btn btn-primary" id="mostrarFormularioBtn">
                        <i class="fas fa-plus"></i> Nuevo Contenido
                    </button>
                </div>
            </header>
            
            <div class="content">
                <?php if ($error): ?>
                    <div class="alert alert-error fade-in">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                        <button class="close-alert">&times;</button>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success fade-in">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                        <button class="close-alert">&times;</button>
                    </div>
                <?php endif; ?>
                
                <!-- Formulario de nuevo contenido -->
                <div class="card" id="formularioContenido" style="display: none;">
                    <div class="card-header">
                        <h2><i class="fas fa-plus-circle"></i> Crear Nuevo Contenido</h2>
                    </div>
                    <div class="card-body">
                        <form action="" method="POST" id="formContenido">
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label" for="titulo">Título *</label>
                                    <input type="text" id="titulo" name="titulo" class="form-control" required
                                           placeholder="Ej: Rutina para principiantes">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="duracion_min">Duración (minutos) *</label>
                                    <input type="number" id="duracion_min" name="duracion_min" 
                                           class="form-control" min="1" value="30" required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="descripcion">Descripción *</label>
                                <textarea id="descripcion" name="descripcion" class="form-control" rows="3" 
                                          required placeholder="Breve descripción del contenido"></textarea>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label" for="tipo">Tipo de Contenido *</label>
                                    <select id="tipo" name="tipo" class="form-control" required>
                                        <?php foreach ($tipos_contenido as $valor => $texto): ?>
                                            <option value="<?php echo htmlspecialchars($valor); ?>">
                                                <?php echo htmlspecialchars($texto); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="nivel">Nivel *</label>
                                    <select id="nivel" name="nivel" class="form-control" required>
                                        <?php foreach ($niveles_dificultad as $valor => $texto): ?>
                                            <option value="<?php echo htmlspecialchars($valor); ?>">
                                                <?php echo htmlspecialchars($texto); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="objetivo">Objetivo</label>
                                <input type="text" id="objetivo" name="objetivo" class="form-control"
                                       placeholder="Ej: Ganar masa muscular, mejorar resistencia">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="contenido">Contenido *</label>
                                <textarea id="contenido" name="contenido" class="form-control" rows="10" 
                                          required placeholder="Detalla el contenido aquí"></textarea>
                                <small class="form-text" style="color: var(--text-secondary); font-size: 0.8rem;">
                                    Para rutinas, lista los ejercicios con series y repeticiones. Para videos, incluye el enlace.
                                </small>
                            </div>
                            
                            <div class="form-footer">
                                <button type="button" id="cancelarFormularioBtn" class="btn btn-outline">
                                    <i class="fas fa-times"></i> Cancelar
                                </button>
                                <button type="submit" name="crear_contenido" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Guardar Contenido
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Lista de contenidos -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-list"></i> Mis Contenidos</h2>
                    </div>
                    
                    <div class="card-body">
                        <?php if (empty($contenidos)): ?>
                            <div class="empty-state">
                                <i class="fas fa-folder-open"></i>
                                <h3>Aún no has creado ningún contenido</h3>
                                <p>Comienza creando tu primer contenido haciendo clic en el botón "Nuevo Contenido".</p>
                                <button class="btn btn-primary" id="emptyStateButton">
                                    <i class="fas fa-plus"></i> Crear Primer Contenido
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Título</th>
                                            <th>Tipo</th>
                                            <th>Nivel</th>
                                            <th>Objetivo</th>
                                            <th>Duración</th>
                                            <th>Creado</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($contenidos as $contenido): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($contenido['titulo']); ?></strong>
                                                </td>
                                                <td>
                                                    <span class="badge badge-<?php echo htmlspecialchars($contenido['tipo']); ?>">
                                                        <?php echo $tipos_contenido[$contenido['tipo']] ?? htmlspecialchars($contenido['tipo']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php echo $niveles_dificultad[$contenido['nivel']] ?? htmlspecialchars($contenido['nivel']); ?>
                                                </td>
                                                <td>
                                                    <?php echo $contenido['objetivo'] ? htmlspecialchars($contenido['objetivo']) : '—'; ?>
                                                </td>
                                                <td>
                                                    <?php echo htmlspecialchars($contenido['duracion_min']); ?> min
                                                </td>
                                                <td>
                                                    <?php echo date('d/m/Y', strtotime($contenido['created_at'])); ?>
                                                </td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <button class="btn-icon btn-view" title="Ver" 
                                                           onclick="mostrarContenido(<?php echo $contenido['id']; ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button class="btn-icon btn-edit" title="Editar"
                                                           onclick="editarContenido(<?php echo $contenido['id']; ?>)">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <form action="" method="POST" style="display: inline;">
                                                            <input type="hidden" name="contenido_id" value="<?php echo $contenido['id']; ?>">
                                                            <button type="submit" name="eliminar_contenido" class="btn-icon btn-delete" 
                                                                    title="Eliminar" onclick="return confirm('¿Estás seguro de eliminar este contenido?');">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal para ver contenido -->
    <div class="modal" id="contenidoModal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalContenidoTitulo"></h5>
                    <button type="button" class="close-modal" onclick="cerrarModal()" aria-label="Close">
                        &times;
                    </button>
                </div>
                <div class="modal-body" id="modalContenidoBody">
                    <div class="text-center py-3">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Cargando...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="cerrarModal()">
                        <i class="fas fa-times"></i> Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal para editar contenido -->
    <div class="modal" id="editarContenidoModal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Contenido</h5>
                    <button type="button" class="close-modal" onclick="cerrarEditarModal()" aria-label="Close">
                        &times;
                    </button>
                </div>
                <form id="editarContenidoForm" method="POST">
                    <input type="hidden" name="contenido_id" id="editarContenidoId">
                    <input type="hidden" name="actualizar_contenido" value="1">
                    <div class="modal-body">
                        <div class="edit-form-container">
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label" for="editarTitulo">Título *</label>
                                    <input type="text" id="editarTitulo" name="titulo" class="form-control" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="editarDuracion">Duración (minutos) *</label>
                                    <input type="number" id="editarDuracion" name="duracion_min" 
                                           class="form-control" min="1" required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="editarDescripcion">Descripción *</label>
                                <textarea id="editarDescripcion" name="descripcion" class="form-control" rows="3" required></textarea>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label" for="editarTipo">Tipo de Contenido *</label>
                                    <select id="editarTipo" name="tipo" class="form-control" required>
                                        <?php foreach ($tipos_contenido as $valor => $texto): ?>
                                            <option value="<?php echo htmlspecialchars($valor); ?>">
                                                <?php echo htmlspecialchars($texto); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="editarNivel">Nivel *</label>
                                    <select id="editarNivel" name="nivel" class="form-control" required>
                                        <?php foreach ($niveles_dificultad as $valor => $texto): ?>
                                            <option value="<?php echo htmlspecialchars($valor); ?>">
                                                <?php echo htmlspecialchars($texto); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="editarObjetivo">Objetivo</label>
                                <input type="text" id="editarObjetivo" name="objetivo" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="editarContenido">Contenido *</label>
                                <textarea id="editarContenido" name="contenido" class="form-control" rows="10" required></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline" onclick="cerrarEditarModal()">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/main.js"></script>
    
    <script>
        // Mostrar/ocultar formulario de nuevo contenido
        document.addEventListener('DOMContentLoaded', function() {
            // Mostrar formulario desde botón principal o empty state
            document.getElementById('mostrarFormularioBtn').addEventListener('click', function() {
                document.getElementById('formularioContenido').style.display = 'block';
                window.scrollTo({
                    top: document.getElementById('formularioContenido').offsetTop - 20,
                    behavior: 'smooth'
                });
            });
            
            if (document.getElementById('emptyStateButton')) {
                document.getElementById('emptyStateButton').addEventListener('click', function() {
                    document.getElementById('formularioContenido').style.display = 'block';
                    window.scrollTo({
                        top: document.getElementById('formularioContenido').offsetTop - 20,
                        behavior: 'smooth'
                    });
                });
            }
            
            // Ocultar formulario
            document.getElementById('cancelarFormularioBtn').addEventListener('click', function() {
                document.getElementById('formularioContenido').style.display = 'none';
            });
            
            // Cerrar alertas
            document.querySelectorAll('.close-alert').forEach(function(button) {
                button.addEventListener('click', function() {
                    this.parentElement.style.display = 'none';
                });
            });
            
            // Validación de formulario
            document.getElementById('formContenido').addEventListener('submit', function(e) {
                const titulo = document.getElementById('titulo').value.trim();
                const contenido = document.getElementById('contenido').value.trim();
                
                if (titulo.length < 5) {
                    alert('El título debe tener al menos 5 caracteres');
                    e.preventDefault();
                    return false;
                }
                
                if (contenido.length < 10) {
                    alert('El contenido es demasiado corto');
                    e.preventDefault();
                    return false;
                }
                
                return true;
            });
            
            // Validación de formulario de edición
            document.getElementById('editarContenidoForm').addEventListener('submit', function(e) {
                const titulo = document.getElementById('editarTitulo').value.trim();
                const contenido = document.getElementById('editarContenido').value.trim();
                
                if (titulo.length < 5) {
                    alert('El título debe tener al menos 5 caracteres');
                    e.preventDefault();
                    return false;
                }
                
                if (contenido.length < 10) {
                    alert('El contenido es demasiado corto');
                    e.preventDefault();
                    return false;
                }
                
                return true;
            });
        });
        
        // Mostrar contenido en modal
        function mostrarContenido(id) {
            const contenidos = <?php echo json_encode($contenidos); ?>;
            const contenido = contenidos.find(c => c.id == id);
            
            if (!contenido) {
                document.getElementById('modalContenidoBody').innerHTML = `
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> No se encontró el contenido.
                    </div>
                `;
                return;
            }
            
            document.getElementById('modalContenidoTitulo').textContent = contenido.titulo || 'Detalle del contenido';
            document.getElementById('modalContenidoBody').innerHTML = `
                <div class="content-details">
                    <div class="detail-row">
                        <span class="detail-label">Tipo:</span>
                        <span class="detail-value">${contenido.tipo || '—'}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Nivel:</span>
                        <span class="detail-value">${contenido.nivel || '—'}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Objetivo:</span>
                        <span class="detail-value">${contenido.objetivo || '—'}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Duración:</span>
                        <span class="detail-value">${contenido.duracion_min || '0'} minutos</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Creado:</span>
                        <span class="detail-value">${new Date(contenido.created_at).toLocaleDateString() || '—'}</span>
                    </div>
                    <hr>
                    <div class="content-body">
                        <h5>Descripción</h5>
                        <p>${contenido.descripcion || 'Sin descripción'}</p>
                        <h5>Contenido</h5>
                        <div class="content-text">${formatContent(contenido.contenido) || 'Sin contenido'}</div>
                    </div>
                </div>
            `;
            
            document.getElementById('contenidoModal').classList.add('show');
        }
        
        // Editar contenido
        function editarContenido(id) {
            const contenidos = <?php echo json_encode($contenidos); ?>;
            const contenido = contenidos.find(c => c.id == id);
            
            if (!contenido) {
                alert('No se encontró el contenido');
                return;
            }
            
            // Llenar el formulario con los datos del contenido
            document.getElementById('editarContenidoId').value = contenido.id;
            document.getElementById('editarTitulo').value = contenido.titulo || '';
            document.getElementById('editarDescripcion').value = contenido.descripcion || '';
            document.getElementById('editarTipo').value = contenido.tipo || 'rutina';
            document.getElementById('editarContenido').value = contenido.contenido || '';
            document.getElementById('editarNivel').value = contenido.nivel || 'principiante';
            document.getElementById('editarObjetivo').value = contenido.objetivo || '';
            document.getElementById('editarDuracion').value = contenido.duracion_min || 30;
            
            // Mostrar el modal
            document.getElementById('editarContenidoModal').classList.add('show');
        }
        
        // Cerrar modal de visualización
        function cerrarModal() {
            document.getElementById('contenidoModal').classList.remove('show');
        }
        
        // Cerrar modal de edición
        function cerrarEditarModal() {
            document.getElementById('editarContenidoModal').classList.remove('show');
        }
        
        // Formatear contenido (para rutinas, enlaces, etc.)
        function formatContent(content) {
            if (!content) return '';
            
            // Si es una URL, convertir en enlace
            if (content.match(/https?:\/\/[^\s]+/)) {
                return content.replace(/(https?:\/\/[^\s]+)/g, '<a href="$1" target="_blank">$1</a>');
            }
            
            // Mantener saltos de línea
            return content.replace(/\n/g, '<br>');
        }
        
        // Cerrar modales al hacer clic fuera
        document.addEventListener('click', function(event) {
            if (event.target === document.getElementById('contenidoModal')) {
                cerrarModal();
            }
            if (event.target === document.getElementById('editarContenidoModal')) {
                cerrarEditarModal();
            }
        });
        
        // Mostrar fecha actual
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        document.querySelector('.current-date').textContent = new Date().toLocaleDateString('es-ES', options);
    </script>
</body>
</html>