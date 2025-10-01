<?php
// Determinar el tipo de header basado en el contexto
$is_logged_in = false;
$user = null;
$current_page = basename($_SERVER['PHP_SELF']);

// Verificar si el usuario está logueado
if (class_exists('Auth')) {
    try {
        $auth = new Auth();
        $is_logged_in = $auth->isLoggedIn();
        if ($is_logged_in) {
            $user = $auth->getUserInfo();
        }
    } catch (Exception $e) {
        $is_logged_in = false;
    }
}

// Determinar el contexto de la página
$context = 'navigation'; // Por defecto páginas de navegación (inicio, formación, etc.)
$navigation_pages = ['inicio.php', 'formacion_agentes.php', 'esya.php', 'login.php'];

if ($is_logged_in || !in_array($current_page, $navigation_pages)) {
    $context = 'system'; // Páginas del sistema (dashboard, módulos)
}

// Configuración de breadcrumb para páginas de navegación
$breadcrumb = '';
if (isset($GLOBALS['breadcrumb_items']) && is_array($GLOBALS['breadcrumb_items'])) {
    $breadcrumb_parts = [];
    foreach ($GLOBALS['breadcrumb_items'] as $item) {
        if (is_array($item) && isset($item['text'])) {
            if (isset($item['url'])) {
                $breadcrumb_parts[] = '<a href="' . htmlspecialchars($item['url']) . '">' . htmlspecialchars($item['text']) . '</a>';
            } else {
                $breadcrumb_parts[] = '<span>' . htmlspecialchars($item['text']) . '</span>';
            }
        }
    }
    $breadcrumb = implode(' <span>></span> ', $breadcrumb_parts);
}

// Función para obtener las iniciales del usuario
function getUserInitials($name)
{
    $words = explode(' ', trim($name));
    $initials = '';
    foreach ($words as $word) {
        if (!empty($word)) {
            $initials .= strtoupper(substr($word, 0, 1));
            if (strlen($initials) >= 2) break;
        }
    }
    return $initials ?: 'U';
}

// Función para determinar si una página está activa
function isPageActive($page_path, $current_uri = null)
{
    if ($current_uri === null) {
        $current_uri = $_SERVER['REQUEST_URI'];
    }
    return strpos($current_uri, $page_path) !== false;
}
?>

<?php if ($context === 'navigation'): ?>
    <!-- Header para páginas de navegación (inicio, formación, esya, login) -->
    <header class="glass-effect border-b border-primary-700 sticky top-0 z-50 shadow-lg">
        <div class="container mx-auto px-4 py-4">
            <div class="flex items-center space-x-4">
                <div class="bg-primary-600 p-3 rounded-lg">
                    <i class="fas fa-shield-alt text-white text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-xl font-bold text-white">Policía de Tucumán</h1>
                    <h2 class="text-gray-300"><?php echo isset($GLOBALS['page_subtitle']) ? htmlspecialchars($GLOBALS['page_subtitle']) : 'Jefatura de Educación y Capacitación'; ?></h2>
                </div>
            </div>

            <?php if (!empty($breadcrumb)): ?>
                <nav class="breadcrumb mt-2 text-gray-300">
                    <?php echo $breadcrumb; ?>
                </nav>
            <?php endif; ?>
        </div>
    </header>

