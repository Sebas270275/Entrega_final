<?php
require_once '../../includes/auth.php';
require_once '../../config/database.php';
requireRole('admin');

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Obtener lista de entrenadores
    $stmt = $conn->query("SELECT * FROM entrenadores ORDER BY nombre, apellidos");
    $entrenadores = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Error de conexión: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Entrenadores | Gym Platform</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../../assets/css/style.css">
    <style>
        :root {
            --primary: #3a86ff;
            --primary-dark: #2667cc;
            --secondary: #8338ec;
            --dark: #212529;
            --light: #f8f9fa;
            --danger: #ff006e;
            --success: #06d6a0;
            --warning: #ffbe0b;
            --gray: #6c757d;
            --gray-light: #e9ecef;
            --sidebar-width: 280px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background-color: #f5f7fa;
            color: var(--dark);
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--dark), #1a1e21);
            color: white;
            height: 100vh;
            position: fixed;
            padding: 20px 0;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
            z-index: 1000;
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 20px;
        }
        
        .sidebar-header h3 {
            color: white;
            display: flex;
            align-items: center;
            font-weight: 600;
        }
        
        .sidebar-header h3 i {
            margin-right: 10px;
            color: var(--primary);
        }
        
        .sidebar-menu {
            padding: 0 15px;
        }
        
        .sidebar-menu ul {
            list-style: none;
        }
        
        .sidebar-menu li {
            margin-bottom: 5px;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        .sidebar-menu a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .sidebar-menu .menu-title {
            color: rgba(255, 255, 255, 0.5);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 20px 0 10px 15px;
            font-weight: 600;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 30px;
            transition: all 0.3s;
        }
        
        .main-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--gray-light);
        }
        
        .main-header h1 {
            color: var(--dark);
            font-weight: 600;
            display: flex;
            align-items: center;
        }
        
        .main-header h1 i {
            margin-right: 15px;
            color: var(--primary);
        }
        
        /* Cards */
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            border: none;
            overflow: hidden;
        }
        
        .card-header {
            padding: 20px;
            border-bottom: 1px solid var(--gray-light);
            background: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header h2 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
        }
        
        .card-body {
            padding: 20px;
        }
        
        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 20px;
            border-radius: 5px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            font-size: 14px;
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
            box-shadow: 0 4px 8px rgba(58, 134, 255, 0.3);
        }
        
        .btn-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background-color: transparent;
            color: var(--gray);
            transition: all 0.3s;
            text-decoration: none;
            margin: 0 3px;
        }
        
        .btn-icon:hover {
            background-color: var(--gray-light);
            color: var(--dark);
        }
        
        .btn-icon.edit:hover {
            color: var(--primary);
        }
        
        .btn-icon.delete:hover {
            color: var(--danger);
        }
        
        /* Tables */
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th {
            background-color: var(--gray-light);
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 2px solid var(--gray-light);
        }
        
        .table td {
            padding: 15px;
            border-bottom: 1px solid var(--gray-light);
            vertical-align: middle;
        }
        
        .table tr:last-child td {
            border-bottom: none;
        }
        
        .table tr:hover td {
            background-color: rgba(58, 134, 255, 0.05);
        }
        
        /* Badges */
        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            text-transform: capitalize;
        }
        
        .badge-success {
            background-color: rgba(6, 214, 160, 0.1);
            color: var(--success);
        }
        
        .badge-secondary {
            background-color: rgba(108, 117, 125, 0.1);
            color: var(--gray);
        }
        
        /* Alerts */
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        
        .alert i {
            margin-right: 10px;
            font-size: 20px;
        }
        
        .alert-error {
            background-color: rgba(255, 0, 110, 0.1);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .main-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .main-header .btn {
                margin-top: 15px;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h3><i class="fas fa-dumbbell"></i> Gym Platform</h3>
        </div>
        <div class="sidebar-menu">
            <ul>
                <li class="menu-title">Principal</li>
                <li><a href="../dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                
                <li class="menu-title">Gestión</li>
                <li><a href="../usuarios/listar.php"><i class="fas fa-users"></i> Clientes</a></li>
                <li><a href="listar.php" class="active"><i class="fas fa-user-tie"></i> Entrenadores</a></li>
                <li><a href="../clases/listar.php"><i class="fas fa-calendar-alt"></i> Clases</a></li>
                <li><a href="../../includes/logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
            </ul>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <header class="main-header">
            <h1><i class="fas fa-user-tie"></i> Gestión de Entrenadores</h1>
            <a href="crear.php" class="btn btn-primary">
                <i class="fas fa-user-plus"></i> Nuevo Entrenador
            </a>
        </header>
        
        <div class="content">
            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h2>Listado de Entrenadores</h2>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Email</th>
                                    <th>Especialidad</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($entrenadores as $entrenador): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($entrenador['nombre'] . ' ' . $entrenador['apellidos']); ?></td>
                                        <td><?php echo htmlspecialchars($entrenador['email']); ?></td>
                                        <td><?php echo htmlspecialchars($entrenador['especialidad']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $entrenador['estado'] == 'activo' ? 'badge-success' : 'badge-secondary'; ?>">
                                                <?php echo ucfirst($entrenador['estado']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="editar.php?id=<?php echo $entrenador['id']; ?>" class="btn-icon edit" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="eliminar.php?id=<?php echo $entrenador['id']; ?>" class="btn-icon delete" title="Eliminar">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../../../assets/js/script.js"></script>
    <script>
        // Toggle sidebar on mobile
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggle = document.createElement('div');
            sidebarToggle.className = 'sidebar-toggle';
            sidebarToggle.innerHTML = '<i class="fas fa-bars"></i>';
            sidebarToggle.style.position = 'fixed';
            sidebarToggle.style.top = '20px';
            sidebarToggle.style.left = '20px';
            sidebarToggle.style.zIndex = '999';
            sidebarToggle.style.fontSize = '24px';
            sidebarToggle.style.cursor = 'pointer';
            sidebarToggle.style.display = 'none';
            sidebarToggle.style.color = 'var(--primary)';
            sidebarToggle.style.backgroundColor = 'white';
            sidebarToggle.style.width = '40px';
            sidebarToggle.style.height = '40px';
            sidebarToggle.style.borderRadius = '50%';
            sidebarToggle.style.display = 'flex';
            sidebarToggle.style.alignItems = 'center';
            sidebarToggle.style.justifyContent = 'center';
            sidebarToggle.style.boxShadow = '0 2px 10px rgba(0,0,0,0.1)';
            
            document.body.appendChild(sidebarToggle);
            
            sidebarToggle.addEventListener('click', function() {
                document.querySelector('.sidebar').classList.toggle('active');
            });
            
            // Hide sidebar toggle on larger screens
            function handleResize() {
                if (window.innerWidth > 768) {
                    sidebarToggle.style.display = 'none';
                } else {
                    sidebarToggle.style.display = 'flex';
                }
            }
            
            window.addEventListener('resize', handleResize);
            handleResize();
        });
    </script>
</body>
</html>