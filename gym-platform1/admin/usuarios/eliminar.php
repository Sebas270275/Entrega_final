<?php
require_once '../../includes/auth.php';
requireRole('admin');
require_once '../../config/database.php';

$db = new Database();
$conn = $db->getConnection();

if (!isset($_GET['id'])) {
    header('Location: listar.php');
    exit();
}

$id = $_GET['id'];

// Verificar si el usuario existe
$stmt = $conn->prepare("SELECT id, nombre FROM usuarios WHERE id = ?");
$stmt->execute([$id]);
$usuario = $stmt->fetch();

if (!$usuario) {
    header('Location: listar.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Eliminar usuario
        $stmt = $conn->prepare("DELETE FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['success'] = "Usuario eliminado correctamente";
        header('Location: listar.php');
        exit();
    } catch (PDOException $e) {
        $error = "Error al eliminar el usuario: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eliminar Usuario</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .confirmation-box {
            border-left: 4px solid #dc3545;
            background-color: #f8f9fa;
            padding: 20px;
            margin-bottom: 30px;
            border-radius: 0 4px 4px 0;
        }
        .btn-danger {
            padding: 8px 20px;
        }
        .btn-secondary {
            padding: 8px 20px;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-danger text-white">
                        <h4 class="mb-0"><i class="bi bi-exclamation-triangle-fill me-2"></i>Eliminar Usuario</h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger d-flex align-items-center">
                                <i class="bi bi-exclamation-octagon-fill me-2 fs-4"></i>
                                <div><?= htmlspecialchars($error) ?></div>
                            </div>
                        <?php endif; ?>
                        
                        <div class="confirmation-box mb-4">
                            <h5 class="text-danger"><i class="bi bi-exclamation-circle-fill me-2"></i>Confirmar Eliminación</h5>
                            <p class="mb-1">Estás a punto de eliminar al usuario: <strong><?= htmlspecialchars($usuario['nombre'] ?? '') ?></strong></p>
                            <p class="mb-0">Esta acción es permanente y no se puede deshacer. ¿Estás seguro de continuar?</p>
                        </div>
                        
                        <form method="post" class="d-flex justify-content-between">
                            <a href="listar.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left me-1"></i> Cancelar
                            </a>
                            <button type="submit" class="btn btn-danger">
                                <i class="bi bi-trash-fill me-1"></i> Confirmar Eliminación
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../../includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>