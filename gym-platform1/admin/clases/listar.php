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

// Procesar búsqueda y filtros
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? 'activo';
$trainer = $_GET['trainer'] ?? '';

// Consulta base
$sql = "SELECT c.*, e.nombre as entrenador_nombre, e.apellidos as entrenador_apellidos 
        FROM clases c 
        LEFT JOIN entrenadores e ON c.entrenador_id = e.id 
        WHERE 1=1";

$params = [];

// Aplicar filtros
if (!empty($search)) {
    $sql .= " AND (c.nombre LIKE ? OR c.descripcion LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($status) && in_array($status, ['activo', 'inactivo'])) {
    $sql .= " AND c.estado = ?";
    $params[] = $status;
}

if (!empty($trainer)) {
    $sql .= " AND c.entrenador_id = ?";
    $params[] = $trainer;
}

// Ordenación
$sql .= " ORDER BY c.nombre ASC";

// Preparar y ejecutar consulta
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$clases = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener entrenadores para filtro
$entrenadores = $pdo->query("SELECT id, nombre, apellidos FROM entrenadores ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Clases - PowerGym</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* ============ VARIABLES Y RESET ============ */
        :root {
            --primary: #FF6B6B;
            --primary-dark: #E05555;
            --primary-light: rgba(255, 107, 107, 0.1);
            --secondary: #4ECDC4;
            --dark: #292F36;
            --dark-80: rgba(41, 47, 54, 0.8);
            --dark-60: rgba(41, 47, 54, 0.6);
            --light: #F7FFF7;
            --light-90: rgba(247, 255, 247, 0.9);
            --gray: #6C757D;
            --gray-light: #F8F9FA;
            --gray-lighter: #e9ecef;
            --success: #28A745;
            --warning: #FFC107;
            --danger: #DC3545;
            --info: #17A2B8;
            
            --border-radius-sm: 4px;
            --border-radius-md: 8px;
            --border-radius-lg: 12px;
            
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.1);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 15px rgba(0,0,0,0.1);
            
            --transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background-color: #f8fafc;
            color: var(--dark);
            line-height: 1.6;
        }

        /* ============ LAYOUT ============ */
        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar mejorado - COPIADO DE DASHBOARD.PHP */
        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, var(--dark), #16213e);
            color: white;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            position: fixed;
            height: 100vh;
            z-index: 100;
            transition: all 0.3s;
        }
        
        .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }
        
        .profile-img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
            margin-bottom: 15px;
        }
        
        .profile h3 {
            margin: 5px 0;
            font-size: 1.1rem;
            font-weight: 600;
        }
        
        .profile p {
            margin: 0;
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.7);
        }
        
        .sidebar-nav {
            padding: 20px 0;
        }
        
        .sidebar-nav ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .sidebar-nav li {
            margin: 5px 0;
        }
        
        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 12px 25px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-size: 0.95rem;
            transition: all 0.2s;
            position: relative;
        }
        
        .sidebar-nav a:hover {
            color: white;
            background: rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-nav a.active {
            color: white;
            background: rgba(58, 134, 255, 0.2);
            border-left: 4px solid var(--primary);
        }
        
        .sidebar-nav a.active:before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 4px;
            background: var(--primary);
        }
        
        .sidebar-nav i {
            width: 24px;
            text-align: center;
            margin-right: 12px;
            font-size: 1rem;
        }

        .main-content {
            flex: 1;
            margin-left: 280px;
            transition: var(--transition);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ============ HEADER ============ */
        .main-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.25rem 2rem;
            background-color: white;
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 0;
            z-index: 100;
            height: 80px;
        }

        .header-left {
            display: flex;
            align-items: center;
        }

        .sidebar-toggle {
            background: none;
            border: none;
            font-size: 1.25rem;
            margin-right: 1.5rem;
            cursor: pointer;
            color: var(--gray);
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
        }

        .sidebar-toggle:hover {
            background-color: var(--gray-light);
        }

        .page-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
        }

        .page-title i {
            margin-right: 12px;
            color: var(--primary);
        }

        /* ============ CONTENT ============ */
        .content {
            padding: 2rem;
            flex: 1;
        }

        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .section-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--dark);
        }

        /* ============ CARDS ============ */
        .card {
            background-color: white;
            border-radius: var(--border-radius-md);
            box-shadow: var(--shadow-sm);
            margin-bottom: 1.5rem;
            transition: var(--transition);
            border: 1px solid var(--gray-lighter);
        }

        .card:hover {
            box-shadow: var(--shadow-md);
        }

        .card-header {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--gray-lighter);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-title {
            margin: 0;
            font-size: 1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            color: var(--dark);
        }

        .card-title i {
            margin-right: 10px;
            color: var(--primary);
        }

        .card-body {
            padding: 1.5rem;
        }

        /* ============ TABLES ============ */
        .table-container {
            overflow-x: auto;
            border-radius: var(--border-radius-md);
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        .table th {
            padding: 0.75rem 1rem;
            text-align: left;
            background-color: var(--gray-light);
            font-weight: 600;
            color: var(--dark-80);
            font-size: 0.8125rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--gray-lighter);
        }

        .table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--gray-lighter);
            vertical-align: top;
            font-size: 0.875rem;
        }

        .table tr:last-child td {
            border-bottom: none;
        }

        .table tr:hover td {
            background-color: var(--gray-light);
        }

        /* ============ TYPOGRAPHY ============ */
        .text-muted {
            color: var(--gray);
        }

        .text-small {
            font-size: 0.8125rem;
        }

        .text-center {
            text-align: center;
        }

        .font-semibold {
            font-weight: 600;
        }

        /* ============ BADGES ============ */
        .badge {
            display: inline-block;
            padding: 0.35em 0.65em;
            border-radius: 50rem;
            font-size: 0.75em;
            font-weight: 600;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
        }

        .badge-success {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success);
        }

        .badge-warning {
            background-color: rgba(255, 193, 7, 0.1);
            color: var(--warning);
        }

        .badge-danger {
            background-color: rgba(220, 53, 69, 0.1);
            color: var(--danger);
        }

        .badge-info {
            background-color: rgba(23, 162, 184, 0.1);
            color: var(--info);
        }

        .badge-light {
            background-color: var(--gray-light);
            color: var(--gray);
        }

        .badge-pill {
            border-radius: 50rem;
        }

        /* ============ BUTTONS ============ */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius-sm);
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            border: 1px solid transparent;
            font-size: 0.875rem;
            line-height: 1.5;
        }

        .btn i {
            margin-right: 8px;
            font-size: 0.875rem;
        }

        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.8125rem;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
            transform: translateY(-1px);
        }

        .btn-outline {
            background-color: transparent;
            color: var(--primary);
            border-color: var(--primary);
        }

        .btn-outline:hover {
            background-color: var(--primary-light);
            transform: translateY(-1px);
        }

        .btn-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            color: var(--gray);
            transition: var(--transition);
            background-color: transparent;
            border: none;
            cursor: pointer;
        }

        .btn-icon:hover {
            background-color: var(--gray-light);
            transform: translateY(-1px);
        }

        .btn-icon.btn-edit:hover {
            color: var(--info);
        }

        .btn-icon.btn-delete:hover {
            color: var(--danger);
        }

        .btn-icon.btn-schedule:hover {
            color: var(--primary);
        }

        /* ============ FORMS ============ */
        .filter-form {
            width: 100%;
        }

        .form-row {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .form-group {
            flex: 1;
            min-width: 200px;
        }

        .form-control {
            width: 100%;
            padding: 0.625rem 1rem;
            border: 1px solid var(--gray-lighter);
            border-radius: var(--border-radius-sm);
            font-size: 0.875rem;
            transition: var(--transition);
            height: 40px;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-light);
        }

        .input-with-icon {
            position: relative;
        }

        .input-with-icon i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
            font-size: 0.875rem;
        }

        .input-with-icon input {
            padding-left: 2.5rem;
        }

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%236C757D' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 16px 12px;
        }

        /* ============ PAGINATION ============ */
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 1.5rem;
            gap: 0.5rem;
        }

        /* ============ ACTION BUTTONS ============ */
        .action-buttons {
            display: flex;
            justify-content: flex-end;
            gap: 0.5rem;
        }

        /* ============ UTILITIES ============ */
        .mb-3 {
            margin-bottom: 1rem;
        }

        .mb-4 {
            margin-bottom: 1.5rem;
        }

        .mt-3 {
            margin-top: 1rem;
        }

        .mt-4 {
            margin-top: 1.5rem;
        }

        .gap-2 {
            gap: 0.5rem;
        }

        .d-flex {
            display: flex;
        }

        .align-items-center {
            align-items: center;
        }

        /* ============ RESPONSIVE ============ */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                position: fixed;
                z-index: 1050;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .sidebar-toggle {
                display: flex;
            }
        }

        @media (max-width: 768px) {
            .content {
                padding: 1.5rem;
            }
            
            .main-header {
                padding: 1rem 1.5rem;
            }
            
            .form-row {
                flex-direction: column;
                gap: 0.75rem;
            }
            
            .form-group {
                min-width: 100%;
            }
            
            .card-body {
                padding: 1rem;
            }
        }

        @media (max-width: 576px) {
            .content {
                padding: 1rem;
            }
            
            .main-header {
                flex-direction: column;
                align-items: flex-start;
                height: auto;
                padding: 1rem;
                gap: 1rem;
            }
            
            .header-actions {
                width: 100%;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar MEJORADO - COPIADO DE DASHBOARD.PHP -->
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="profile">
                    <h3><?php echo htmlspecialchars($_SESSION['user_name'] . ' ' . $_SESSION['user_lastname']); ?></h3>
                    <p>Administrador</p>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li>
                        <a href="../dashboard.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="active">
                        <a href="listar.php">
                            <i class="fas fa-calendar-alt"></i>
                            <span>Clases</span>
                        </a>
                    </li>
                    <li>
                        <a href="../entrenadores/listar.php">
                            <i class="fas fa-users"></i>
                            <span>Entrenadores</span>
                        </a>
                    </li>
                    <li>
                        <a href="../usuarios/listar.php">
                            <i class="fas fa-user-friends"></i>
                            <span>Usuarios</span>
                        </a>
                    </li>
                    <li>
                        <a href="../reportes/index.php">
                            <i class="fas fa-chart-bar"></i>
                            <span>Reportes</span>
                        </a>
                    </li>
                    <li>
                        <a href="../../auth/logout.php">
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
                <div class="header-left">
                    <button class="sidebar-toggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1 class="page-title">
                        <i class="fas fa-calendar-alt"></i> 
                        <span>Gestión de Clases</span>
                    </h1>
                </div>
                <div class="header-actions">
                    <a href="crear.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Nueva Clase
                    </a>
                </div>
            </header>
            
            <div class="content">
                <!-- Filtros -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-filter"></i> 
                            <span>Filtros</span>
                        </h2>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="filter-form">
                            <div class="form-row">
                                <div class="form-group" style="flex: 2;">
                                    <div class="input-with-icon">
                                        <i class="fas fa-search"></i>
                                        <input type="text" name="search" placeholder="Buscar clases..." 
                                               class="form-control" value="<?= htmlspecialchars($search) ?>">
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <select name="status" class="form-control">
                                        <option value="activo" <?= $status == 'activo' ? 'selected' : '' ?>>Activas</option>
                                        <option value="inactivo" <?= $status == 'inactivo' ? 'selected' : '' ?>>Inactivas</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <select name="trainer" class="form-control">
                                        <option value="">Todos los entrenadores</option>
                                        <?php foreach ($entrenadores as $entrenador): ?>
                                            <option value="<?= $entrenador['id'] ?>" <?= $trainer == $entrenador['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($entrenador['nombre'] . ' ' . $entrenador['apellidos']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group d-flex align-items-center gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Filtrar
                                    </button>
                                    <a href="listar.php" class="btn btn-outline">
                                        <i class="fas fa-sync-alt"></i> Limpiar
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Lista de clases -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-list"></i> 
                            <span>Lista de Clases</span>
                        </h2>
                        <div class="header-actions">
                            <span class="badge badge-light"><?= count($clases) ?> clases encontradas</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Nombre</th>
                                        <th>Descripción</th>
                                        <th>Entrenador</th>
                                        <th>Dificultad</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($clases)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">No se encontraron clases</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($clases as $clase): ?>
                                            <tr>
                                                <td>
                                                    <div class="font-semibold"><?= htmlspecialchars($clase['nombre']) ?></div>
                                                    <div class="text-small text-muted">Capacidad: <?= $clase['capacidad_max'] ? htmlspecialchars($clase['capacidad_max']) : 'Ilimitada' ?></div>
                                                </td>
                                                <td>
                                                    <?= strlen($clase['descripcion']) > 50 ? 
                                                        htmlspecialchars(substr($clase['descripcion'], 0, 50)) . '...' : 
                                                        htmlspecialchars($clase['descripcion']) ?>
                                                </td>
                                                <td>
                                                    <?= $clase['entrenador_nombre'] ? 
                                                        htmlspecialchars($clase['entrenador_nombre'] . ' ' . $clase['entrenador_apellidos']) : 
                                                        '<span class="text-muted">Sin asignar</span>' ?>
                                                </td>
                                                <td>
                                                    <span class="badge badge-<?= 
                                                        $clase['nivel_dificultad'] == 'avanzado' ? 'danger' : 
                                                        ($clase['nivel_dificultad'] == 'intermedio' ? 'warning' : 'info') ?>">
                                                        <?= $clase['nivel_dificultad'] ? 
                                                            ucfirst(htmlspecialchars($clase['nivel_dificultad'])) : 
                                                            'No especificado' ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge badge-<?= $clase['estado'] == 'activo' ? 'success' : 'warning' ?>">
                                                        <?= ucfirst(htmlspecialchars($clase['estado'])) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <a href="editar.php?id=<?= $clase['id'] ?>" class="btn-icon btn-edit" title="Editar">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="eliminar.php?id=<?= $clase['id'] ?>" class="btn-icon btn-delete" title="Eliminar" onclick="return confirm('¿Estás seguro de eliminar esta clase?')">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </a>
                                                        <a href="horarios.php?id=<?= $clase['id'] ?>" class="btn-icon btn-schedule" title="Horarios">
                                                            <i class="fas fa-clock"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Paginación -->
                        <div class="pagination">
                            <button class="btn btn-outline"><i class="fas fa-chevron-left"></i></button>
                            <button class="btn btn-primary">1</button>
                            <button class="btn btn-outline">2</button>
                            <button class="btn btn-outline">3</button>
                            <button class="btn btn-outline"><i class="fas fa-chevron-right"></i></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle sidebar
        document.querySelector('.sidebar-toggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
            document.querySelector('.main-content').classList.toggle('sidebar-active');
        });

        // Responsive table
        function adjustTable() {
            const tables = document.querySelectorAll('.table');
            tables.forEach(table => {
                const container = table.closest('.table-container');
                if (container && container.scrollWidth > container.clientWidth) {
                    container.classList.add('scrolled');
                } else {
                    container.classList.remove('scrolled');
                }
            });
        }

        window.addEventListener('load', adjustTable);
        window.addEventListener('resize', adjustTable);
    </script>
</body>
</html>