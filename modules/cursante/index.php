<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header("Location: ../../login.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$page_title = "Gestión de Cursantes";

// Obtener los posibles estados para el filtro dinámico
$estadosPosibles = [];
$resultEstados = $conn->query("SHOW COLUMNS FROM cursantes LIKE 'estado'");
if ($resultEstados && $resultEstados->num_rows > 0) {
    $row = $resultEstados->fetch_assoc();
    // Extrae los valores del tipo ENUM. Ej: de "enum('ASPIRANTE','SUPLENTE','CURSANTE')"
    $enumList = str_replace("'", "", substr($row['Type'], 5, -1));
    $estadosPosibles = explode(",", $enumList);
}

// Reemplaza tu bloque if/else de consulta de cursantes con este
// --------------------------------------------------------------------------------

// Inicializar variables
$cursantes = [];
$terminoBusqueda = '';
$filtroEstado = '';

// Unificar la lógica de consulta
$sql = "SELECT c.*, com.codigo as comision_codigo 
        FROM cursantes c 
        LEFT JOIN comisiones com ON c.comision_id = com.id";

$whereClauses = [];
$params = [];
$types = '';

// Verificar si el formulario fue enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $terminoBusqueda = isset($_POST['busqueda']) ? trim($_POST['busqueda']) : '';
    $filtroEstado = isset($_POST['filtro_estado']) ? trim($_POST['filtro_estado']) : '';
}

// Construir la cláusula WHERE para la búsqueda
if (!empty($terminoBusqueda)) {
    $whereClauses[] = "(c.dni LIKE ? OR c.nombre LIKE ? OR c.apellido LIKE ? OR com.codigo LIKE ?)";
    $likeTerm = '%' . $terminoBusqueda . '%';
    array_push($params, $likeTerm, $likeTerm, $likeTerm, $likeTerm);
    $types .= 'ssss';
}

// Construir la cláusula WHERE para el filtro de estado
if (!empty($filtroEstado)) {
    $whereClauses[] = "c.estado = ?";
    $params[] = $filtroEstado;
    $types .= 's';
}

// Unir las cláusulas si existen
if (!empty($whereClauses)) {
    $sql .= " WHERE " . implode(' AND ', $whereClauses);
}

$sql .= " ORDER BY c.apellido, c.nombre";

// Ejecutar la consulta preparada
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $cursantes[] = $row;
    }
}
$stmt->close();

