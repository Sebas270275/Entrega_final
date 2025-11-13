<?php
require_once '../includes/auth.php';
requireRole('soporte');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tickets de Soporte - PowerGym</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="../assets/img/favicon.ico">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="profile">
                    <img src="../assets/img/default-profile.jpg" alt="Foto de perfil" class="profile-img">
                    <h3><?php echo htmlspecialchars($_SESSION['user_name'] . ' ' . $_SESSION['user_lastname']); ?></h3>
                    <p>Soporte Técnico</p>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li class="active">
                        <a href="tickets.php">
                            <i class="fas fa-ticket-alt"></i>
                            <span>Tickets</span>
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
                <h1><i class="fas fa-ticket-alt"></i> Tickets de Soporte</h1>
                <div class="header-actions">
                    <a href="#" class="btn-notification">
                        <i class="fas fa-bell"></i>
                        <span class="badge">3</span>
                    </a>
                </div>
            </header>
            
            <div class="content">
                <!-- Filtros -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-filter"></i> Filtros</h2>
                    </div>
                    <div class="card-body">
                        <form class="filter-form">
                            <div class="form-row">
                                <div class="form-group" style="flex: 1; margin-right: 15px;">
                                    <label for="estado">Estado</label>
                                    <select id="estado" name="estado" class="form-control">
                                        <option value="">Todos</option>
                                        <option value="abierto">Abierto</option>
                                        <option value="en_proceso">En Proceso</option>
                                        <option value="resuelto">Resuelto</option>
                                        <option value="cerrado">Cerrado</option>
                                    </select>
                                </div>
                                
                                <div class="form-group" style="flex: 1; margin-right: 15px;">
                                    <label for="prioridad">Prioridad</label>
                                    <select id="prioridad" name="prioridad" class="form-control">
                                        <option value="">Todas</option>
                                        <option value="baja">Baja</option>
                                        <option value="media">Media</option>
                                        <option value="alta">Alta</option>
                                        <option value="critica">Crítica</option>
                                    </select>
                                </div>
                                
                                <div class="form-group" style="flex: 2;">
                                    <label for="busqueda">Buscar</label>
                                    <div style="display: flex;">
                                        <input type="text" id="busqueda" name="busqueda" class="form-control" placeholder="Buscar tickets...">
                                        <button type="submit" class="btn btn-primary" style="margin-left: 10px;">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Lista de tickets -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-list"></i> Lista de Tickets</h2>
                        <div class="header-actions">
                            <button class="btn btn-primary">
                                <i class="fas fa-plus"></i> Nuevo Ticket
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Título</th>
                                        <th>Usuario</th>
                                        <th>Estado</th>
                                        <th>Prioridad</th>
                                        <th>Fecha</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>#1254</td>
                                        <td>Problema con la reserva de clases</td>
                                        <td>usuario23@powergym.com</td>
                                        <td><span class="badge badge-warning">En Proceso</span></td>
                                        <td><span class="badge badge-primary">Media</span></td>
                                        <td>2023-06-14</td>
                                        <td>
                                            <button class="btn-icon"><i class="fas fa-eye"></i></button>
                                            <button class="btn-icon"><i class="fas fa-edit"></i></button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>#1253</td>
                                        <td>Error en el pago de membresía</td>
                                        <td>usuario45@powergym.com</td>
                                        <td><span class="badge badge-success">Resuelto</span></td>
                                        <td><span class="badge badge-danger">Alta</span></td>
                                        <td>2023-06-13</td>
                                        <td>
                                            <button class="btn-icon"><i class="fas fa-eye"></i></button>
                                            <button class="btn-icon"><i class="fas fa-edit"></i></button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>#1252</td>
                                        <td>Consulta sobre horarios</td>
                                        <td>usuario12@powergym.com</td>
                                        <td><span class="badge badge-info">Abierto</span></td>
                                        <td><span class="badge badge-secondary">Baja</span></td>
                                        <td>2023-06-12</td>
                                        <td>
                                            <button class="btn-icon"><i class="fas fa-eye"></i></button>
                                            <button class="btn-icon"><i class="fas fa-edit"></i></button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>#1251</td>
                                        <td>Problema con la app móvil</td>
                                        <td>usuario67@powergym.com</td>
                                        <td><span class="badge badge-danger">Cerrado</span></td>
                                        <td><span class="badge badge-danger">Alta</span></td>
                                        <td>2023-06-10</td>
                                        <td>
                                            <button class="btn-icon"><i class="fas fa-eye"></i></button>
                                            <button class="btn-icon"><i class="fas fa-edit"></i></button>
                                        </td>
                                    </tr>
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

    <script src="../assets/js/main.js"></script>
</body>
</html>