<?php else: ?>
    <!-- Header para páginas del sistema (dashboard, módulos) -->
    <header class="glass-effect border-b border-primary-700 sticky top-0 z-50 shadow-lg">
        <div class="container mx-auto px-4 py-3">
            <div class="flex justify-between items-center">
                <!-- Logo y título -->
                <div class="flex items-center space-x-3">
                    <div class="bg-primary-600 p-2 rounded-lg">
                        <i class="fas fa-graduation-cap text-white text-xl"></i>
                    </div>
                    <h1 class="text-xl font-bold text-white">
                        <?php echo defined('APP_NAME') ? APP_NAME : 'Sistema ESyA'; ?>
                    </h1>
                </div>

                <!-- Navegación principal -->
                <nav class="hidden md:flex items-center space-x-1">
                    <a href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>dashboard.php"
                        class="px-4 py-2 rounded-lg transition-all <?php echo ($current_page == 'dashboard.php') ? 'bg-primary-600 text-white glow' : 'text-gray-300 hover:bg-primary-800'; ?>">
                        <i class="fas fa-home mr-2"></i>Inicio
                    </a>

                    <a href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>modules/cursante/"
                        class="px-4 py-2 rounded-lg transition-all <?php echo isPageActive('cursante') ? 'bg-primary-600 text-white glow' : 'text-gray-300 hover:bg-primary-800'; ?>">
                        <i class="fas fa-users mr-2"></i>Cursantes
                    </a>

                    <a href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>modules/asistencia/"
                        class="px-4 py-2 rounded-lg transition-all <?php echo isPageActive('asistencia') ? 'bg-primary-600 text-white glow' : 'text-gray-300 hover:bg-primary-800'; ?>">
                        <i class="fas fa-clipboard-check mr-2"></i>Asistencia
                    </a>

                    <a href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>modules/materias/"
                        class="px-4 py-2 rounded-lg transition-all <?php echo isPageActive('materias') ? 'bg-primary-600 text-white glow' : 'text-gray-300 hover:bg-primary-800'; ?>">
                        <i class="fas fa-book mr-2"></i>Materias
                    </a>

                    <?php if ($user && $user['rol'] === 'admin'): ?>
                        <a href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>modules/usuario/"
                            class="px-4 py-2 rounded-lg transition-all <?php echo isPageActive('usuario') ? 'bg-primary-600 text-white glow' : 'text-gray-300 hover:bg-primary-800'; ?>">
                            <i class="fas fa-user-cog mr-2"></i>Usuarios
                        </a>
                    <?php endif; ?>
                </nav>

                <!-- Perfil de usuario -->
                <?php if ($user): ?>
                    <div class="flex items-center space-x-4">
                        <div class="relative group">
                            <div class="flex items-center space-x-2 cursor-pointer p-2 rounded-lg hover:bg-primary-800 transition-all">
                                <div class="w-8 h-8 bg-accent-500 rounded-full flex items-center justify-center text-white font-bold">
                                    <?php echo getUserInitials($user['nombre_completo']); ?>
                                </div>
                                <span class="text-white hidden md:block"><?php echo htmlspecialchars($user['nombre_completo']); ?></span>
                                <i class="fas fa-chevron-down text-gray-300 text-xs"></i>
                            </div>

                            <!-- Dropdown menu -->
                            <div class="absolute right-0 mt-2 w-48 bg-primary-800 rounded-lg shadow-lg py-2 z-50 hidden group-hover:block glass-effect border border-primary-600">
                                <a href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>perfil.php" class="block px-4 py-2 text-white hover:bg-primary-700 transition-all">
                                    <i class="fas fa-user-cog mr-2"></i> Mi Perfil
                                </a>
                                <?php if (isset($user['division_name'])): ?>
                                    <div class="block px-4 py-2 text-gray-300 border-t border-primary-700 mt-2 pt-2">
                                        <i class="fas fa-building mr-2"></i> <?php echo htmlspecialchars($user['division_name']); ?>
                                    </div>
                                <?php endif; ?>
                                <a href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>logout.php" class="block px-4 py-2 text-white hover:bg-primary-700 transition-all border-t border-primary-700 mt-2">
                                    <i class="fas fa-sign-out-alt mr-2"></i> Cerrar Sesión
                                </a>
                            </div>
                        </div>

                        <!-- Menú móvil -->
                        <button class="md:hidden text-white p-2 rounded-lg hover:bg-primary-800 transition-all" id="mobile-menu-button">
                            <i class="fas fa-bars"></i>
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Menú móvil expandido -->
            <div class="md:hidden hidden mt-3 pt-3 border-t border-primary-700" id="mobile-menu">
                <div class="flex flex-col space-y-2">
                    <a href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>dashboard.php"
                        class="px-4 py-2 rounded-lg transition-all <?php echo ($current_page == 'dashboard.php') ? 'bg-primary-600 text-white' : 'text-gray-300 hover:bg-primary-800'; ?>">
                        <i class="fas fa-home mr-2"></i>Inicio
                    </a>

                    <a href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>modules/cursante/"
                        class="px-4 py-2 rounded-lg transition-all <?php echo isPageActive('cursante') ? 'bg-primary-600 text-white' : 'text-gray-300 hover:bg-primary-800'; ?>">
                        <i class="fas fa-users mr-2"></i>Cursantes
                    </a>

                    <a href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>modules/asistencia/"
                        class="px-4 py-2 rounded-lg transition-all <?php echo isPageActive('asistencia') ? 'bg-primary-600 text-white' : 'text-gray-300 hover:bg-primary-800'; ?>">
                        <i class="fas fa-clipboard-check mr-2"></i>Asistencia
                    </a>

                    <a href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>modules/materias/"
                        class="px-4 py-2 rounded-lg transition-all <?php echo isPageActive('materias') ? 'bg-primary-600 text-white' : 'text-gray-300 hover:bg-primary-800'; ?>">
                        <i class="fas fa-book mr-2"></i>Materias
                    </a>

                    <?php if ($user && $user['rol'] === 'admin'): ?>
                        <a href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>modules/usuario/"
                            class="px-4 py-2 rounded-lg transition-all <?php echo isPageActive('usuario') ? 'bg-primary-600 text-white' : 'text-gray-300 hover:bg-primary-800'; ?>">
                            <i class="fas fa-user-cog mr-2"></i>Usuarios
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <script>
        // Toggle mobile menu
        document.getElementById('mobile-menu-button')?.addEventListener('click', function() {
            const menu = document.getElementById('mobile-menu');
            menu.classList.toggle('hidden');
        });

        // Cerrar menú móvil al hacer clic fuera de él
        document.addEventListener('click', function(e) {
            const menuButton = document.getElementById('mobile-menu-button');
            const menu = document.getElementById('mobile-menu');

            if (menu && !menu.classList.contains('hidden') &&
                !menu.contains(e.target) &&
                !menuButton.contains(e.target)) {
                menu.classList.add('hidden');
            }
        });
    </script>
<?php endif; ?>