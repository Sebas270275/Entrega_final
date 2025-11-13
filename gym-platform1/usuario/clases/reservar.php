<?php
require_once '../../includes/auth.php';
require_once '../../config/database.php';
requireRole('usuario');

if (!isset($_GET['clase_id'])) {
    header("Location: ./");
    exit();
}

$clase_id = $_GET['clase_id'];
$user_id = $_SESSION['user_id'];

// Conexión a la base de datos
try {
    $database = new Database();
    $pdo = $database->getConnection();
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Obtener horarios disponibles para la clase
$stmt = $pdo->prepare("
    SELECT h.id, h.dia_semana, h.hora_inicio, h.hora_fin, h.sala
    FROM horarios_clases h
    WHERE h.clase_id = ?
    ORDER BY h.dia_semana, h.hora_inicio
");
$stmt->execute([$clase_id]);
$horarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Procesar reserva
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['horario_id'])) {
    $horario_id = $_POST['horario_id'];
    $fecha_reserva = $_POST['fecha_reserva'];

    try {
        // Verificar disponibilidad
        $stmt = $pdo->prepare("
            INSERT INTO reservas (usuario_id, horario_clase_id, fecha_reserva, estado)
            VALUES (?, ?, ?, 'confirmada')
        ");
        $stmt->execute([$user_id, $horario_id, $fecha_reserva]);

        header("Location: ../reservas.php?success=reserva_creada");
        exit();
    } catch (PDOException $e) {
        $error = 'Error al crear la reserva: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservar Clase - PowerGym</title>
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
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
    --shadow-sm: 0 1px 3px rgba(0,0,0,0.12);
    --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
    --shadow-lg: 0 10px 15px rgba(0,0,0,0.1);
    --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}

body {
    background-color: var(--light);
    color: var(--dark);
    line-height: 1.6;
}

/* Sidebar Styles */
.sidebar {
    width: 280px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    z-index: 1000;
    transition: var(--transition);
    overflow-y: auto;
    box-shadow: var(--shadow-lg);
    background: linear-gradient(180deg, var(--darker), var(--dark));
    border-right: 1px solid rgba(255, 255, 255, 0.05);
}

.sidebar-header {
    background-color: rgba(0, 0, 0, 0.3);
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    padding: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.sidebar-header h3 {
    font-size: 1.5rem;
    font-weight: 600;
    letter-spacing: 0.5px;
    color: white;
    margin: 0;
    display: flex;
    align-items: center;
}

.sidebar-header i {
    margin-right: 10px;
    font-size: 1.5rem;
    color: var(--primary);
}

.sidebar-content {
    height: calc(100vh - 70px);
    display: flex;
    flex-direction: column;
    padding: 15px 10px;
}

.nav {
    list-style: none;
    padding: 0;
    margin: 0;
}

.nav-item {
    margin-bottom: 5px;
}

.nav-link {
    color: rgba(255, 255, 255, 0.8);
    border-radius: 8px;
    margin: 4px 0;
    transition: var(--transition);
    font-size: 0.95rem;
    font-weight: 500;
    position: relative;
    overflow: hidden;
    padding: 12px 15px;
    display: flex;
    align-items: center;
    text-decoration: none;
}

.nav-link:hover {
    background: rgba(255, 255, 255, 0.1);
    color: white;
    transform: translateX(5px);
}

.nav-link.active {
    background: linear-gradient(90deg, rgba(58, 134, 255, 0.2), transparent);
    color: white;
    border-left: 3px solid var(--primary);
}

.nav-link.active::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    width: 3px;
    height: 100%;
    background: var(--primary);
}

.nav-link i {
    width: 20px;
    text-align: center;
    font-size: 1.1rem;
    margin-right: 12px;
}

.sidebar-footer {
    margin-top: auto;
    padding: 15px;
}

.support-card {
    background: linear-gradient(135deg, rgba(58, 134, 255, 0.2), rgba(131, 56, 236, 0.2)) !important;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: var(--shadow-md);
    border: 1px solid rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(5px);
}

.support-card .card-body {
    padding: 15px;
}

.support-card h6 {
    font-size: 1rem;
    margin-bottom: 5px;
    color: white;
}

.support-card p {
    font-size: 0.8rem;
    opacity: 0.9;
    margin-bottom: 15px;
    color: rgba(255, 255, 255, 0.8);
}

.btn-sm {
    padding: 8px 15px;
    font-size: 0.85rem;
}

/* Main Content Styles */
.dashboard-container {
    display: flex;
    min-height: 100vh;
}

.main-content {
    flex: 1;
    margin-left: 280px;
    transition: var(--transition);
    background-color: var(--light);
}

.main-header {
    background-color: white;
    padding: 20px 30px;
    box-shadow: var(--shadow-sm);
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: sticky;
    top: 0;
    z-index: 100;
}

.main-header h1 {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--dark);
    margin: 0;
    display: flex;
    align-items: center;
}

.main-header h1 i {
    margin-right: 15px;
    color: var(--primary);
}

.user-menu {
    display: flex;
    align-items: center;
    gap: 15px;
}

.user-name {
    font-weight: 500;
    color: var(--dark-gray);
}

.user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background-color: var(--primary-light);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary);
    font-size: 1.5rem;
    cursor: pointer;
}

