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
        // Verificar si el DNI ya existe
        $checkDni = $conn->prepare("SELECT id FROM cursantes WHERE dni = ?");
        $checkDni->bind_param("s", $dni);
        $checkDni->execute();
        $checkDni->store_result();

        if ($checkDni->num_rows > 0) {
            $error = 'El DNI ya está registrado en el sistema';
        } else {
            // Insertar nuevo cursante
            $stmt = $conn->prepare("INSERT INTO cursantes 
                (dni, apellido, nombre, fecha_nacimiento, estado_civil, nivel_educativo, hijos, 
                direccion_real, departamento_id, localidad_id, cod_postal, telefono, email, 
                nombre_padre, nombre_madre, vive_padre, vive_madre, nombre_fam_directo, 
                tel_fam_directo, parentezco, comision_id, fecha_ingreso, sit_revista, 
                novedades, estado) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $stmt->bind_param(
                "ssssssisiisssssiisssissss",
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
                $estado
            );

            if ($stmt->execute()) {
                $success = 'Cursante agregado correctamente';
                // Limpiar campos después de agregar exitosamente
                $_POST = array();
            } else {
                $error = 'Error al agregar cursante: ' . $stmt->error;
            }

            $stmt->close();
        }
        $checkDni->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Agregar Cursante</title>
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

        .form-input {
            background: rgba(0, 26, 51, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
            transition: all 0.3s ease;
        }

        .form-input:focus {
            background: rgba(0, 38, 77, 0.8);
            border-color: #0095e6;
            box-shadow: 0 0 0 3px rgba(0, 149, 230, 0.3);
            outline: none;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #cce5ff;
        }

        .required::after {
            content: " *";
            color: #ff6b6b;
        }

        .btn {
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .btn-primary {
            background: linear-gradient(135deg, #007cff 0%, #0063cc 100%);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 14px rgba(0, 124, 255, 0.4);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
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

        .error-input {
            border-color: #ff6b6b !important;
            box-shadow: 0 0 0 3px rgba(255, 107, 107, 0.3) !important;
        }

        .error-message {
            color: #ff6b6b;
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
    </style>
</head>

<body class="text-white">
    <!-- Header -->
    <header class="glass-effect border-b border-primary-700 sticky top-0 z-10 shadow-lg">
        <div class="container mx-auto px-4 py-4">
            <div class="flex flex-col md:flex-row justify-between items-center space-y-4 md:space-y-0">
                <h1 class="text-2xl font-bold text-white flex items-center animate-fade-in">
                    <i class="fas fa-user-plus mr-3 text-accent-400"></i>Agregar Nuevo Cursante
                </h1>
                <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-4 animate-fade-in delay-1">
                    <a href="index.php" class="bg-primary-600 hover:bg-primary-500 px-4 py-2 rounded-lg flex items-center justify-center transition-all transform hover:scale-105">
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

        <div class="glass-effect p-6 rounded-xl shadow-lg mb-8 animate-fade-in delay-2">
            <form method="post" action="" id="cursanteForm">
                <!-- Información Básica -->
                <div class="mb-8">
                    <h2 class="text-xl font-bold text-accent-400 mb-4 flex items-center">
                        <i class="fas fa-id-card mr-2"></i> Información Básica
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label for="dni" class="form-label required">DNI</label>
                            <input type="text" id="dni" name="dni" value="<?php echo isset($_POST['dni']) ? htmlspecialchars($_POST['dni']) : ''; ?>"
                                class="w-full form-input px-4 py-2 rounded-lg" required maxlength="8" pattern="[0-9]{7,8}"
                                placeholder="Ej: 40123456">
                            <small class="text-gray-400 text-xs mt-1">Solo números, 7-8 dígitos</small>
                            <div class="error-message" id="dni-error"></div>
                        </div>

                        <div>
                            <label for="nombre" class="form-label required">Nombre</label>
                            <input type="text" id="nombre" name="nombre" value="<?php echo isset($_POST['nombre']) ? htmlspecialchars($_POST['nombre']) : ''; ?>"
                                class="w-full form-input px-4 py-2 rounded-lg" required maxlength="100"
                                placeholder="Nombre del cursante">
                            <div class="error-message" id="nombre-error"></div>
                        </div>

                        <div>
                            <label for="apellido" class="form-label required">Apellido</label>
                            <input type="text" id="apellido" name="apellido" value="<?php echo isset($_POST['apellido']) ? htmlspecialchars($_POST['apellido']) : ''; ?>"
                                class="w-full form-input px-4 py-2 rounded-lg" required maxlength="100"
                                placeholder="Apellido del cursante">
                            <div class="error-message" id="apellido-error"></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mt-4">
                        <div>
                            <label for="fecha_nacimiento" class="form-label required">Fecha de Nacimiento</label>
                            <input type="date" id="fecha_nacimiento" name="fecha_nacimiento"
                                value="<?php echo isset($_POST['fecha_nacimiento']) ? htmlspecialchars($_POST['fecha_nacimiento']) : ''; ?>"
                                class="w-full form-input px-4 py-2 rounded-lg" required>
                            <div class="error-message" id="fecha_nacimiento-error"></div>
                        </div>

                        <div>
                            <label for="fecha_ingreso" class="form-label required">Fecha de Ingreso</label>
                            <input type="date" id="fecha_ingreso" name="fecha_ingreso"
                                value="<?php echo isset($_POST['fecha_ingreso']) ? htmlspecialchars($_POST['fecha_ingreso']) : ''; ?>"
                                class="w-full form-input px-4 py-2 rounded-lg" required>
                            <div class="error-message" id="fecha_ingreso-error"></div>
                        </div>

                        <div>
                            <label for="estado" class="form-label required">Estado</label>
                            <select id="estado" name="estado" class="w-full form-input px-4 py-2 rounded-lg" required>
                                <option value="">Seleccionar</option>
                                <option value="ASPIRANTE" <?php echo (isset($_POST['estado']) && $_POST['estado'] == 'ASPIRANTE') ? 'selected' : ''; ?>>Aspirante</option>
                                <option value="SUPLENTE" <?php echo (isset($_POST['estado']) && $_POST['estado'] == 'SUPLENTE') ? 'selected' : ''; ?>>Suplente</option>
                                <option value="CURSANTE" <?php echo (isset($_POST['estado']) && $_POST['estado'] == 'CURSANTE') ? 'selected' : ''; ?>>Cursante</option>
                            </select>
                            <div class="error-message" id="estado-error"></div>
                        </div>

                        <div>
                            <label for="comision_id" class="form-label required">Comisión</label>
                            <select id="comision_id" name="comision_id" class="w-full form-input px-4 py-2 rounded-lg" required>
                                <option value="">Seleccionar</option>
                                <?php foreach ($comisiones as $comision): ?>
                                    <option value="<?php echo $comision['id']; ?>" <?php echo (isset($_POST['comision_id']) && $_POST['comision_id'] == $comision['id']) ? 'selected' : ''; ?>>
                                        Comisión <?php echo htmlspecialchars($comision['codigo']); ?>
                                        <?php if (!empty($comision['descripcion'])): ?>
                                            - <?php echo htmlspecialchars($comision['descripcion']); ?>
                                        <?php endif; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="error-message" id="comision_id-error"></div>
                        </div>
                    </div>
                </div>

                <!-- Información Personal -->
                <div class="mb-8">
                    <h2 class="text-xl font-bold text-accent-400 mb-4 flex items-center">
                        <i class="fas fa-user-circle mr-2"></i> Información Personal
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label for="estado_civil" class="form-label required">Estado Civil</label>
                            <select id="estado_civil" name="estado_civil" class="w-full form-input px-4 py-2 rounded-lg" required>
                                <option value="">Seleccionar</option>
                                <option value="SOLTERO/A" <?php echo (isset($_POST['estado_civil']) && $_POST['estado_civil'] == 'SOLTERO/A') ? 'selected' : ''; ?>>Soltero/a</option>
                                <option value="CASADO/A" <?php echo (isset($_POST['estado_civil']) && $_POST['estado_civil'] == 'CASADO/A') ? 'selected' : ''; ?>>Casado/a</option>
                                <option value="DIVORCIADO/A" <?php echo (isset($_POST['estado_civil']) && $_POST['estado_civil'] == 'DIVORCIADO/A') ? 'selected' : ''; ?>>Divorciado/a</option>
                                <option value="VIUDO/A" <?php echo (isset($_POST['estado_civil']) && $_POST['estado_civil'] == 'VIUDO/A') ? 'selected' : ''; ?>>Viudo/a</option>
                                <option value="CONCUBINATO" <?php echo (isset($_POST['estado_civil']) && $_POST['estado_civil'] == 'CONCUBINATO') ? 'selected' : ''; ?>>Concubinato</option>
                            </select>
                            <div class="error-message" id="estado_civil-error"></div>
                        </div>

                        <div>
                            <label for="nivel_educativo" class="form-label required">Nivel Educativo</label>
                            <select id="nivel_educativo" name="nivel_educativo" class="w-full form-input px-4 py-2 rounded-lg" required>
                                <option value="SECUNDARIO" <?php echo (isset($_POST['nivel_educativo']) && $_POST['nivel_educativo'] == 'SECUNDARIO') ? 'selected' : ''; ?>>Secundario</option>
                                <option value="TERCIARIO" <?php echo (isset($_POST['nivel_educativo']) && $_POST['nivel_educativo'] == 'TERCIARIO') ? 'selected' : ''; ?>>Terciario</option>
                                <option value="UNIVERSITARIO" <?php echo (isset($_POST['nivel_educativo']) && $_POST['nivel_educativo'] == 'UNIVERSITARIO') ? 'selected' : ''; ?>>Universitario</option>
                            </select>
                            <div class="error-message" id="nivel_educativo-error"></div>
                        </div>

                        <div>
                            <label for="hijos" class="form-label required">Número de Hijos</label>
                            <input type="number" id="hijos" name="hijos" value="<?php echo isset($_POST['hijos']) ? htmlspecialchars($_POST['hijos']) : 0; ?>"
                                class="w-full form-input px-4 py-2 rounded-lg" min="0" max="20" required>
                            <div class="error-message" id="hijos-error"></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                        <div>
                            <label for="nombre_padre" class="form-label required">Nombre del Padre</label>
                            <input type="text" id="nombre_padre" name="nombre_padre" value="<?php echo isset($_POST['nombre_padre']) ? htmlspecialchars($_POST['nombre_padre']) : ''; ?>"
                                class="w-full form-input px-4 py-2 rounded-lg" maxlength="200" required
                                placeholder="Nombre completo del padre">
                            <div class="error-message" id="nombre_padre-error"></div>
                        </div>

                        <div>
                            <label for="nombre_madre" class="form-label required">Nombre de la Madre</label>
                            <input type="text" id="nombre_madre" name="nombre_madre" value="<?php echo isset($_POST['nombre_madre']) ? htmlspecialchars($_POST['nombre_madre']) : ''; ?>"
                                class="w-full form-input px-4 py-2 rounded-lg" maxlength="200" required
                                placeholder="Nombre completo de la madre">
                            <div class="error-message" id="nombre_madre-error"></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                        <div class="flex items-center">
                            <input type="checkbox" id="vive_padre" name="vive_padre" value="1"
                                <?php echo (isset($_POST['vive_padre']) && $_POST['vive_padre'] == 1) ? 'checked' : ''; ?>
                                class="h-4 w-4 text-accent-500 focus:ring-accent-400 border-gray-600 rounded bg-gray-800">
                            <label for="vive_padre" class="ml-2 form-label">¿Vive el padre?</label>
                        </div>

                        <div class="flex items-center">
                            <input type="checkbox" id="vive_madre" name="vive_madre" value="1"
                                <?php echo (isset($_POST['vive_madre']) && $_POST['vive_madre'] == 1) ? 'checked' : ''; ?>
                                class="h-4 w-4 text-accent-500 focus:ring-accent-400 border-gray-600 rounded bg-gray-800">
                            <label for="vive_madre" class="ml-2 form-label">¿Vive la madre?</label>
                        </div>
                    </div>
                </div>

                <!-- Información de Contacto -->
                <div class="mb-8">
                    <h2 class="text-xl font-bold text-accent-400 mb-4 flex items-center">
                        <i class="fas fa-address-book mr-2"></i> Información de Contacto
                    </h2>
                    <div class="mb-4">
                        <label for="direccion_real" class="form-label required">Dirección Real</label>
                        <input type="text" id="direccion_real" name="direccion_real" value="<?php echo isset($_POST['direccion_real']) ? htmlspecialchars($_POST['direccion_real']) : ''; ?>"
                            class="w-full form-input px-4 py-2 rounded-lg" maxlength="255" required
                            placeholder="Dirección completa">
                        <div class="error-message" id="direccion_real-error"></div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label for="departamento_id" class="form-label required">Departamento</label>
                            <select id="departamento_id" name="departamento_id" class="w-full form-input px-4 py-2 rounded-lg" required>
                                <option value="">Seleccionar</option>
                                <?php foreach ($departamentos as $depto): ?>
                                    <option value="<?php echo $depto['id']; ?>" <?php echo (isset($_POST['departamento_id']) && $_POST['departamento_id'] == $depto['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($depto['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="error-message" id="departamento_id-error"></div>
                        </div>

                        <div>
                            <label for="localidad_id" class="form-label required">Localidad</label>
                            <select id="localidad_id" name="localidad_id" class="w-full form-input px-4 py-2 rounded-lg" required>
                                <option value="">Seleccionar</option>
                                <?php foreach ($localidades as $localidad): ?>
                                    <option value="<?php echo $localidad['id']; ?>"
                                        data-dept="<?php echo $localidad['departamento_id']; ?>"
                                        <?php echo (isset($_POST['localidad_id']) && $_POST['localidad_id'] == $localidad['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($localidad['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="error-message" id="localidad_id-error"></div>
                        </div>

                        <div>
                            <label for="cod_postal" class="form-label required">Código Postal</label>
                            <input type="text" id="cod_postal" name="cod_postal" value="<?php echo isset($_POST['cod_postal']) ? htmlspecialchars($_POST['cod_postal']) : ''; ?>"
                                class="w-full form-input px-4 py-2 rounded-lg" maxlength="10" required
                                placeholder="Código postal">
                            <div class="error-message" id="cod_postal-error"></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                        <div>
                            <label for="telefono" class="form-label required">Teléfono</label>
                            <input type="tel" id="telefono" name="telefono" value="<?php echo isset($_POST['telefono']) ? htmlspecialchars($_POST['telefono']) : ''; ?>"
                                class="w-full form-input px-4 py-2 rounded-lg" maxlength="20" required
                                placeholder="Número de teléfono">
                            <div class="error-message" id="telefono-error"></div>
                        </div>

                        <div>
                            <label for="email" class="form-label required">Email</label>
                            <input type="email" id="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                class="w-full form-input px-4 py-2 rounded-lg" maxlength="150" required
                                placeholder="Correo electrónico">
                            <div class="error-message" id="email-error"></div>
                        </div>
                    </div>
                </div>

                <!-- Información de Contacto de Emergencia -->
                <div class="mb-8">
                    <h2 class="text-xl font-bold text-accent-400 mb-4 flex items-center">
                        <i class="fas fa-phone-alt mr-2"></i> Contacto de Emergencia
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label for="nombre_fam_directo" class="form-label required">Nombre Familiar Directo</label>
                            <input type="text" id="nombre_fam_directo" name="nombre_fam_directo" value="<?php echo isset($_POST['nombre_fam_directo']) ? htmlspecialchars($_POST['nombre_fam_directo']) : ''; ?>"
                                class="w-full form-input px-4 py-2 rounded-lg" maxlength="200" required
                                placeholder="Nombre completo">
                            <div class="error-message" id="nombre_fam_directo-error"></div>
                        </div>

                        <div>
                            <label for="tel_fam_directo" class="form-label required">Teléfono Familiar</label>
                            <input type="tel" id="tel_fam_directo" name="tel_fam_directo" value="<?php echo isset($_POST['tel_fam_directo']) ? htmlspecialchars($_POST['tel_fam_directo']) : ''; ?>"
                                class="w-full form-input px-4 py-2 rounded-lg" maxlength="20" required
                                placeholder="Número de teléfono">
                            <div class="error-message" id="tel_fam_directo-error"></div>
                        </div>

                        <div>
                            <label for="parentezco" class="form-label required">Parentezco</label>
                            <input type="text" id="parentezco" name="parentezco" value="<?php echo isset($_POST['parentezco']) ? htmlspecialchars($_POST['parentezco']) : ''; ?>"
                                class="w-full form-input px-4 py-2 rounded-lg" maxlength="100" required
                                placeholder="Ej: Padre, Madre, Hermano, etc.">
                            <div class="error-message" id="parentezco-error"></div>
                        </div>
                    </div>
                </div>

                <!-- Información Laboral -->
                <div class="mb-8">
                    <h2 class="text-xl font-bold text-accent-400 mb-4 flex items-center">
                        <i class="fas fa-briefcase mr-2"></i> Información Laboral
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="sit_revista" class="form-label required">Situación de Revista</label>
                            <select id="sit_revista" name="sit_revista" class="w-full form-input px-4 py-2 rounded-lg" required>
                                <option value="ACTIVO" <?php echo (isset($_POST['sit_revista']) && $_POST['sit_revista'] == 'ACTIVO') ? 'selected' : ''; ?>>Activo</option>
                                <option value="A.R.T." <?php echo (isset($_POST['sit_revista']) && $_POST['sit_revista'] == 'A.R.T.') ? 'selected' : ''; ?>>A.R.T.</option>
                                <option value="NOTA MÉDICA" <?php echo (isset($_POST['sit_revista']) && $_POST['sit_revista'] == 'NOTA MÉDICA') ? 'selected' : ''; ?>>Nota Médica</option>
                                <option value="DISPONIBLE" <?php echo (isset($_POST['sit_revista']) && $_POST['sit_revista'] == 'DISPONIBLE') ? 'selected' : ''; ?>>Disponible</option>
                                <option value="PASIVO" <?php echo (isset($_POST['sit_revista']) && $_POST['sit_revista'] == 'PASIVO') ? 'selected' : ''; ?>>Pasivo</option>
                            </select>
                            <div class="error-message" id="sit_revista-error"></div>
                        </div>
                    </div>
                </div>

                <!-- Novedades -->
                <div class="mb-8">
                    <h2 class="text-xl font-bold text-accent-400 mb-4 flex items-center">
                        <i class="fas fa-sticky-note mr-2"></i> Novedades
                    </h2>
                    <div>
                        <label for="novedades" class="form-label">Novedades</label>
                        <textarea id="novedades" name="novedades" rows="4"
                            class="w-full form-input px-4 py-2 rounded-lg"
                            placeholder="Información adicional o novedades sobre el cursante"><?php echo isset($_POST['novedades']) ? htmlspecialchars($_POST['novedades']) : ''; ?></textarea>
                    </div>
                </div>

                <!-- Botones de acción -->
                <div class="flex justify-end space-x-4 mt-8">
                    <a href="index.php" class="btn btn-secondary px-6 py-2 rounded-lg flex items-center">
                        <i class="fas fa-times mr-2"></i> Cancelar
                    </a>
                    <button type="submit" class="btn btn-primary px-6 py-2 rounded-lg flex items-center">
                        <i class="fas fa-save mr-2"></i> Guardar Cursante
                    </button>
                </div>
            </form>
        </div>
    </main>

    <!-- Footer -->
    <footer class="glass-effect border-t border-primary-700 py-6 mt-8">
        <div class="container mx-auto px-4 text-center text-gray-400">
            <p>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?> - Sistema de Gestión de Cursantes</p>
        </div>
    </footer>

    <script>
        // Función para filtrar localidades por departamento
        function filtrarLocalidades() {
            const departamentoId = document.getElementById('departamento_id').value;
            const localidadSelect = document.getElementById('localidad_id');
            const options = localidadSelect.querySelectorAll('option');

            // Mostrar todas las opciones
            options.forEach(option => {
                option.style.display = 'block';
            });

            // Si se seleccionó un departamento, ocultar las localidades que no correspondan
            if (departamentoId) {
                options.forEach(option => {
                    if (option.value && option.getAttribute('data-dept') !== departamentoId) {
                        option.style.display = 'none';
                    }
                });

                // Si la opción seleccionada no pertenece al departamento, limpiar la selección
                const selectedOption = localidadSelect.options[localidadSelect.selectedIndex];
                if (selectedOption && selectedOption.getAttribute('data-dept') !== departamentoId) {
                    localidadSelect.value = '';
                }
            }
        }

        // Inicializar el filtro de localidades
        document.addEventListener('DOMContentLoaded', function() {
            const departamentoSelect = document.getElementById('departamento_id');
            if (departamentoSelect) {
                filtrarLocalidades(); // Filtrar al cargar la página
                departamentoSelect.addEventListener('change', filtrarLocalidades);
            }

            // Validación del formulario
            const form = document.getElementById('cursanteForm');
            form.addEventListener('submit', function(e) {
                if (!validarFormulario()) {
                    e.preventDefault();
                }
            });

            // Agregar validación en tiempo real a los campos obligatorios
            const requiredFields = form.querySelectorAll('[required]');
            requiredFields.forEach(field => {
                field.addEventListener('blur', function() {
                    validarCampo(this);
                });
            });
        });

        // Función para validar un campo individual
        function validarCampo(campo) {
            const errorElement = document.getElementById(`${campo.id}-error`);

            // Limpiar error previo
            campo.classList.remove('error-input');
            if (errorElement) {
                errorElement.textContent = '';
            }

            // Validar campo vacío
            if (!campo.value.trim()) {
                campo.classList.add('error-input');
                if (errorElement) {
                    errorElement.textContent = 'Este campo es obligatorio';
                }
                return false;
            }

            // Validaciones específicas por tipo de campo
            if (campo.id === 'dni') {
                const dniRegex = /^[0-9]{7,8}$/;
                if (!dniRegex.test(campo.value)) {
                    campo.classList.add('error-input');
                    if (errorElement) {
                        errorElement.textContent = 'El DNI debe tener 7 u 8 dígitos numéricos';
                    }
                    return false;
                }
            }

            if (campo.id === 'email') {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(campo.value)) {
                    campo.classList.add('error-input');
                    if (errorElement) {
                        errorElement.textContent = 'Ingrese un email válido';
                    }
                    return false;
                }
            }

            if (campo.id === 'hijos') {
                const hijosValue = parseInt(campo.value);
                if (isNaN(hijosValue) || hijosValue < 0 || hijosValue > 20) {
                    campo.classList.add('error-input');
                    if (errorElement) {
                        errorElement.textContent = 'El número de hijos debe estar entre 0 y 20';
                    }
                    return false;
                }
            }

            return true;
        }

        // Función para validar todo el formulario
        function validarFormulario() {
            let esValido = true;
            const requiredFields = document.querySelectorAll('[required]');

            requiredFields.forEach(field => {
                if (!validarCampo(field)) {
                    esValido = false;
                }
            });

            return esValido;
        }
    </script>
</body>

</html>