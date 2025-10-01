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

$error = '';
$success = '';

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

// Procesar actualización
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dni = trim($_POST['dni']);
    $nombre = trim($_POST['nombre']);
    $apellido = trim($_POST['apellido']);
    $fecha_nacimiento = !empty($_POST['fecha_nacimiento']) ? $_POST['fecha_nacimiento'] : null;
    $estado_civil = !empty($_POST['estado_civil']) ? $_POST['estado_civil'] : null;
    $nivel_educativo = !empty($_POST['nivel_educativo']) ? $_POST['nivel_educativo'] : 'SECUNDARIO';
    $hijos = intval($_POST['hijos']);
    $direccion_real = !empty(trim($_POST['direccion_real'])) ? trim($_POST['direccion_real']) : null;
    $departamento_id = !empty($_POST['departamento_id']) ? intval($_POST['departamento_id']) : null;
    $localidad_id = !empty($_POST['localidad_id']) ? intval($_POST['localidad_id']) : null;
    $cod_postal = !empty(trim($_POST['cod_postal'])) ? trim($_POST['cod_postal']) : null;
    $telefono = !empty(trim($_POST['telefono'])) ? trim($_POST['telefono']) : null;
    $email = !empty(trim($_POST['email'])) ? trim($_POST['email']) : null;
    $nombre_padre = !empty(trim($_POST['nombre_padre'])) ? trim($_POST['nombre_padre']) : null;
    $nombre_madre = !empty(trim($_POST['nombre_madre'])) ? trim($_POST['nombre_madre']) : null;
    $vive_padre = isset($_POST['vive_padre']) ? 1 : 0;
    $vive_madre = isset($_POST['vive_madre']) ? 1 : 0;
    $nombre_fam_directo = !empty(trim($_POST['nombre_fam_directo'])) ? trim($_POST['nombre_fam_directo']) : null;
    $tel_fam_directo = !empty(trim($_POST['tel_fam_directo'])) ? trim($_POST['tel_fam_directo']) : null;
    $parentezco = !empty(trim($_POST['parentezco'])) ? trim($_POST['parentezco']) : null;
    $comision_id = !empty($_POST['comision_id']) ? intval($_POST['comision_id']) : null;
    $fecha_ingreso = !empty($_POST['fecha_ingreso']) ? $_POST['fecha_ingreso'] : null;
    $sit_revista = !empty($_POST['sit_revista']) ? $_POST['sit_revista'] : 'ACTIVO';
    $novedades = !empty(trim($_POST['novedades'])) ? trim($_POST['novedades']) : null;
    $estado = !empty($_POST['estado']) ? $_POST['estado'] : 'ASPIRANTE';

    // Validaciones básicas
    if (empty($dni) || empty($nombre) || empty($apellido)) {
        $error = 'DNI, nombre y apellido son obligatorios';
    } elseif (!empty($fecha_nacimiento) && !DateTime::createFromFormat('Y-m-d', $fecha_nacimiento)) {
        $error = 'Formato de fecha de nacimiento inválido';
    } elseif (!empty($fecha_ingreso) && !DateTime::createFromFormat('Y-m-d', $fecha_ingreso)) {
        $error = 'Formato de fecha de ingreso inválido';
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Formato de email inválido';
    } else {
        // Verificar si el DNI ya existe (excluyendo el actual)
        $checkDni = $conn->prepare("SELECT id FROM cursantes WHERE dni = ? AND id != ?");
        $checkDni->bind_param("si", $dni, $id);
        $checkDni->execute();
        $checkDni->store_result();

        if ($checkDni->num_rows > 0) {
            $error = 'El DNI ya está registrado en el sistema para otro cursante';
        } else {
            // Actualizar cursante
            $stmt = $conn->prepare("UPDATE cursantes SET 
                dni=?, apellido=?, nombre=?, fecha_nacimiento=?, estado_civil=?, nivel_educativo=?, hijos=?, 
                direccion_real=?, departamento_id=?, localidad_id=?, cod_postal=?, telefono=?, email=?, 
                nombre_padre=?, nombre_madre=?, vive_padre=?, vive_madre=?, nombre_fam_directo=?, 
                tel_fam_directo=?, parentezco=?, comision_id=?, fecha_ingreso=?, sit_revista=?, 
                novedades=?, estado=?, updated_at=NOW()
                WHERE id=?");

            $stmt->bind_param(
                "ssssssiisiissssiisssissssi", // Corregido el tipo de parámetros
                $dni,
                $apellido,
                $nombre,
                $fecha_nacimiento,
                $estado_civil,
                $nivel_educativo,
                $hijos,
                $direccion_real,
                $departamento_id,
                $localidad_id,
                $cod_postal,
                $telefono,
                $email,
                $nombre_padre,
                $nombre_madre,
                $vive_padre,
                $vive_madre,
                $nombre_fam_directo,
                $tel_fam_directo,
                $parentezco,
                $comision_id,
                $fecha_ingreso,
                $sit_revista,
                $novedades,
                $estado,
                $id
            );

            if ($stmt->execute()) {
                $success = 'Cursante actualizado correctamente';
                // Actualizar datos del cursante para mostrar en el formulario
                $cursante = array_merge($cursante, $_POST);
                $cursante['vive_padre'] = $vive_padre;
                $cursante['vive_madre'] = $vive_madre;
            } else {
                $error = 'Error al actualizar cursante: ' . $stmt->error;
            }

            $stmt->close();
        }
        $checkDni->close();
    }
}

