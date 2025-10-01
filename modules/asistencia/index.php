<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

$auth = new Auth();

if (!$auth->isLoggedIn()) {
    header("Location: ../../login.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Obtener lista de comisiones disponibles
$comisiones = ['A', 'B', 'C', 'D', 'E', 'F'];

// Obtener parámetros del formulario
$comision_seleccionada = isset($_GET['comision']) ? $_GET['comision'] : 'A';
$fecha_seleccionada = isset($_GET['fecha']) ? $_GET['fecha'] : date('Y-m-d');

// Inicializar variables
$aspirantes = [];
$asistencias_registradas = [];
$error = '';
$success = '';

// Obtener lista de aspirantes de la comisión seleccionada
$stmt_aspirantes = $conn->prepare("SELECT c.id, c.dni, c.nombre, c.apellido, co.codigo as comision 
                                    FROM cursantes c 
                                    JOIN comisiones co ON c.comision_id = co.id 
                                    WHERE co.codigo = ? 
                                    ORDER BY c.apellido, c.nombre");
$stmt_aspirantes->bind_param("s", $comision_seleccionada);
$stmt_aspirantes->execute();
$result_aspirantes = $stmt_aspirantes->get_result();

while ($row = $result_aspirantes->fetch_assoc()) {
    $aspirantes[$row['id']] = $row;
}

// Obtener asistencias registradas para la fecha y comisión seleccionada
if (!empty($fecha_seleccionada)) {
    $stmt_asistencias = $conn->prepare("SELECT a.cursante_id as aspirante_id, a.presente, a.observaciones 
                                        FROM asistencias a 
                                        JOIN comisiones co ON a.comision_id = co.id 
                                        WHERE co.codigo = ? AND a.fecha = ?");
    $stmt_asistencias->bind_param("ss", $comision_seleccionada, $fecha_seleccionada);
    $stmt_asistencias->execute();
    $result_asistencias = $stmt_asistencias->get_result();

    while ($row = $result_asistencias->fetch_assoc()) {
        $asistencias_registradas[$row['aspirante_id']] = $row;
    }
}

// Procesar formulario de asistencia
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $comision_codigo = $_POST['comision'];
    $fecha = $_POST['fecha'];
    $asistencias = $_POST['asistencia'] ?? [];
    $observaciones = $_POST['observaciones'] ?? [];

    // Obtener el ID de la comisión
    $stmt_comision = $conn->prepare("SELECT id FROM comisiones WHERE codigo = ?");
    $stmt_comision->bind_param("s", $comision_codigo);
    $stmt_comision->execute();
    $result_comision = $stmt_comision->get_result();
    $comision_data = $result_comision->fetch_assoc();
    $comision_id = $comision_data['id'];

    $registros_afectados = 0;

    foreach ($aspirantes as $aspirante_id => $aspirante) {
        $presente = isset($asistencias[$aspirante_id]) ? 1 : 0;
        $obs = isset($observaciones[$aspirante_id]) ? trim($observaciones[$aspirante_id]) : '';

        // Verificar si ya existe un registro para este aspirante en esta fecha
        $stmt_check = $conn->prepare("SELECT id FROM asistencias WHERE cursante_id = ? AND comision_id = ? AND fecha = ?");
        $stmt_check->bind_param("iis", $aspirante_id, $comision_id, $fecha);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            // Actualizar registro existente
            $stmt = $conn->prepare("UPDATE asistencias SET presente = ?, observaciones = ? WHERE cursante_id = ? AND comision_id = ? AND fecha = ?");
            $stmt->bind_param("isiis", $presente, $obs, $aspirante_id, $comision_id, $fecha);
        } else {
            // Insertar nuevo registro
            $stmt = $conn->prepare("INSERT INTO asistencias (cursante_id, comision_id, fecha, presente, observaciones) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iisis", $aspirante_id, $comision_id, $fecha, $presente, $obs);
        }

        if ($stmt->execute()) {
            $registros_afectados++;
        }
        $stmt->close();
        $stmt_check->close();
    }

    if ($registros_afectados > 0) {
        $success = "Asistencia registrada correctamente para $registros_afectados aspirantes de la Comisión $comision_codigo";
        // Recargar asistencias actualizadas
        $stmt_asistencias = $conn->prepare("SELECT a.cursante_id as aspirante_id, a.presente, a.observaciones 
                                           FROM asistencias a 
                                           JOIN comisiones co ON a.comision_id = co.id 
                                           WHERE co.codigo = ? AND a.fecha = ?");
        $stmt_asistencias->bind_param("ss", $comision_seleccionada, $fecha_seleccionada);
        $stmt_asistencias->execute();
        $result_asistencias = $stmt_asistencias->get_result();

        $asistencias_registradas = [];
        while ($row = $result_asistencias->fetch_assoc()) {
            $asistencias_registradas[$row['aspirante_id']] = $row;
        }
    } else {
        $error = "Error al registrar la asistencia";
    }

    $stmt_comision->close();
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Asistencia</title>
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

        /* Estilos para checkboxes personalizados */
        .asistencia-checkbox {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            width: 20px;
            height: 20px;
            border: 2px solid #4b5563;
            border-radius: 4px;
            outline: none;
            cursor: pointer;
            position: relative;
            transition: all 0.2s;
        }

        .asistencia-checkbox:checked {
            background-color: #10b981;
            border-color: #10b981;
        }

        .asistencia-checkbox:checked::before {
            content: "✓";
            position: absolute;
            color: white;
            font-size: 14px;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }
    </style>
</head>

<body class="text-white">
    <!-- Header -->
    <header class="glass-effect border-b border-primary-700 sticky top-0 z-10 shadow-lg">
        <div class="container mx-auto px-4 py-4">
            <div class="flex flex-col md:flex-row justify-between items-center space-y-4 md:space-y-0">
                <h1 class="text-2xl font-bold text-white flex items-center animate-fade-in">
                    <i class="fas fa-calendar-check mr-3 text-accent-400"></i>Registro de Asistencia
                </h1>
                <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-4 animate-fade-in delay-1">
                    <a href="<?php echo BASE_URL; ?>" class="bg-primary-600 hover:bg-primary-500 px-4 py-2 rounded-lg flex items-center justify-center transition-all transform hover:scale-105">
                        <i class="fas fa-arrow-left mr-2"></i> Volver al inicio
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow container mx-auto px-4 py-8">
        <?php if ($error): ?>
            <div class="bg-red-600 text-white p-4 rounded-lg mb-6 animate-fade-in">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-3"></i>
                    <span><?php echo $error; ?></span>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="bg-green-600 text-white p-4 rounded-lg mb-6 animate-fade-in">
                <div class="flex items-center">
                    <i class="fas fa-check-circle mr-3"></i>
                    <span><?php echo $success; ?></span>
                </div>
            </div>
        <?php endif; ?>

        <div class="glass-effect p-6 rounded-xl shadow-lg mb-8 glow animate-fade-in delay-2">
            <form method="GET" action="" class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="flex flex-col md:flex-row md:items-center gap-4 w-full">
                    <div class="flex items-center space-x-2 w-full md:w-auto">
                        <span class="text-gray-300">Comisión:</span>
                        <select id="comision" name="comision" required onchange="this.form.submit()" class="bg-primary-900 border border-primary-700 text-white px-3 py-2 rounded-lg outline-none focus:ring-2 focus:ring-accent-500 w-full md:w-auto">
                            <option value="">Seleccione una comisión</option>
                            <?php foreach ($comisiones as $comision): ?>
                                <option value="<?php echo $comision; ?>" <?php echo ($comision == $comision_seleccionada) ? 'selected' : ''; ?>>
                                    Comisión <?php echo htmlspecialchars($comision); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="flex items-center space-x-2 w-full md:w-auto">
                        <span class="text-gray-300">Fecha:</span>
                        <input type="date" id="fecha" name="fecha" value="<?php echo htmlspecialchars($fecha_seleccionada); ?>" onchange="this.form.submit()" class="bg-primary-900 border border-primary-700 text-white px-3 py-2 rounded-lg outline-none focus:ring-2 focus:ring-accent-500 w-full md:w-auto">
                    </div>
                </div>
            </form>
        </div>

        <?php if (count($aspirantes) > 0): ?>
            <form method="POST" action="" id="asistenciaForm">
                <input type="hidden" name="comision" value="<?php echo htmlspecialchars($comision_seleccionada); ?>">
                <input type="hidden" name="fecha" value="<?php echo htmlspecialchars($fecha_seleccionada); ?>">

                <div class="glass-effect shadow-2xl rounded-xl overflow-hidden mb-8 glow animate-fade-in delay-2">
                    <div class="bg-primary-900 px-6 py-4 flex flex-col md:flex-row md:items-center md:justify-between">
                        <h2 class="text-xl font-bold text-accent-400">
                            <i class="fas fa-users mr-2"></i>Comisión <?php echo $comision_seleccionada; ?> - <?php echo date('d/m/Y', strtotime($fecha_seleccionada)); ?>
                        </h2>
                        <div class="flex mt-2 md:mt-0">
                            <button type="button" onclick="selectAll()" class="bg-green-600 hover:bg-green-500 text-white px-4 py-2 rounded-lg flex items-center justify-center transition-all transform hover:scale-105 mr-2">
                                <i class="fas fa-check-square mr-2"></i> Seleccionar Todos
                            </button>
                            <button type="button" onclick="deselectAll()" class="bg-red-600 hover:bg-red-500 text-white px-4 py-2 rounded-lg flex items-center justify-center transition-all transform hover:scale-105">
                                <i class="fas fa-times-circle mr-2"></i> Deseleccionar Todos
                            </button>
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-primary-800 text-gray-300">
                        <?php
                        $total_aspirantes = count($aspirantes);
                        $presentes = 0;
                        $ausentes = 0;

                        foreach ($asistencias_registradas as $asistencia) {
                            if ($asistencia['presente']) {
                                $presentes++;
                            } else {
                                $ausentes++;
                            }
                        }
                        ?>
                        <i class="fas fa-users mr-2"></i>Total: <span class="font-bold"><?php echo $total_aspirantes; ?></span> |
                        Presentes: <span class="font-bold text-green-400"><?php echo $presentes; ?></span> |
                        Ausentes: <span class="font-bold text-red-400"><?php echo $ausentes; ?></span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead class="bg-primary-900">
                                <tr>
                                    <th class="px-6 py-4 text-left font-semibold text-accent-400 uppercase tracking-wider">
                                        <i class="fas fa-check-circle mr-2"></i>Presente
                                    </th>
                                    <th class="px-6 py-4 text-left font-semibold text-accent-400 uppercase tracking-wider">
                                        <i class="fas fa-user-tag mr-2"></i>Aspirante
                                    </th>
                                    <th class="px-6 py-4 text-left font-semibold text-accent-400 uppercase tracking-wider">
                                        <i class="fas fa-circle-notch mr-2"></i>Estado
                                    </th>
                                    <th class="px-6 py-4 text-left font-semibold text-accent-400 uppercase tracking-wider">
                                        <i class="fas fa-sticky-note mr-2"></i>Observaciones
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-primary-800">
                                <?php foreach ($aspirantes as $aspirante_id => $aspirante):
                                    $asistencia = $asistencias_registradas[$aspirante_id] ?? null;
                                    $esta_presente = $asistencia ? $asistencia['presente'] : 1; // Por defecto presente
                                    $observacion = $asistencia ? $asistencia['observaciones'] : '';
                                ?>
                                    <tr class="table-row">
                                        <td class="px-6 py-4">
                                            <input type="checkbox" name="asistencia[<?php echo $aspirante_id; ?>]" value="1" <?php echo $esta_presente ? 'checked' : ''; ?> class="asistencia-checkbox">
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="font-medium"><?php echo htmlspecialchars($aspirante['apellido'] . ', ' . $aspirante['nombre']); ?></div>
                                            <div class="text-sm text-gray-400 font-mono"><?php echo htmlspecialchars($aspirante['dni']); ?></div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <?php if ($asistencia): ?>
                                                <span class="status-badge <?php echo $asistencia['presente'] ? 'bg-green-700' : 'bg-red-700'; ?> text-white text-xs px-3 py-1.5 rounded-full">
                                                    <?php echo $asistencia['presente'] ? 'Presente' : 'Ausente'; ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="status-badge bg-gray-600 text-white text-xs px-3 py-1.5 rounded-full">
                                                    Sin registrar
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <input type="text" name="observaciones[<?php echo $aspirante_id; ?>]"
                                                value="<?php echo htmlspecialchars($observacion); ?>"
                                                placeholder="Observaciones"
                                                class="w-full bg-primary-800 border border-primary-700 text-white px-3 py-2 rounded-lg outline-none focus:ring-2 focus:ring-accent-500">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="flex justify-end glass-effect p-4 rounded-xl animate-fade-in delay-3">
                    <button type="submit" class="bg-accent-600 hover:bg-accent-500 text-white px-6 py-3 rounded-lg flex items-center justify-center transition-all transform hover:scale-105 glow">
                        <i class="fas fa-save mr-2"></i> Registrar Asistencia
                    </button>
                </div>
            </form>
        <?php else: ?>
            <div class="glass-effect p-6 rounded-xl shadow-lg text-center animate-fade-in delay-2">
                <i class="fas fa-users-slash text-4xl text-gray-400 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-300">No hay aspirantes registrados</h3>
                <p class="text-gray-400 mt-2">No hay aspirantes registrados en la Comisión <?php echo $comision_seleccionada; ?>.</p>
            </div>
        <?php endif; ?>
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
        function selectAll() {
            const checkboxes = document.querySelectorAll('.asistencia-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = true;
            });
            updateCounters();
        }

        function deselectAll() {
            const checkboxes = document.querySelectorAll('.asistencia-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
            updateCounters();
        }

        function updateCounters() {
            const checkboxes = document.querySelectorAll('.asistencia-checkbox');
            const total = checkboxes.length;
            let presentes = 0;

            checkboxes.forEach(checkbox => {
                if (checkbox.checked) {
                    presentes++;
                }
            });

            const ausentes = total - presentes;

            // Actualizar la visualización de contadores
            const counterElement = document.querySelector('.bg-primary-800');
            if (counterElement) {
                counterElement.innerHTML = `
                    <i class="fas fa-users mr-2"></i>Total: <span class="font-bold">${total}</span> |
                    Presentes: <span class="font-bold text-green-400">${presentes}</span> |
                    Ausentes: <span class="font-bold text-red-400">${ausentes}</span>
                `;
            }
        }

        // Actualizar contadores cuando cambien las casillas
        document.addEventListener('DOMContentLoaded', function() {
            const checkboxes = document.querySelectorAll('.asistencia-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.addEventListener('change', updateCounters);
            });

            // Efecto de carga inicial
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

            // Actualizar contadores iniciales
            updateCounters();
        });
    </script>
</body>

</html>