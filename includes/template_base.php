<?php
// Incluir configuraciones y autenticación
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Tu lógica específica de la vista aquí
$page_title = "Título de la Página"; // Definir el título de la página
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - <?php echo $page_title; ?></title>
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
    <?php include 'includes/unified_header.php'; ?>

    <main class="container mx-auto px-4 py-8">
        <!-- Contenido específico de la vista -->
        <div class="glass-effect p-6 rounded-xl shadow-lg mb-8">
            <h1 class="text-2xl font-bold mb-4"><?php echo $page_title; ?></h1>
            <!-- Contenido específico aquí -->
        </div>
    </main>

    <?php include 'includes/unified_footer.php'; ?>
</body>

</html>