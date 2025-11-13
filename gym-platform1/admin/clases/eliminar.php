<?php
require_once '../../includes/auth.php';
require_once '../../config/database.php';
requireRole('admin');

$error = '';
$success = '';

// Validar y sanitizar el ID
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    $_SESSION['error'] = 'ID de clase inválido.';
    header('Location: listar.php'); // CAMBIADO: index.php -> listar.php
    exit();
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Verificar si la clase existe
    $stmt = $conn->prepare("SELECT id, nombre, descripcion FROM clases WHERE id = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    
    $clase = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$clase) {
        $_SESSION['error'] = 'La clase solicitada no existe.';
        header('Location: listar.php'); // CAMBIADO: index.php -> listar.php
        exit();
    }
    
    // Verificar dependencias antes de eliminar
    $checkDependencies = false;
    $dependencies = [];
    
    // Verificar horarios asociados
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM horarios_clases WHERE clase_id = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $horariosCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($horariosCount > 0) {
        $checkDependencies = true;
        $dependencies[] = "$horariosCount horario(s) programado(s)";
    }
    
    // Verificar reservas asociadas
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM reservas WHERE horario_clase_id IN (SELECT id FROM horarios_clases WHERE clase_id = :id)");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $reservasCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($reservasCount > 0) {
        $checkDependencies = true;
        $dependencies[] = "$reservasCount reserva(s) activa(s)";
    }
    
    // Procesar eliminación si no hay dependencias
    if (!$checkDependencies && isset($_POST['confirmar'])) {
        $conn->beginTransaction();
        
        try {
            $stmt = $conn->prepare("DELETE FROM clases WHERE id = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                $conn->commit();
                $_SESSION['success'] = "Clase '{$clase['nombre']}' eliminada exitosamente.";
                header('Location: listar.php'); // CAMBIADO: index.php -> listar.php
                exit();
            } else {
                throw new Exception('Error al ejecutar la eliminación.');
            }
        } catch (Exception $e) {
            $conn->rollBack();
            $error = 'Error al eliminar la clase: ' . $e->getMessage();
        }
    } elseif ($checkDependencies) {
        $error = 'No se puede eliminar la clase porque tiene dependencias asociadas.';
    }
    
} catch (PDOException $e) {
    $error = 'Error de conexión a la base de datos: ' . $e->getMessage();
    error_log("Error en eliminar.php: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eliminar Clase | Gym Platform</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../../../assets/css/style.css">
    <style>
        .delete-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
        }

        .delete-header {
            text-align: center;
            margin-bottom: 3rem;
            animation: fadeInDown 0.5s ease;
        }

        .delete-header h1 {
            font-size: 2rem;
            color: #1a202c;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
        }

        .delete-header .icon-wrapper {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
        }

        .delete-header p {
            color: #64748b;
            font-size: 1rem;
        }

        /* Alert Styles */
        .alert {
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            gap: 1rem;
            animation: fadeIn 0.5s ease;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .alert-error {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            border: 2px solid #fecaca;
        }

        .alert-icon {
            width: 48px;
            height: 48px;
            background: #ef4444;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .alert-content {
            flex: 1;
        }

        .alert-content h3 {
            color: #dc2626;
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
        }

        .alert-content p {
            color: #991b1b;
            margin-bottom: 1rem;
        }

        .dependencies-list {
            background: white;
            border-radius: 12px;
            padding: 1rem;
            margin-top: 1rem;
        }

        .dependencies-list strong {
            color: #dc2626;
            display: block;
            margin-bottom: 0.5rem;
        }

        .dependencies-list ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .dependencies-list li {
            padding: 0.5rem;
            margin: 0.25rem 0;
            background: #fef2f2;
            border-radius: 8px;
            color: #991b1b;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .dependencies-list li:before {
            content: "•";
            color: #ef4444;
            font-weight: bold;
            font-size: 1.5rem;
        }

        .alert-actions {
            margin-top: 1rem;
            display: flex;
            gap: 1rem;
        }

        /* Confirmation Card */
        .confirmation-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
            overflow: hidden;
            animation: fadeInUp 0.5s ease;
        }

        .card-header {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            padding: 2rem;
            border-bottom: 2px solid #fecaca;
        }

        .card-header h2 {
            color: #dc2626;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            margin: 0;
        }

        .card-body {
            padding: 2rem;
        }

        /* Warning Message */
        .warning-message {
            background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
            border: 2px solid #fde68a;
            border-radius: 16px;
            padding: 1.5rem;
            display: flex;
            gap: 1.5rem;
            align-items: start;
            margin-bottom: 2rem;
        }

        .warning-message i {
            font-size: 2.5rem;
            color: #f59e0b;
            flex-shrink: 0;
        }

        .warning-message h3 {
            color: #92400e;
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
        }

        .warning-message p {
            color: #78350f;
            margin: 0;
        }

        /* Item Details */
        .item-details {
            background: #f8fafc;
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .item-details h4 {
            color: #1e293b;
            font-size: 1.1rem;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #e2e8f0;
        }

        .detail-item {
            display: grid;
            grid-template-columns: 150px 1fr;
            gap: 1rem;
            padding: 0.75rem;
            margin: 0.5rem 0;
            background: white;
            border-radius: 10px;
            transition: transform 0.2s ease;
        }

        .detail-item:hover {
            transform: translateX(5px);
        }

        .detail-item label {
            font-weight: 600;
            color: #475569;
        }

        .detail-item span {
            color: #1e293b;
        }

        /* Form Actions */
        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }

        .btn {
            padding: 1rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 1rem;
        }

        .btn-lg {
            padding: 1.25rem 2.5rem;
            font-size: 1.1rem;
        }

        .btn-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.4);
        }

        .btn-outline {
            background: white;
            color: #64748b;
            border: 2px solid #e2e8f0;
        }

        .btn-outline:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            transform: translateY(-2px);
        }

        .btn-warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3);
        }

        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(245, 158, 11, 0.4);
        }

        /* Back Button */
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: #64748b;
            text-decoration: none;
            font-weight: 500;
            margin-bottom: 2rem;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .back-button:hover {
            background: #f8fafc;
            color: #1e293b;
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .delete-container {
                padding: 1rem;
            }

            .detail-item {
                grid-template-columns: 1fr;
                gap: 0.5rem;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }

            .warning-message {
                flex-direction: column;
                text-align: center;
            }

            .alert {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="main-content">
            <div class="delete-container">
                <a href="listar.php" class="back-button">
                    <i class="fas fa-arrow-left"></i> Volver al Listado
                </a>

                <div class="delete-header">
                    <div class="icon-wrapper">
                        <i class="fas fa-trash-alt"></i>
                    </div>
                    <h1>Eliminar Clase</h1>
                    <p>Gestión de eliminación de clases del sistema</p>
                </div>
                
                <!-- Alertas -->
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <div class="alert-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="alert-content">
                            <h3>Error al Eliminar</h3>
                            <p><?php echo htmlspecialchars($error); ?></p>
                            <?php if (!empty($dependencies)): ?>
                                <div class="dependencies-list">
                                    <strong>Dependencias encontradas:</strong>
                                    <ul>
                                        <?php foreach ($dependencies as $dependency): ?>
                                            <li><?php echo htmlspecialchars($dependency); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <div class="alert-actions">
                                    <a href="gestionar_horarios.php?clase_id=<?php echo $id; ?>" class="btn btn-warning">
                                        <i class="fas fa-calendar-alt"></i> Gestionar Horarios
                                    </a>
                                    <a href="listar.php" class="btn btn-outline"> <!-- CAMBIADO: index.php -> listar.php -->
                                        <i class="fas fa-arrow-left"></i> Volver
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Formulario de confirmación -->
                <?php if (!$error && !$checkDependencies && !isset($_POST['confirmar'])): ?>
                    <div class="confirmation-card">
                        <div class="card-header">
                            <h2>
                                <i class="fas fa-exclamation-triangle"></i>
                                Confirmar Eliminación
                            </h2>
                        </div>
                        <div class="card-body">
                            <div class="warning-message">
                                <i class="fas fa-trash"></i>
                                <div>
                                    <h3>¿Está seguro de eliminar esta clase?</h3>
                                    <p>Esta acción es permanente y no se puede deshacer. Todos los datos asociados se perderán definitivamente.</p>
                                </div>
                            </div>
                            
                            <div class="item-details">
                                <h4><i class="fas fa-info-circle"></i> Información de la Clase</h4>
                                <div class="detail-item">
                                    <label><i class="fas fa-tag"></i> Nombre:</label>
                                    <span><?php echo htmlspecialchars($clase['nombre']); ?></span>
                                </div>
                                <?php if (!empty($clase['descripcion'])): ?>
                                <div class="detail-item">
                                    <label><i class="fas fa-align-left"></i> Descripción:</label>
                                    <span><?php echo htmlspecialchars($clase['descripcion']); ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="detail-item">
                                    <label><i class="fas fa-hashtag"></i> ID:</label>
                                    <span>#<?php echo $id; ?></span>
                                </div>
                            </div>
                            
                            <form action="" method="POST" class="confirmation-form">
                                <div class="form-actions">
                                    <button type="submit" name="confirmar" class="btn btn-danger btn-lg">
                                        <i class="fas fa-trash"></i> Eliminar Permanentemente
                                    </button>
                                    <a href="listar.php" class="btn btn-outline btn-lg"> <!-- CAMBIADO: index.php -> listar.php -->
                                        <i class="fas fa-times"></i> Cancelar
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="../../../assets/js/script.js"></script>
</body>
</html>