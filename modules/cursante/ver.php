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

// Verificar ID válido
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php?error=ID no válido");
    exit;
}

$id = intval($_GET['id']);

// Obtener departamentos de la base de datos
$deptQuery = "SELECT id, nombre FROM departamentos ORDER BY nombre";
$deptResult = $conn->query($deptQuery);
$departamentos = [];
while ($row = $deptResult->fetch_assoc()) {
    $departamentos[] = $row;
}

// Obtener localidades de la base de datos
$localQuery = "SELECT id, nombre, departamento_id FROM localidades ORDER BY nombre";
$localResult = $conn->query($localQuery);
$localidades = [];
while ($row = $localResult->fetch_assoc()) {
    $localidades[] = $row;
}

// Obtener comisiones de la base de datos
$comQuery = "SELECT id, codigo, descripcion FROM comisiones ORDER BY codigo";
$comResult = $conn->query($comQuery);
$comisiones = [];
while ($row = $comResult->fetch_assoc()) {
    $comisiones[] = $row;
}

// Buscar cursante
$sql = "SELECT * FROM cursantes WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows === 0) {
    header("Location: index.php?error=Cursante no encontrado");
    exit;
}

$cursante = $resultado->fetch_assoc();

// Función auxiliar para mostrar valores NULL como vacíos
function safe_display($value)
{
    return $value !== null ? htmlspecialchars($value) : '<span class="text-gray-400">No especificado</span>';
}

// Función para mostrar sí/no según valor booleano
function display_boolean($value)
{
    return $value ? 'Sí' : 'No';
}

// Función para obtener nombre de departamento
function get_departamento_name($id, $departamentos)
{
    foreach ($departamentos as $depto) {
        if ($depto['id'] == $id) {
            return htmlspecialchars($depto['nombre']);
        }
    }
    return '<span class="text-gray-400">No especificado</span>';
}

// Función para obtener nombre de localidad
function get_localidad_name($id, $localidades)
{
    foreach ($localidades as $localidad) {
        if ($localidad['id'] == $id) {
            return htmlspecialchars($localidad['nombre']);
        }
    }
    return '<span class="text-gray-400">No especificado</span>';
}

