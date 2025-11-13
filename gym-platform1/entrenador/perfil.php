<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
requireRole('entrenador');

$error = '';
$success = '';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Obtener datos del entrenador
    $stmt = $conn->prepare("SELECT * FROM entrenadores WHERE id = :id");
    $stmt->bindParam(':id', $_SESSION['user_id']);
    $stmt->execute();
    
    $entrenador = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$entrenador) {
        header('Location: dashboard.php');
        exit();
    }
    
    // Procesar actualización de perfil
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nombre = trim($_POST['nombre']);
        $apellidos = trim($_POST['apellidos']);
        $telefono = trim($_POST['telefono']);
        $especialidad = trim($_POST['especialidad']);
        $certificaciones = trim($_POST['certificaciones']);
        $experiencia = trim($_POST['experiencia']);
        $biografia = trim($_POST['biografia']);
        
        // Manejo de la foto de perfil
        $foto_perfil = $entrenador['foto_perfil'];
        
        if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['foto_perfil'];
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array(strtolower($ext), $allowed)) {
                $upload_dir = '../../assets/img/profiles/';
                $filename = 'entrenador_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
                $destination = $upload_dir . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    // Eliminar la foto anterior si existe
                    if ($foto_perfil && file_exists($upload_dir . $foto_perfil)) {
                        unlink($upload_dir . $foto_perfil);
                    }
                    $foto_perfil = $filename;
                } else {
                    $error = 'Error al subir la imagen.';
                }
            } else {
                $error = 'Formato de imagen no permitido. Use JPG, PNG o GIF.';
            }
        }
        
        if (empty($error)) {
            $sql = "UPDATE entrenadores SET 
                    nombre = :nombre,
                    apellidos = :apellidos,
                    telefono = :telefono,
                    especialidad = :especialidad,
                    certificaciones = :certificaciones,
                    experiencia = :experiencia,
                    biografia = :biografia,
                    foto_perfil = :foto_perfil
                    WHERE id = :id";
            
            $stmt = $conn->prepare($sql);
            
            $stmt->bindParam(':nombre', $nombre);
            $stmt->bindParam(':apellidos', $apellidos);
            $stmt->bindParam(':telefono', $telefono);
            $stmt->bindParam(':especialidad', $especialidad);
            $stmt->bindParam(':certificaciones', $certificaciones);
            $stmt->bindParam(':experiencia', $experiencia);
            $stmt->bindParam(':biografia', $biografia);
            $stmt->bindParam(':foto_perfil', $foto_perfil);
            $stmt->bindParam(':id', $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $success = 'Perfil actualizado exitosamente.';
                // Actualizar datos mostrados
                $entrenador = array_merge($entrenador, $_POST);
                $entrenador['foto_perfil'] = $foto_perfil;
            } else {
                $error = 'Error al actualizar el perfil.';
            }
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
    <title>Mi Perfil | PowerGym</title>
    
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
        
        /* ========== Tarjetas Generales ========== */
        .card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 2rem;
            overflow: hidden;
            transition: var(--transition);
        }
        
        .card:hover {
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .card-header h2 {
            font-size: 1.25rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            margin: 0;
        }
        
        .card-header i {
            margin-right: 0.75rem;
            color: var(--secondary-dark);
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
            padding: 1.5rem;
        }
        
        /* ========== Formulario de Perfil ========== */
        .profile-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
        }
        
        .profile-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            padding: 2rem;
            text-align: center;
            color: white;
        }
        
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 1rem;
            transition: var(--transition);
        }
        
        .profile-avatar:hover {
            transform: scale(1.05);
            border-color: var(--secondary);
        }
        
        .avatar-placeholder {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: bold;
            color: white;
            margin: 0 auto 1rem;
            border: 4px solid rgba(255, 255, 255, 0.2);
        }
        
        .profile-name {
            font-size: 1.5rem;
            font-weight: 600;
            margin: 0.5rem 0 0.25rem;
        }
        
        .profile-specialty {
            font-size: 1rem;
            color: rgba(255, 255, 255, 0.8);
            margin: 0;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-primary);
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid rgba(0, 0, 0, 0.1);
            border-radius: var(--border-radius);
            font-family: 'Poppins', sans-serif;
            font-size: 0.9375rem;
            transition: var(--transition);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(26, 35, 126, 0.1);
        }
        
        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }
        
        .file-upload {
            position: relative;
            display: inline-block;
            width: 100%;
        }
        
        .file-upload-input {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .file-upload-label {
            display: block;
            padding: 0.75rem 1rem;
            background-color: rgba(0, 0, 0, 0.03);
            border: 1px dashed rgba(0, 0, 0, 0.1);
            border-radius: var(--border-radius);
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .file-upload-label:hover {
            background-color: rgba(0, 0, 0, 0.05);
            border-color: var(--primary);
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius);
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            font-family: 'Poppins', sans-serif;
            font-size: 0.9375rem;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--box-shadow);
        }
        
        .btn i {
            margin-right: 0.5rem;
        }
        
        /* ========== Alertas ========== */
        .alert {
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
        }
        
        .alert-error {
            background-color: rgba(213, 0, 0, 0.1);
            border-left: 4px solid var(--error);
            color: var(--error);
        }
        
        .alert-success {
            background-color: rgba(0, 200, 83, 0.1);
            border-left: 4px solid var(--success);
            color: var(--success);
        }
        
        .alert i {
            margin-right: 0.75rem;
            font-size: 1.25rem;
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
            
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 576px) {
            .main-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .card-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .card-header h2 {
                margin-bottom: 0.5rem;
            }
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
                    <li>
                        <a href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="active">
                        <a href="perfil.php">
                            <i class="fas fa-user"></i>
                            <span>Mi Perfil</span>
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
                    <li>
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
                <h1><i class="fas fa-user"></i> Mi Perfil</h1>
                <div class="header-actions">
                    <span class="current-date"><?php echo date('l, j F Y'); ?></span>
                </div>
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
                
                <div class="card profile-card">
                    <form action="" method="POST" enctype="multipart/form-data">
                        <div class="profile-header">
                            <?php if ($entrenador['foto_perfil']): ?>
                                <img src="../../assets/img/profiles/<?php echo htmlspecialchars($entrenador['foto_perfil']); ?>" 
                                     alt="Foto de perfil" class="profile-avatar">
                            <?php else: ?>
                                <div class="avatar-placeholder">
                                    <?php echo substr($entrenador['nombre'], 0, 1) . substr($entrenador['apellidos'], 0, 1); ?>
                                </div>
                            <?php endif; ?>
                            
                            <h2 class="profile-name"><?php echo htmlspecialchars($entrenador['nombre']) . ' ' . htmlspecialchars($entrenador['apellidos']); ?></h2>
                            <p class="profile-specialty"><?php echo htmlspecialchars($entrenador['especialidad']); ?></p>
                        </div>
                        
                        <div class="card-body">
                            <div class="card-header">
                                <h2><i class="fas fa-id-card"></i> Información Personal</h2>
                            </div>
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label" for="nombre">Nombre</label>
                                    <input type="text" id="nombre" name="nombre" class="form-control" 
                                           value="<?php echo htmlspecialchars($entrenador['nombre']); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="apellidos">Apellidos</label>
                                    <input type="text" id="apellidos" name="apellidos" class="form-control" 
                                           value="<?php echo htmlspecialchars($entrenador['apellidos']); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="email">Correo Electrónico</label>
                                    <input type="email" id="email" class="form-control" 
                                           value="<?php echo htmlspecialchars($entrenador['email']); ?>" disabled>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="telefono">Teléfono</label>
                                    <input type="tel" id="telefono" name="telefono" class="form-control" 
                                           value="<?php echo htmlspecialchars($entrenador['telefono']); ?>">
                                </div>
                            </div>
                            
                            <div class="card-header">
                                <h2><i class="fas fa-certificate"></i> Información Profesional</h2>
                            </div>
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label" for="especialidad">Especialidad</label>
                                    <input type="text" id="especialidad" name="especialidad" class="form-control" 
                                           value="<?php echo htmlspecialchars($entrenador['especialidad']); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="experiencia">Experiencia (años)</label>
                                    <input type="number" id="experiencia" name="experiencia" class="form-control" 
                                           value="<?php echo htmlspecialchars($entrenador['experiencia']); ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="certificaciones">Certificaciones</label>
                                <textarea id="certificaciones" name="certificaciones" class="form-control" rows="3"><?php echo htmlspecialchars($entrenador['certificaciones']); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="biografia">Biografía</label>
                                <textarea id="biografia" name="biografia" class="form-control" rows="5"><?php echo htmlspecialchars($entrenador['biografia']); ?></textarea>
                            </div>
                            
                            <div class="card-header">
                                <h2><i class="fas fa-camera"></i> Foto de Perfil</h2>
                            </div>
                            
                            <div class="form-group">
                                <div class="file-upload">
                                    <input type="file" id="foto_perfil" name="foto_perfil" class="file-upload-input" accept="image/*">
                                    <label for="foto_perfil" class="file-upload-label">
                                        <i class="fas fa-upload me-2"></i> Seleccionar nueva imagen
                                    </label>
                                </div>
                                <small class="text-muted">Formatos permitidos: JPG, PNG, GIF. Tamaño máximo: 5MB</small>
                            </div>
                            
                            <div class="form-group" style="margin-top: 2rem;">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Guardar Cambios
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
    
    <script>
        // Mostrar fecha actual
        document.addEventListener('DOMContentLoaded', function() {
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            document.querySelector('.current-date').textContent = new Date().toLocaleDateString('es-ES', options);
        });
    </script>
</body>
</html>