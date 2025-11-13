<?php
require_once '../../../includes/auth.php';
require_once '../../../config/database.php';
requireRole('admin');

$error = '';
$success = '';

// Obtener ID del pago a eliminar
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    header('Location: index.php');
    exit();
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Verificar si el pago existe
    $stmt = $conn->prepare("SELECT id FROM pagos WHERE id = :id");
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        header('Location: index.php');
        exit();
    }
    
    // Eliminar pago
    if (isset($_POST['confirmar'])) {
        $stmt = $conn->prepare("DELETE FROM pagos WHERE id = :id");
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            $success = 'Pago eliminado exitosamente.';
            header('Refresh: 2; URL=index.php');
        } else {
            $error = 'Error al eliminar el pago.';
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
    <title>Eliminar Pago | Gym Platform</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../../../assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include_once '../includes/sidebar.php'; ?>
        
        <div class="main-content">
            <header class="main-header">
                <h1><i class="fas fa-trash-alt"></i> Eliminar Pago</h1>
                <a href="index.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </header>
            
            <div class="content">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Volver a la lista
                    </a>
                <?php elseif ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <h2>Confirmar Eliminación</h2>
                        <p>¿Estás seguro de que deseas eliminar este pago? Esta acción no se puede deshacer.</p>
                        
                        <form action="" method="POST">
                            <div class="form-group">
                                <button type="submit" name="confirmar" class="btn btn-primary" style="background-color: var(--error);">
                                    <i class="fas fa-trash"></i> Confirmar Eliminación
                                </button>
                                <a href="index.php" class="btn btn-outline">
                                    <i class="fas fa-times"></i> Cancelar
                                </a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="../../../assets/js/script.js"></script>
</body>
</html>