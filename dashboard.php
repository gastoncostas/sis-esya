<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$auth = new Auth();

if (!$auth->isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$user = $auth->getUserInfo();
$db = new Database();
$conn = $db->getConnection();

// Función para verificar si una tabla existe
function tableExists($conn, $tableName)
{
    $result = $conn->query("SHOW TABLES LIKE '$tableName'");
    return $result->num_rows > 0;
}

// Función segura para contar registros
function safeCount($conn, $table, $where = '')
{
    if (!tableExists($conn, $table)) {
        return 0;
    }

    try {
        $query = "SELECT COUNT(*) as total FROM $table";
        if (!empty($where)) {
            $query .= " WHERE $where";
        }

        $result = $conn->query($query);
        if ($result) {
            return $result->fetch_assoc()['total'];
        }
        return 0;
    } catch (Exception $e) {
        error_log("Error counting records from $table: " . $e->getMessage());
        return 0;
    }
}

// Obtener estadísticas de manera segura - CORREGIDO
$stats = [
    'cursantes' => safeCount($conn, 'cursantes', "estado = 'CURSANTE'"),
    'activos' => safeCount($conn, 'cursantes', "sit_revista = 'ACTIVO'"),
    'asistencias_hoy' => 0
];

// Asistencias de hoy (solo si la tabla existe) - CORREGIDO
if (tableExists($conn, 'asistencias')) {
    $today = date('Y-m-d');
    // Contar solo los registros donde presente = 1 (true)
    $stats['asistencias_hoy'] = safeCount($conn, 'asistencias', "fecha = '$today' AND presente = 1");

    // Asegurar que no supere el total de cursantes
    if ($stats['asistencias_hoy'] > $stats['cursantes']) {
        $stats['asistencias_hoy'] = $stats['cursantes'];
    }
}

// Calcular ausentes
$stats['ausentes_hoy'] = $stats['cursantes'] - $stats['asistencias_hoy'];

// Verificar si es necesario crear tablas básicas - CORREGIDO
$tablesToCheck = ['cursantes', 'asistencias', 'materias']; // Cambiado de 'aspirantes' a 'cursantes'
$missingTables = [];

foreach ($tablesToCheck as $table) {
    if (!tableExists($conn, $table)) {
        $missingTables[] = $table;
    }
}

// Si el usuario es admin y faltan tablas, mostrar alerta
$showSetupAlert = (!empty($missingTables) && $user['rol'] === 'admin');
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#e6f2ff',
                            100: '#cce5ff',
                            200: '#99cbff',
                            300: '#66b0ff',
                            400: '#3396ff',
                            500: '#007cff', // Azul principal
                            600: '#0063cc',
                            700: '#004a99',
                            800: '#003266', // Azul oscuro
                            900: '#001933', // Azul muy oscuro
                        },
                        accent: {
                            50: '#e6f7ff',
                            100: '#b3e5ff',
                            200: '#80d4ff',
                            300: '#4dc2ff',
                            400: '#1ab0ff',
                            500: '#0095e6', // Azul turquesa
                            600: '#0077b3',
                            700: '#005980',
                            800: '#003b4d',
                            900: '#001d26',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'Inter', 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #001933 0%, #00264d 100%);
            min-height: 100vh;
        }

        .glass-effect {
            background: rgba(0, 38, 77, 0.7);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .action-btn {
            transition: all 0.2s ease;
        }

        .action-btn:hover {
            transform: scale(1.15);
            filter: brightness(1.2);
        }

        .glow {
            box-shadow: 0 0 15px rgba(0, 122, 255, 0.4);
        }

        .search-input:focus {
            box-shadow: 0 0 0 3px rgba(0, 122, 255, 0.3);
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-in {
            animation: fadeIn 0.5s ease-out forwards;
        }

        .delay-1 {
            animation-delay: 0.1s;
        }

        .delay-2 {
            animation-delay: 0.2s;
        }

        .delay-3 {
            animation-delay: 0.3s;
        }

        .info-box {
            background: rgba(0, 38, 77, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            min-height: 2.75rem;
            display: flex;
            align-items: center;
        }

        .form-label {
            color: #a0aec0;
            font-weight: 600;
            margin-bottom: 0.5rem;
            display: block;
        }

        .required::after {
            content: " *";
            color: #f56565;
        }

        .stat-card {
            background: rgba(0, 38, 77, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 0.75rem;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 122, 255, 0.2);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #fff;
            display: block;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #a0aec0;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .dashboard-card {
            background: rgba(0, 38, 77, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 0.75rem;
            padding: 1.5rem;
            transition: all 0.3s ease;
            height: 100%;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 122, 255, 0.2);
        }

        .card-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .setup-alert {
            background: rgba(220, 38, 38, 0.2);
            border: 1px solid rgba(220, 38, 38, 0.5);
            border-radius: 0.75rem;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .btn-setup,
        .btn-dashboard {
            background: rgba(0, 122, 255, 0.7);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            display: inline-block;
            transition: all 0.3s ease;
            margin-top: 1rem;
        }

        .btn-setup:hover,
        .btn-dashboard:hover {
            background: rgba(0, 122, 255, 0.9);
            transform: translateY(-2px);
        }
    </style>
</head>

<body class="text-white">
    <!-- Header -->
    <header class="glass-effect border-b border-primary-700 sticky top-0 z-10 shadow-lg">
        <div class="container mx-auto px-4 py-4">
            <div class="flex flex-col md:flex-row justify-between items-center space-y-4 md:space-y-0">
                <h1 class="text-2xl font-bold text-white flex items-center animate-fade-in">
                    <i class="fas fa-tachometer-alt mr-3 text-accent-400"></i>Sistema de Gestión de la ESyA "A.J.J.V."
                </h1>
                <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-4 animate-fade-in delay-1">
                    <a href="logout.php" class="bg-primary-600 hover:bg-primary-500 px-4 py-2 rounded-lg flex items-center justify-center glow transition-all transform hover:scale-105">
                        <i class="fas fa-sign-out-alt mr-2"></i> Cerrar Sesión
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow container mx-auto px-4 py-8">
        <!-- Alerta de configuración para administradores -->
        <?php if ($showSetupAlert): ?>
            <div class="setup-alert mb-8 animate-fade-in delay-2">
                <h3 class="text-xl font-bold mb-2">⚠️ Configuración Requerida</h3>
                <p>El sistema detectó que faltan algunas tablas esenciales en la base de datos:</p>
                <ul class="list-disc list-inside my-2">
                    <?php foreach ($missingTables as $table): ?>
                        <li><?php echo htmlspecialchars($table); ?></li>
                    <?php endforeach; ?>
                </ul>
                <p>Por favor, ejecute el script de configuración para crear las tablas necesarias.</p>
                <button class="btn-setup glow" onclick="runSetup()">Ejecutar Configuración</button>
            </div>
        <?php endif; ?>

        <div class="glass-effect p-6 rounded-xl shadow-lg mb-8 glow animate-fade-in delay-2">
            <section class="mb-8">
                <h1 class="text-2xl font-bold mb-2">Bienvenido <?php echo htmlspecialchars($user['nombre_completo']); ?></h1>

                <?php if (isset($user['division_name'])): ?>
                    <div class="inline-block bg-primary-800 text-white px-3 py-1 rounded-full text-sm mb-2">
                        <?php echo htmlspecialchars($user['division_name']); ?>
                    </div>
                <?php endif; ?>

                <p class="text-gray-300">Rol: <?php echo ucfirst($user['rol']); ?></p>
            </section>

            <!-- Estadísticas mejoradas -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="stat-card animate-fade-in delay-1">
                    <span class="stat-number"><?php echo $stats['cursantes']; ?></span>
                    <div class="stat-label">Total Cursantes</div>
                    <p class="text-gray-300 text-sm">Registro completo de cursantes en el sistema.</p>
                </div>

                <div class="stat-card">
                    <span class="stat-number"><?php echo $stats['activos']; ?></span>
                    <div class="stat-label">Cursantes Activos</div>
                    <h3>Candidatos en proceso de formación</h3>
                </div>

                <div class="stat-card">
                    <span class="stat-number"><?php echo $stats['asistencias_hoy']; ?></span>
                    <div class="stat-label">Presentes Hoy</div>
                    <p class="text-gray-300 text-sm">Número de presentes en el día de la fecha.</p>
                </div>

                <div class="stat-card animate-fade-in delay-3">
                    <span class="stat-number"><?php echo $stats['ausentes_hoy']; ?></span>
                    <div class="stat-label">Ausentes Hoy</div>
                    <p class="text-gray-300 text-sm">Número de ausentes en el día de la fecha.</p>
                </div>
            </div>

            <!-- Módulos del dashboard -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="dashboard-card animate-fade-in delay-1">
                    <div class="card-icon">👥</div>
                    <h2 class="text-xl font-bold mb-2">Cursantes</h2>
                    <p class="text-gray-300 mb-4">Gestión completa de los cursantes: registro, edición y seguimiento de su progreso académico en tiempo real.</p>
                    <a href="modules/cursante/" class="btn-dashboard glow">Acceder al Módulo</a>
                </div>

                <div class="dashboard-card animate-fade-in delay-2">
                    <div class="card-icon">📋</div>
                    <h2 class="text-xl font-bold mb-2">Control de Asistencia</h2>
                    <p class="text-gray-300 mb-4">Registro diario de asistencia por materia y fecha, con observaciones personalizadas y reportes automáticos.</p>
                    <a href="modules/asistencia/" class="btn-dashboard glow">Registrar Asistencia</a>
                </div>

                <div class="dashboard-card animate-fade-in delay-3">
                    <div class="card-icon">📚</div>
                    <h2 class="text-xl font-bold mb-2">Gestión de Materias</h2>
                    <p class="text-gray-300 mb-4">Administración completa del plan de estudios, profesores y carga horaria de cada materia.</p>
                    <a href="modules/materias/" class="btn-dashboard glow">Ver Materias</a>
                </div>

                <?php if ($user['rol'] === 'admin'): ?>
                    <div class="dashboard-card animate-fade-in">
                        <div class="card-icon">👤</div>
                        <h2 class="text-xl font-bold mb-2">Administración de Usuarios</h2>
                        <p class="text-gray-300 mb-4">Gestión completa de usuarios del sistema: creación, edición, asignación de roles y control de permisos.</p>
                        <a href="modules/usuarios/" class="btn-dashboard glow">Gestionar Usuarios</a>
                    </div>

                    <div class="dashboard-card animate-fade-in">
                        <div class="card-icon">📊</div>
                        <h2 class="text-xl font-bold mb-2">Reportes y Estadísticas</h2>
                        <p class="text-gray-300 mb-4">Generación de reportes estadísticos y de seguimiento académico para la toma de decisiones.</p>
                        <a href="#" class="btn-dashboard glow">Generar Reportes</a>
                    </div>

                    <div class="dashboard-card animate-fade-in">
                        <div class="card-icon">⚙️</div>
                        <h2 class="text-xl font-bold mb-2">Configuración del Sistema</h2>
                        <p class="text-gray-300 mb-4">Herramientas de administración y configuración del sistema ESyA.</p>
                        <a href="#" class="btn-dashboard glow">Configurar Sistema</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="glass-effect border-t border-primary-700 py-6 mt-8">
        <div class="container mx-auto px-4 text-center">
            <p class="font-bold text-accent-400">
                <i class="fas fa-graduation-cap mr-2"></i>Sistema ESyA
            </p>
            <p class="text-gray-300 text-sm mt-2">© 2025 Policía de Tucumán - Escuela de Suboficiales y Agentes "Agente Juan José Vides".</p>
        </div>
    </footer>

    <script>
        // Efecto de carga inicial
        document.addEventListener('DOMContentLoaded', function() {
            document.body.classList.add('opacity-0');
            setTimeout(() => {
                document.body.classList.remove('opacity-0');
                document.body.style.transition = 'opacity 0.5s ease-in-out';
                document.body.style.opacity = 1;
            }, 100);

            // Animación de contadores
            const statNumbers = document.querySelectorAll('.stat-number');

            statNumbers.forEach(counter => {
                const target = parseInt(counter.textContent);
                const duration = 2000;
                const step = target / (duration / 16);
                let current = 0;

                const timer = setInterval(() => {
                    current += step;
                    if (current >= target) {
                        current = target;
                        clearInterval(timer);
                    }
                    counter.textContent = Math.floor(current);
                }, 16);
            });

            // Efecto de hover mejorado para las cards
            const dashboardCards = document.querySelectorAll('.dashboard-card');

            dashboardCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-10px) scale(1.02)';
                });

                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });
        });

        // Función para ejecutar configuración
        function runSetup() {
            if (confirm('¿Está seguro de que desea ejecutar la configuración del sistema? Esto creará las tablas necesarias en la base de datos.')) {
                fetch('setup.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'setup_tables'
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Configuración completada con éxito. La página se recargará.');
                            location.reload();
                        } else {
                            alert('Error en la configuración: ' + data.message);
                        }
                    })
                    .catch(error => {
                        alert('Error de conexión: ' + error.message);
                    });
            }
        }
    </script>
</body>

</html>