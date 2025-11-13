<!-- Sidebar Premium -->
<nav id="sidebar" class="sidebar bg-dark text-white">
    <div class="sidebar-header d-flex align-items-center justify-content-between p-3">
        <h3 class="mb-0">
            <i class="fas fa-dumbbell me-2" style="background: linear-gradient(135deg, var(--primary), var(--accent)); -webkit-background-clip: text; background-clip: text; color: transparent;"></i>
            <span style="background: linear-gradient(135deg, var(--primary), var(--accent)); -webkit-background-clip: text; background-clip: text; color: transparent;">PowerGym</span>
        </h3>
        <button id="sidebarCollapse" class="btn btn-sm btn-outline-light d-md-none">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="sidebar-content position-relative">
        <ul class="nav flex-column">
            <!-- Dashboard para todos los roles -->
            <li class="nav-item">
                <a class="nav-link d-flex align-items-center py-2 px-3" href="../admin/dashboard.php">
                    <i class="fas fa-tachometer-alt me-3"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            
            <!-- Menú según rol -->
            <?php if (isAdmin()): ?>
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center py-2 px-3 active" href="../admin/usuarios/listar.php">
                        <i class="fas fa-users me-3"></i>
                        <span>Usuarios</span>
                        <span class="badge bg-primary ms-auto">3</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center py-2 px-3" href="../admin/entrenadores/index.php">
                        <i class="fas fa-user-tie me-3"></i>
                        <span>Entrenadores</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center py-2 px-3" href="../admin/clases/index.php">
                        <i class="fas fa-dumbbell me-3"></i>
                        <span>Clases</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center py-2 px-3" href="../admin/pagos/index.php">
                        <i class="fas fa-money-bill-wave me-3"></i>
                        <span>Pagos</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center py-2 px-3" href="../admin/reportes/index.php">
                        <i class="fas fa-chart-bar me-3"></i>
                        <span>Reportes</span>
                    </a>
                </li>
            <?php elseif (isEntrenador()): ?>
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center py-2 px-3" href="../entrenador/sesiones.php">
                        <i class="fas fa-calendar-alt me-3"></i>
                        <span>Sesiones</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center py-2 px-3" href="../entrenador/contenidos.php">
                        <i class="fas fa-file-alt me-3"></i>
                        <span>Contenidos</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center py-2 px-3" href="../entrenador/progreso_clientes.php">
                        <i class="fas fa-chart-line me-3"></i>
                        <span>Progreso Clientes</span>
                    </a>
                </li>
            <?php elseif (isUsuario()): ?>
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center py-2 px-3" href="../usuario/calendario.php">
                        <i class="fas fa-calendar-alt me-3"></i>
                        <span>Calendario</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center py-2 px-3" href="../usuario/reservas.php">
                        <i class="fas fa-clipboard-list me-3"></i>
                        <span>Mis Reservas</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center py-2 px-3" href="../usuario/progreso.php">
                        <i class="fas fa-chart-line me-3"></i>
                        <span>Mi Progreso</span>
                    </a>
                </li>
            <?php elseif (isSoporte()): ?>
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center py-2 px-3" href="../soporte/tickets.php">
                        <i class="fas fa-ticket-alt me-3"></i>
                        <span>Tickets</span>
                        <span class="badge bg-danger ms-auto">5</span>
                    </a>
                </li>
            <?php endif; ?>
            
            <!-- Perfil común a todos -->
            <li class="nav-item">
                <a class="nav-link d-flex align-items-center py-2 px-3" href="../usuario/perfil.php">
                    <i class="fas fa-user me-3"></i>
                    <span>Mi Perfil</span>
                </a>
            </li>
        </ul>
        
        <!-- Soporte Premium -->
        <div class="sidebar-footer p-3">
            <div class="card bg-primary text-white border-0" style="background: linear-gradient(135deg, var(--primary), var(--accent)) !important;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center mb-2">
                        <i class="fas fa-headset me-2 fs-4"></i>
                        <h6 class="mb-0">Soporte Premium</h6>
                    </div>
                    <p class="small mb-3">Asistencia prioritaria 24/7 para todos nuestros usuarios.</p>
                    <a href="../soporte/contacto.php" class="btn btn-sm btn-light w-100">
                        <i class="fas fa-envelope me-1"></i> Contactar
                    </a>
                </div>
            </div>
        </div>
    </div>
</nav>

<style>
    /* Estilos premium para el sidebar */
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
    }
    
    .sidebar-header h3 {
        font-size: 1.3rem;
        font-weight: 600;
        letter-spacing: 0.5px;
    }
    
    .sidebar-content {
        height: calc(100vh - 70px);
        display: flex;
        flex-direction: column;
        padding: 10px;
    }
    
    .sidebar-footer {
        margin-top: auto;
        padding: 15px;
    }
    
    .nav-link {
        color: rgba(255, 255, 255, 0.8);
        border-radius: 8px;
        margin: 4px 0;
        transition: var(--transition);
        font-size: 0.9rem;
        font-weight: 500;
        position: relative;
        overflow: hidden;
    }
    
    .nav-link:hover {
        background: rgba(255, 255, 255, 0.1);
        color: white;
        transform: translateX(5px);
    }
    
    .nav-link.active {
        background: linear-gradient(90deg, rgba(58, 134, 255, 0.2), transparent);
        color: white;
        font-weight: 600;
        border-left: 3px solid var(--primary);
    }
    
    .nav-link.active::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        height: 100%;
        width: 3px;
        background: linear-gradient(180deg, var(--primary), var(--accent));
    }
    
    .nav-link i {
        width: 20px;
        text-align: center;
        font-size: 1rem;
    }
    
    .badge {
        font-size: 0.7rem;
        font-weight: 600;
        padding: 4px 8px;
        border-radius: 20px;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .sidebar {
            margin-left: -280px;
        }
        
        .sidebar.active {
            margin-left: 0;
            box-shadow: 5px 0 15px rgba(0, 0, 0, 0.3);
        }
    }
</style>

<script>
    // Toggle sidebar en móviles
    document.getElementById('sidebarCollapse').addEventListener('click', function() {
        document.getElementById('sidebar').classList.toggle('active');
    });
    
    // Cerrar sidebar al hacer clic en un enlace (en móviles)
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth < 768) {
                document.getElementById('sidebar').classList.remove('active');
            }
        });
    });
    
    // Efecto hover mejorado
    document.querySelectorAll('.nav-item').forEach(item => {
        item.addEventListener('mouseenter', function() {
            this.querySelector('.nav-link').style.transform = 'translateX(5px)';
        });
        
        item.addEventListener('mouseleave', function() {
            if (!this.querySelector('.nav-link').classList.contains('active')) {
                this.querySelector('.nav-link').style.transform = 'translateX(0)';
            }
        });
    });
</script>