.content {
    padding: 30px;
}

.section-title {
    font-size: 1.2rem;
    margin: 20px 0 15px;
    color: var(--dark);
    position: relative;
    padding-bottom: 10px;
}

.section-title::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 50px;
    height: 3px;
    background: linear-gradient(90deg, var(--primary), var(--accent));
    border-radius: 3px;
}

/* Card Styles */
.card {
    background-color: white;
    border-radius: 12px;
    box-shadow: var(--shadow-md);
    margin-bottom: 25px;
    border: none;
    overflow: hidden;
    transition: var(--transition);
}

.card:hover {
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}

.card-header {
    padding: 18px 25px;
    border-bottom: 1px solid var(--light-gray);
    background-color: white;
}

.card-header h2 {
    font-size: 1.2rem;
    font-weight: 600;
    margin: 0;
    display: flex;
    align-items: center;
}

.card-header h2 i {
    margin-right: 12px;
    color: var(--primary);
}

.card-body {
    padding: 25px;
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
    color: var(--dark-gray);
    font-size: 0.9rem;
}

.form-control {
    width: 100%;
    padding: 12px 15px;
    border: 1px solid var(--light-gray);
    border-radius: 8px;
    font-size: 0.95rem;
    transition: var(--transition);
    background-color: white;
}

.form-control:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(58, 134, 255, 0.2);
    outline: none;
}

select.form-control {
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%236c757d' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 15px center;
    background-size: 12px;
}

/* Button Styles */
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 12px 20px;
    border-radius: 8px;
    font-weight: 500;
    font-size: 0.95rem;
    transition: var(--transition);
    cursor: pointer;
    border: none;
    text-decoration: none;
}

.btn i {
    margin-right: 8px;
}

.btn-primary {
    background-color: var(--primary);
    color: white;
}

.btn-primary:hover {
    background-color: var(--primary-dark);
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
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

/* Reservas Grid */
.reservas-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.reserva-card {
    background-color: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: var(--shadow-sm);
    transition: var(--transition);
    border: 1px solid var(--light-gray);
}

.reserva-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-md);
}

.reserva-header {
    background-color: var(--primary);
    color: white;
    padding: 15px;
}

.reserva-header h3 {
    font-size: 1.1rem;
    margin: 0;
    text-align: center;
}

.reserva-body {
    padding: 15px;
}

.reserva-info {
    margin-bottom: 15px;
}

.reserva-info p {
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    font-size: 0.9rem;
    color: var(--dark-gray);
}

.reserva-info i {
    margin-right: 8px;
    color: var(--primary);
    width: 16px;
    text-align: center;
}

.reserva-actions {
    display: flex;
    justify-content: center;
}