// Función para obtener nombre de comisión
function get_comision_name($id, $comisiones)
{
    foreach ($comisiones as $comision) {
        if ($comision['id'] == $id) {
            $text = 'Comisión ' . htmlspecialchars($comision['codigo']);
            if (!empty($comision['descripcion'])) {
                $text .= ' - ' . htmlspecialchars($comision['descripcion']);
            }
            return $text;
        }
    }
    return '<span class="text-gray-400">No asignada</span>';
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Detalle del Cursante</title>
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
    </style>
</head>

<body class="text-white">
    <!-- Header -->
    <header class="glass-effect border-b border-primary-700 sticky top-0 z-10 shadow-lg">
        <div class="container mx-auto px-4 py-4">
            <div class="flex flex-col md:flex-row justify-between items-center space-y-4 md:space-y-0">
                <h1 class="text-2xl font-bold text-white flex items-center animate-fade-in">
                    <i class="fas fa-user-circle mr-3 text-accent-400"></i>Detalle del Cursante
                </h1>
                <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-4 animate-fade-in delay-1">
                    <a href="index.php" class="bg-primary-600 hover:bg-primary-500 px-4 py-2 rounded-lg flex items-center justify-center glow transition-all transform hover:scale-105">
                        <i class="fas fa-arrow-left mr-2"></i> Volver al Listado
                    </a>
                    <a href="editar.php?id=<?php echo $id; ?>" class="bg-accent-600 hover:bg-accent-500 px-4 py-2 rounded-lg flex items-center justify-center glow transition-all transform hover:scale-105">
                        <i class="fas fa-edit mr-2"></i> Editar
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow container mx-auto px-4 py-8">
        <div class="glass-effect p-6 rounded-xl shadow-lg mb-8 glow animate-fade-in delay-2">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="form-group">
                    <label class="form-label required">DNI</label>
                    <div class="info-box">
                        <?php echo safe_display($cursante['dni']); ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label required">Nombre</label>
                    <div class="info-box">
                        <?php echo safe_display($cursante['nombre']); ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label required">Apellido</label>
                    <div class="info-box">
                        <?php echo safe_display($cursante['apellido']); ?>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                <div class="form-group">
                    <label class="form-label">Fecha de Nacimiento</label>
                    <div class="info-box">
                        <?php echo safe_display($cursante['fecha_nacimiento']); ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Fecha de Ingreso</label>
                    <div class="info-box">
                        <?php echo safe_display($cursante['fecha_ingreso']); ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Estado</label>
                    <div class="info-box">
                        <?php
                        $estado_text = 'Aspirante';
                        if ($cursante['estado'] == 'SUPLENTE') $estado_text = 'Suplente';
                        if ($cursante['estado'] == 'CURSANTE') $estado_text = 'Cursante';
                        echo $estado_text;
                        ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Comisión</label>
                    <div class="info-box">
                        <?php echo get_comision_name($cursante['comision_id'], $comisiones); ?>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="form-group">
                    <label class="form-label">Estado Civil</label>
                    <div class="info-box">
                        <?php
                        $estado_civil_text = '';
                        switch ($cursante['estado_civil']) {
                            case 'SOLTERO/A':
                                $estado_civil_text = 'Soltero/a';
                                break;
                            case 'CASADO/A':
                                $estado_civil_text = 'Casado/a';
                                break;
                            case 'DIVORCIADO/A':
                                $estado_civil_text = 'Divorciado/a';
                                break;
                            case 'VIUDO/A':
                                $estado_civil_text = 'Viudo/a';
                                break;
                            case 'CONCUBINATO':
                                $estado_civil_text = 'Concubinato';
                                break;
                            default:
                                $estado_civil_text = safe_display($cursante['estado_civil']);
                        }
                        echo $estado_civil_text;
                        ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Nivel Educativo</label>
                    <div class="info-box">
                        <?php
                        $nivel_educativo_text = '';
                        switch ($cursante['nivel_educativo']) {
                            case 'SECUNDARIO':
                                $nivel_educativo_text = 'Secundario';
                                break;
                            case 'TERCIARIO':
                                $nivel_educativo_text = 'Terciario';
                                break;
                            case 'UNIVERSITARIO':
                                $nivel_educativo_text = 'Universitario';
                                break;
                            default:
                                $nivel_educativo_text = safe_display($cursante['nivel_educativo']);
                        }
                        echo $nivel_educativo_text;
                        ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Número de Hijos</label>
                    <div class="info-box">
                        <?php echo safe_display($cursante['hijos']); ?>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div class="form-group">
                    <label class="form-label">Nombre del Padre</label>
                    <div class="info-box">
                        <?php echo safe_display($cursante['nombre_padre']); ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Nombre de la Madre</label>
                    <div class="info-box">
                        <?php echo safe_display($cursante['nombre_madre']); ?>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div class="form-group">
                    <label class="form-label">¿Vive el padre?</label>
                    <div class="info-box">
                        <?php echo display_boolean($cursante['vive_padre']); ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">¿Vive la madre?</label>
                    <div class="info-box">
                        <?php echo display_boolean($cursante['vive_madre']); ?>
                    </div>
                </div>
            </div>

            <div class="mb-6">
                <label class="form-label">Dirección Real</label>
                <div class="info-box">
                    <?php echo safe_display($cursante['direccion_real']); ?>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="form-group">
                    <label class="form-label">Departamento</label>
                    <div class="info-box">
                        <?php echo get_departamento_name($cursante['departamento_id'], $departamentos); ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Localidad</label>
                    <div class="info-box">
                        <?php echo get_localidad_name($cursante['localidad_id'], $localidades); ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Código Postal</label>
                    <div class="info-box">
                        <?php echo safe_display($cursante['cod_postal']); ?>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div class="form-group">
                    <label class="form-label">Teléfono</label>
                    <div class="info-box">
                        <?php echo safe_display($cursante['telefono']); ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Email</label>
                    <div class="info-box">
                        <?php echo safe_display($cursante['email']); ?>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="form-group">
                    <label class="form-label">Nombre Familiar Directo</label>
                    <div class="info-box">
                        <?php echo safe_display($cursante['nombre_fam_directo']); ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Teléfono Familiar</label>
                    <div class="info-box">
                        <?php echo safe_display($cursante['tel_fam_directo']); ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Parentezco</label>
                    <div class="info-box">
                        <?php echo safe_display($cursante['parentezco']); ?>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div class="form-group">
                    <label class="form-label">Situación de Revista</label>
                    <div class="info-box">
                        <?php
                        $sit_revista_text = 'Activo';
                        switch ($cursante['sit_revista']) {
                            case 'A.R.T.':
                                $sit_revista_text = 'A.R.T.';
                                break;
                            case 'NOTA MÉDICA':
                                $sit_revista_text = 'Nota Médica';
                                break;
                            case 'DISPONIBLE':
                                $sit_revista_text = 'Disponible';
                                break;
                            case 'PASIVO':
                                $sit_revista_text = 'Pasivo';
                                break;
                            default:
                                $sit_revista_text = safe_display($cursante['sit_revista']);
                        }
                        echo $sit_revista_text;
                        ?>
                    </div>
                </div>
            </div>

            <div class="mb-6">
                <label class="form-label">Novedades</label>
                <div class="info-box min-h-24">
                    <?php echo nl2br(safe_display($cursante['novedades'])); ?>
                </div>
            </div>

            <div class="flex justify-end space-x-4 mt-8">
                <a href="index.php" class="bg-gray-600 hover:bg-gray-500 text-white px-6 py-2 rounded-lg transition-all">
                    Volver al Listado
                </a>
                <a href="editar.php?id=<?php echo $id; ?>" class="bg-accent-600 hover:bg-accent-500 text-white px-6 py-2 rounded-lg glow transition-all transform hover:scale-105">
                    <i class="fas fa-edit mr-2"></i> Editar Cursante
                </a>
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
        });
    </script>
</body>

</html>