// Función auxiliar para evitar el error con valores NULL
function safe_htmlspecialchars($value)
{
    return $value !== null ? htmlspecialchars($value) : '';
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Editar Cursante</title>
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

        .form-input {
            background: rgba(0, 38, 77, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
            transition: all 0.3s ease;
        }

        .form-input:focus {
            background: rgba(0, 38, 77, 0.8);
            border-color: rgba(0, 150, 255, 0.5);
            box-shadow: 0 0 0 3px rgba(0, 122, 255, 0.3);
            outline: none;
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
                    <i class="fas fa-user-edit mr-3 text-accent-400"></i>Editar Cursante
                </h1>
                <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-4 animate-fade-in delay-1">
                    <a href="index.php" class="bg-primary-600 hover:bg-primary-500 px-4 py-2 rounded-lg flex items-center justify-center glow transition-all transform hover:scale-105">
                        <i class="fas fa-arrow-left mr-2"></i> Volver al Listado
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow container mx-auto px-4 py-8">
        <?php if (!empty($error)): ?>
            <div class="glass-effect p-4 mb-6 rounded-lg border-l-4 border-red-500 bg-red-900/30 animate-fade-in">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle text-red-300 mr-3"></i>
                    <span class="text-red-200"><?php echo $error; ?></span>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="glass-effect p-4 mb-6 rounded-lg border-l-4 border-green-500 bg-green-900/30 animate-fade-in">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-green-300 mr-3"></i>
                    <span class="text-green-200"><?php echo $success; ?></span>
                </div>
            </div>
        <?php endif; ?>

        <div class="glass-effect p-6 rounded-xl shadow-lg mb-8 glow animate-fade-in delay-2">
            <form method="post" action="">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <div class="form-group">
                        <label for="dni" class="form-label required">DNI</label>
                        <input type="text" id="dni" name="dni" value="<?php echo safe_htmlspecialchars($cursante['dni']); ?>" required maxlength="8" pattern="[0-9]{7,8}" class="w-full form-input px-4 py-2 rounded-lg">
                        <small class="text-gray-400 text-xs mt-1 block">Solo números, 7-8 dígitos</small>
                    </div>

                    <div class="form-group">
                        <label for="nombre" class="form-label required">Nombre</label>
                        <input type="text" id="nombre" name="nombre" value="<?php echo safe_htmlspecialchars($cursante['nombre']); ?>" required maxlength="100" class="w-full form-input px-4 py-2 rounded-lg">
                    </div>

                    <div class="form-group">
                        <label for="apellido" class="form-label required">Apellido</label>
                        <input type="text" id="apellido" name="apellido" value="<?php echo safe_htmlspecialchars($cursante['apellido']); ?>" required maxlength="100" class="w-full form-input px-4 py-2 rounded-lg">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                    <div class="form-group">
                        <label for="fecha_nacimiento" class="form-label">Fecha de Nacimiento</label>
                        <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" value="<?php echo safe_htmlspecialchars($cursante['fecha_nacimiento']); ?>" class="w-full form-input px-4 py-2 rounded-lg">
                    </div>

                    <div class="form-group">
                        <label for="fecha_ingreso" class="form-label">Fecha de Ingreso</label>
                        <input type="date" id="fecha_ingreso" name="fecha_ingreso" value="<?php echo safe_htmlspecialchars($cursante['fecha_ingreso']); ?>" class="w-full form-input px-4 py-2 rounded-lg">
                    </div>

                    <div class="form-group">
                        <label for="estado" class="form-label">Estado</label>
                        <select id="estado" name="estado" class="w-full form-input px-4 py-2 rounded-lg">
                            <option value="ASPIRANTE" <?php echo ($cursante['estado'] == 'ASPIRANTE') ? 'selected' : ''; ?>>Aspirante</option>
                            <option value="SUPLENTE" <?php echo ($cursante['estado'] == 'SUPLENTE') ? 'selected' : ''; ?>>Suplente</option>
                            <option value="CURSANTE" <?php echo ($cursante['estado'] == 'CURSANTE') ? 'selected' : ''; ?>>Cursante</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="comision_id" class="form-label">Comisión</label>
                        <select id="comision_id" name="comision_id" class="w-full form-input px-4 py-2 rounded-lg">
                            <option value="">Seleccionar</option>
                            <?php foreach ($comisiones as $comision): ?>
                                <option value="<?php echo $comision['id']; ?>" <?php echo ($cursante['comision_id'] == $comision['id']) ? 'selected' : ''; ?>>
                                    Comisión <?php echo htmlspecialchars($comision['codigo']); ?>
                                    <?php if (!empty($comision['descripcion'])): ?>
                                        <?php echo htmlspecialchars($comision['descripcion']); ?>
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <div class="form-group">
                        <label for="estado_civil" class="form-label">Estado Civil</label>
                        <select id="estado_civil" name="estado_civil" class="w-full form-input px-4 py-2 rounded-lg">
                            <option value="">Seleccionar</option>
                            <option value="SOLTERO/A" <?php echo ($cursante['estado_civil'] == 'SOLTERO/A') ? 'selected' : ''; ?>>Soltero/a</option>
                            <option value="CASADO/A" <?php echo ($cursante['estado_civil'] == 'CASADO/A') ? 'selected' : ''; ?>>Casado/a</option>
                            <option value="DIVORCIADO/A" <?php echo ($cursante['estado_civil'] == 'DIVORCIADO/A') ? 'selected' : ''; ?>>Divorciado/a</option>
                            <option value="VIUDO/A" <?php echo ($cursante['estado_civil'] == 'VIUDO/A') ? 'selected' : ''; ?>>Viudo/a</option>
                            <option value="CONCUBINATO" <?php echo ($cursante['estado_civil'] == 'CONCUBINATO') ? 'selected' : ''; ?>>Concubinato</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="nivel_educativo" class="form-label">Nivel Educativo</label>
                        <select id="nivel_educativo" name="nivel_educativo" class="w-full form-input px-4 py-2 rounded-lg">
                            <option value="SECUNDARIO" <?php echo ($cursante['nivel_educativo'] == 'SECUNDARIO') ? 'selected' : ''; ?>>Secundario</option>
                            <option value="TERCIARIO" <?php echo ($cursante['nivel_educativo'] == 'TERCIARIO') ? 'selected' : ''; ?>>Terciario</option>
                            <option value="UNIVERSITARIO" <?php echo ($cursante['nivel_educativo'] == 'UNIVERSITARIO') ? 'selected' : ''; ?>>Universitario</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="hijos" class="form-label">Número de Hijos</label>
                        <input type="number" id="hijos" name="hijos" value="<?php echo safe_htmlspecialchars($cursante['hijos']); ?>" min="0" max="20" class="w-full form-input px-4 py-2 rounded-lg">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div class="form-group">
                        <label for="nombre_padre" class="form-label">Nombre del Padre</label>
                        <input type="text" id="nombre_padre" name="nombre_padre" value="<?php echo safe_htmlspecialchars($cursante['nombre_padre']); ?>" maxlength="200" class="w-full form-input px-4 py-2 rounded-lg">
                    </div>

                    <div class="form-group">
                        <label for="nombre_madre" class="form-label">Nombre de la Madre</label>
                        <input type="text" id="nombre_madre" name="nombre_madre" value="<?php echo safe_htmlspecialchars($cursante['nombre_madre']); ?>" maxlength="200" class="w-full form-input px-4 py-2 rounded-lg">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div class="form-group flex items-center pt-4">
                        <input type="checkbox" id="vive_padre" name="vive_padre" value="1" <?php echo ($cursante['vive_padre'] == 1) ? 'checked' : ''; ?> class="h-5 w-5 text-accent-500 rounded">
                        <label for="vive_padre" class="form-label ml-2 mb-0">¿Vive el padre?</label>
                    </div>

                    <div class="form-group flex items-center pt-4">
                        <input type="checkbox" id="vive_madre" name="vive_madre" value="1" <?php echo ($cursante['vive_madre'] == 1) ? 'checked' : ''; ?> class="h-5 w-5 text-accent-500 rounded">
                        <label for="vive_madre" class="form-label ml-2 mb-0">¿Vive la madre?</label>
                    </div>
                </div>

                <div class="mb-6">
                    <label for="direccion_real" class="form-label">Dirección Real</label>
                    <input type="text" id="direccion_real" name="direccion_real" value="<?php echo safe_htmlspecialchars($cursante['direccion_real']); ?>" maxlength="255" class="w-full form-input px-4 py-2 rounded-lg">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <div class="form-group">
                        <label for="departamento_id" class="form-label">Departamento</label>
                        <select id="departamento_id" name="departamento_id" class="w-full form-input px-4 py-2 rounded-lg">
                            <option value="">Seleccionar</option>
                            <?php foreach ($departamentos as $depto): ?>
                                <option value="<?php echo $depto['id']; ?>" <?php echo ($cursante['departamento_id'] == $depto['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($depto['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="localidad_id" class="form-label">Localidad</label>
                        <select id="localidad_id" name="localidad_id" class="w-full form-input px-4 py-2 rounded-lg">
                            <option value="">Seleccionar</option>
                            <?php foreach ($localidades as $localidad): ?>
                                <option value="<?php echo $localidad['id']; ?>"
                                    data-dept="<?php echo $localidad['departamento_id']; ?>"
                                    <?php echo ($cursante['localidad_id'] == $localidad['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($localidad['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="cod_postal" class="form-label">Código Postal</label>
                        <input type="text" id="cod_postal" name="cod_postal" value="<?php echo safe_htmlspecialchars($cursante['cod_postal']); ?>" maxlength="10" class="w-full form-input px-4 py-2 rounded-lg">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div class="form-group">
                        <label for="telefono" class="form-label">Teléfono</label>
                        <input type="tel" id="telefono" name="telefono" value="<?php echo safe_htmlspecialchars($cursante['telefono']); ?>" maxlength="20" class="w-full form-input px-4 py-2 rounded-lg">
                    </div>

                    <div class="form-group">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo safe_htmlspecialchars($cursante['email']); ?>" maxlength="150" class="w-full form-input px-4 py-2 rounded-lg">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <div class="form-group">
                        <label for="nombre_fam_directo" class="form-label">Nombre Familiar Directo</label>
                        <input type="text" id="nombre_fam_directo" name="nombre_fam_directo" value="<?php echo safe_htmlspecialchars($cursante['nombre_fam_directo']); ?>" maxlength="200" class="w-full form-input px-4 py-2 rounded-lg">
                    </div>

                    <div class="form-group">
                        <label for="tel_fam_directo" class="form-label">Teléfono Familiar</label>
                        <input type="tel" id="tel_fam_directo" name="tel_fam_directo" value="<?php echo safe_htmlspecialchars($cursante['tel_fam_directo']); ?>" maxlength="20" class="w-full form-input px-4 py-2 rounded-lg">
                    </div>

                    <div class="form-group">
                        <label for="parentezco" class="form-label">Parentezco</label>
                        <input type="text" id="parentezco" name="parentezco" value="<?php echo safe_htmlspecialchars($cursante['parentezco']); ?>" maxlength="100" class="w-full form-input px-4 py-2 rounded-lg">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div class="form-group">
                        <label for="sit_revista" class="form-label">Situación de Revista</label>
                        <select id="sit_revista" name="sit_revista" class="w-full form-input px-4 py-2 rounded-lg">
                            <option value="ACTIVO" <?php echo ($cursante['sit_revista'] == 'ACTIVO') ? 'selected' : ''; ?>>Activo</option>
                            <option value="A.R.T." <?php echo ($cursante['sit_revista'] == 'A.R.T.') ? 'selected' : ''; ?>>A.R.T.</option>
                            <option value="NOTA MÉDICA" <?php echo ($cursante['sit_revista'] == 'NOTA MÉDICA') ? 'selected' : ''; ?>>Nota Médica</option>
                            <option value="DISPONIBLE" <?php echo ($cursante['sit_revista'] == 'DISPONIBLE') ? 'selected' : ''; ?>>Disponible</option>
                            <option value="PASIVO" <?php echo ($cursante['sit_revista'] == 'PASIVO') ? 'selected' : ''; ?>>Pasivo</option>
                        </select>
                    </div>
                </div>

                <div class="mb-6">
                    <label for="novedades" class="form-label">Novedades</label>
                    <textarea id="novedades" name="novedades" rows="4" class="w-full form-input px-4 py-2 rounded-lg"><?php echo safe_htmlspecialchars($cursante['novedades']); ?></textarea>
                </div>

                <div class="flex justify-end space-x-4 mt-8">
                    <a href="index.php" class="bg-gray-600 hover:bg-gray-500 text-white px-6 py-2 rounded-lg transition-all">
                        Cancelar
                    </a>
                    <button type="submit" class="bg-accent-600 hover:bg-accent-500 text-white px-6 py-2 rounded-lg glow transition-all transform hover:scale-105">
                        <i class="fas fa-save mr-2"></i> Actualizar Cursante
                    </button>
                </div>
            </form>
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
        // Script para filtrar localidades por departamento seleccionado
        document.addEventListener('DOMContentLoaded', function() {
            const departamentoSelect = document.getElementById('departamento_id');
            const localidadSelect = document.getElementById('localidad_id');
            const localidadOptions = Array.from(localidadSelect.options);

            function filterLocalidades() {
                const selectedDept = departamentoSelect.value;

                // Limpiar opciones actuales excepto la primera
                localidadSelect.innerHTML = '<option value="">Seleccionar</option>';

                // Agregar opciones filtradas
                localidadOptions.forEach(option => {
                    if (option.value === '') return; // Skip empty option

                    const optionDept = option.getAttribute('data-dept');
                    if (!selectedDept || optionDept === selectedDept || optionDept == '0') {
                        localidadSelect.appendChild(option.cloneNode(true));
                    }
                });
            }

            departamentoSelect.addEventListener('change', filterLocalidades);

            // Filtrar al cargar la página si hay un departamento pre-seleccionado
            if (departamentoSelect.value) {
                filterLocalidades();
            }

            // Efecto de carga inicial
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