// Obtener el total de cursantes (siempre sin filtros) y los mostrados actualmente
$totalCursantesResult = $conn->query("SELECT COUNT(id) as total FROM cursantes");
$totalCursantes = $totalCursantesResult->fetch_assoc()['total'] ?? 0;
$mostrandoCursantes = count($cursantes);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Cursantes - Sistema ESyA</title>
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

        .table-row {
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .table-row:hover {
            background: rgba(0, 122, 255, 0.1);
            border-left: 3px solid #007cff;
            transform: translateX(5px);
        }

        .action-btn {
            transition: all 0.2s ease;
        }

        .action-btn:hover {
            transform: scale(1.15);
            filter: brightness(1.2);
        }

        .status-badge {
            position: relative;
            overflow: hidden;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .glow {
            box-shadow: 0 0 15px rgba(0, 122, 255, 0.4);
        }

        .search-input:focus {
            box-shadow: 0 0 0 3px rgba(0, 122, 255, 0.3);
        }

        .pagination-btn {
            transition: all 0.2s ease;
        }

        .pagination-btn:hover:not(.disabled) {
            background: rgba(0, 122, 255, 0.2);
            transform: translateY(-2px);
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
    </style>
</head>

<body class="text-white">
    <?php include '../../includes/unified_header.php'; ?>
    <!-- Header -->
    <header class="glass-effect border-b border-primary-700 sticky top-0 z-10 shadow-lg">
    </header>

    <!-- Main Content -->
    <main class="flex-grow container mx-auto px-4 py-8">
        <div class="glass-effect p-6 rounded-xl shadow-lg mb-8 glow animate-fade-in delay-2">
            <form method="POST" class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="relative flex-grow">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                        <i class="fas fa-search text-accent-400"></i>
                    </div>
                    <input type="text" name="busqueda" placeholder="Buscar por DNI, nombre, apellido..."
                        value="<?php echo htmlspecialchars($_POST['busqueda'] ?? ''); ?>"
                        class="w-full search-input bg-primary-900 border border-primary-700 text-white pl-10 pr-4 py-3 rounded-lg focus:ring-2 focus:ring-accent-500 focus:border-accent-500 outline-none transition placeholder-gray-400">
                </div>

                <div class="flex items-center space-x-2">
                    <span class="text-gray-300">Estado:</span>
                    <select name="filtro_estado" class="bg-primary-900 border border-primary-700 text-white px-3 py-2 rounded-lg outline-none focus:ring-2 focus:ring-accent-500 w-full md:w-auto">
                        <option value="">Todos</option>
                        <?php
                        $estadoSeleccionado = $_POST['filtro_estado'] ?? '';
                        foreach ($estadosPosibles as $estado): ?>
                            <option value="<?php echo htmlspecialchars($estado); ?>" <?php if ($estadoSeleccionado === $estado) echo 'selected'; ?>>
                                <?php echo htmlspecialchars(ucfirst(strtolower($estado))); /* Muestra "Cursante" en vez de "CURSANTE" */ ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="bg-accent-600 hover:bg-accent-500 text-white px-6 py-3 rounded-lg flex items-center justify-center transition-all transform hover:scale-105">
                    <i class="fas fa-search mr-2"></i> Filtrar
                </button>
            </form>
        </div>

        <div class="container mx-auto px-4 py-4">
            <div class="flex flex-col md:flex-row justify-between items-center space-y-4 md:space-y-0">
                <h1 class="text-2xl font-bold text-white flex items-center animate-fade-in">
                </h1>
                <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-4 animate-fade-in delay-1">
                    <a href="agregar.php" class="bg-primary-600 hover:bg-primary-500 px-4 py-2 rounded-lg flex items-center justify-center glow transition-all transform hover:scale-105">
                        <i class="fas fa-plus mr-2"></i> Nuevo Cursante
                    </a>
                    <a href="importar_excel.php" class="bg-accent-600 hover:bg-accent-500 px-4 py-2 rounded-lg flex items-center justify-center transition-all transform hover:scale-105">
                        <i class="fas fa-file-import mr-2"></i> Importar desde Excel
                    </a>
                </div>
            </div>
        </div>

        <div class="mb-6 animate-fade-in delay-1">
            <p class="text-gray-300">
                <i class="fas fa-users mr-2 text-accent-400"></i>Mostrando <span class="font-bold text-accent-400"><?php echo $mostrandoCursantes; ?></span> de <span class="font-bold text-accent-400"><?php echo $totalCursantes; ?></span> personas totales.
            </p>
        </div>

        <!-- Table Container -->
        <div class="glass-effect shadow-2xl rounded-xl overflow-hidden mb-8 glow animate-fade-in delay-2">
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-primary-900">
                        <tr>
                            <th class="px-6 py-4 text-left font-semibold text-accent-400 uppercase tracking-wider">
                                <i class="fas fa-id-card mr-2"></i>DNI
                            </th>
                            <th class="px-6 py-4 text-left font-semibold text-accent-400 uppercase tracking-wider">
                                <i class="fas fa-user-tag mr-2"></i>Apellido
                            </th>
                            <th class="px-6 py-4 text-left font-semibold text-accent-400 uppercase tracking-wider">
                                <i class="fas fa-user mr-2"></i>Nombre
                            </th>
                            <th class="px-6 py-4 text-left font-semibold text-accent-400 uppercase tracking-wider">
                                <i class="fas fa-users mr-2"></i>Comisión
                            </th>
                            <th class="px-6 py-4 text-left font-semibold text-accent-400 uppercase tracking-wider">
                                <i class="fas fa-circle-notch mr-2"></i>Estado
                            </th>
                            <th class="px-6 py-4 text-left font-semibold text-accent-400 uppercase tracking-wider">
                                <i class="fas fa-cogs mr-2"></i>Acciones
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-primary-800">
                        <?php if (count($cursantes) > 0): ?>
                            <?php foreach ($cursantes as $cursante): ?>
                                <tr class="table-row">
                                    <td class="px-6 py-4 font-mono text-gray-200"><?php echo htmlspecialchars($cursante['dni']); ?></td>
                                    <td class="px-6 py-4 font-medium"><?php echo htmlspecialchars($cursante['apellido']); ?></td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($cursante['nombre']); ?></td>
                                    <td class="px-6 py-4">
                                        <span class="px-3 py-1 bg-primary-700 text-accent-300 rounded-full text-sm font-semibold">
                                            <?php echo !empty($cursante['comision_codigo']) ? 'Comisión ' . htmlspecialchars($cursante['comision_codigo']) : 'Sin comisión'; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if (!empty($cursante['estado'])): ?>
                                            <span class="status-badge bg-accent-700 text-white text-xs px-3 py-1.5 rounded-full"><?php echo htmlspecialchars($cursante['estado']); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex space-x-3">
                                            <a href="ver.php?id=<?php echo $cursante['id']; ?>" class="text-blue-300 hover:text-blue-200 action-btn" title="Ver detalles">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="editar.php?id=<?php echo $cursante['id']; ?>" class="text-green-300 hover:text-green-200 action-btn" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="eliminar.php?id=<?php echo $cursante['id']; ?>" class="text-red-300 hover:text-red-200 action-btn" title="Eliminar" onclick="return confirm('¿Está seguro de que desea eliminar este cursante?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-400">
                                    <i class="fas fa-search fa-2x mb-3"></i>
                                    <p class="text-lg">No se encontraron cursantes</p>
                                    <?php if (!empty($terminoBusqueda)): ?>
                                        <p class="text-sm mt-2">Intenta con otros términos de búsqueda</p>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination -->
        <div class="flex justify-between items-center glass-effect p-4 rounded-xl animate-fade-in delay-3">
            <div>
                <span class="text-sm text-gray-300">Página 1 de 1</span>
            </div>
            <div class="flex space-x-2">
                <button class="px-4 py-2 bg-primary-800 text-gray-400 rounded-lg pagination-btn disabled cursor-not-allowed" disabled>
                    <i class="fas fa-chevron-left"></i>
                </button>
                <button class="px-4 py-2 bg-accent-600 text-white rounded-lg pagination-btn">1</button>
                <button class="px-4 py-2 bg-primary-800 text-gray-400 rounded-lg pagination-btn disabled cursor-not-allowed" disabled>
                    <i class="fas fa-chevron-right"></i>
                </button>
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
        document.addEventListener('DOMContentLoaded', () => {
            document.body.classList.add('opacity-0');
            setTimeout(() => {
                document.body.classList.remove('opacity-0');
                document.body.style.transition = 'opacity 0.5s ease-in-out';
                document.body.style.opacity = 1;
            }, 100);

            // Agregar animaciones a las filas de la tabla
            const rows = document.querySelectorAll('.table-row');
            rows.forEach((row, index) => {
                row.style.animationDelay = `${0.05 * index}s`;
                row.classList.add('animate-fade-in');
            });
        });
    </script>
</body>

</html>