/* Responsive */
@media (max-width: 992px) {
    .sidebar {
        transform: translateX(-100%);
    }
    
    .sidebar.active {
        transform: translateX(0);
        box-shadow: 5px 0 15px rgba(0, 0, 0, 0.3);
    }
    
    .main-content {
        margin-left: 0;
    }
    
    .sidebar-collapse {
        display: block !important;
    }
}

@media (max-width: 768px) {
    .content {
        padding: 20px;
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
    
    .reservas-grid {
        grid-template-columns: 1fr;
    }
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

@media (max-width: 768px) {
    .col-md-6 {
        flex: 0 0 100%;
        max-width: 100%;
    }
}
    </style>
    <div class="dashboard-container">
        <!-- Sidebar mejorado -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h3><i class="fas fa-dumbbell"></i> PowerGym</h3>
            </div>
            <div class="sidebar-content">
                <ul class="nav">
                    <li class="nav-item">
                        <a href="../usuario/dashboard.php" class="nav-link">
                            <i class="fas fa-home"></i> Inicio
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="../usuario/clases.php" class="nav-link active">
                            <i class="fas fa-calendar-alt"></i> Clases
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="../usuario/reservas.php" class="nav-link">
                            <i class="fas fa-clipboard-list"></i> Mis Reservas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="../usuario/perfil.php" class="nav-link">
                            <i class="fas fa-user"></i> Mi Perfil
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="../usuario/pagos.php" class="nav-link">
                            <i class="fas fa-credit-card"></i> Pagos
                        </a>
                    </li>
                </ul>
                
                <div class="sidebar-footer">
                    <div class="support-card">
                        <div class="card-body">
                            <h6>¿Necesitas ayuda?</h6>
                            <p>Contacta con nuestro soporte técnico</p>
                            <a href="mailto:soporte@powergym.com" class="btn btn-outline btn-sm">
                                <i class="fas fa-envelope"></i> Contactar
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </aside>

        <div class="main-content">
            <header class="main-header">
                <h1><i class="fas fa-calendar-plus"></i> Reservar Clase</h1>
                <div class="user-menu">
                    <span class="user-name"><?= htmlspecialchars($_SESSION['user_name'] ?? 'Usuario') ?></span>
                    <div class="user-avatar">
                        <i class="fas fa-user-circle"></i>
                    </div>
                </div>
            </header>

            <div class="content">
                <?php if (isset($error)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($horarios)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        No hay horarios disponibles para esta clase.
                    </div>
                    <a href="./" class="btn btn-primary">
                        <i class="fas fa-arrow-left"></i> Volver a Clases
                    </a>
                <?php else: ?>
                    <div class="card">
                        <div class="card-header">
                            <h2><i class="fas fa-calendar-day"></i> Selecciona fecha y horario</h2>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="form-group">
                                    <label for="fecha_reserva">Fecha de Reserva:</label>
                                    <input type="date" id="fecha_reserva" name="fecha_reserva" class="form-control" required
                                           min="<?= date('Y-m-d') ?>">
                                </div>

                                <h3 class="section-title">Horarios Disponibles:</h3>
                                <div class="reservas-grid">
                                    <?php foreach ($horarios as $horario): ?>
                                        <div class="reserva-card">
                                            <div class="reserva-header">
                                                <h3><?= ucfirst($horario['dia_semana']) ?></h3>
                                            </div>
                                            <div class="reserva-body">
                                                <div class="reserva-info">
                                                    <p><i class="fas fa-clock"></i>
                                                        <?= date('H:i', strtotime($horario['hora_inicio'])) ?> - 
                                                        <?= date('H:i', strtotime($horario['hora_fin'])) ?>
                                                    </p>
                                                    <?php if ($horario['sala']): ?>
                                                        <p><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($horario['sala']) ?></p>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="reserva-actions">
                                                    <button type="submit" name="horario_id" value="<?= $horario['id'] ?>" 
                                                            class="btn btn-primary">
                                                        <i class="fas fa-check"></i> Seleccionar
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>