@php
    use App\Helpers\PermissionHelper;
    $permissions = PermissionHelper::getUserPermissions();

    // Definición de los elementos del menú
    $items = [
        'home' => ['icon' => 'bi-speedometer', 'name' => 'Dashboard'],
        'datos.index' => ['icon' => 'bi-person-gear', 'name' => 'Auth'],
    ];
@endphp

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') - ERP MTISS</title>

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- PWA -->
    @include('partials.favicon')

    <!-- Icons -->
    @vite(['vendor/twbs/bootstrap-icons/font/bootstrap-icons.css'])

    <!-- Styles -->
    @vite(['resources/css/app.css', 'resources/sass/app.scss', 'resources/css/layout.css', 'resources/css/tables.css', 'resources/css/calendar.css'])

    <!-- Custom Dashboard Styles -->
    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --secondary: #8b5cf6;
            --sidebar-bg: #111827;
            --sidebar-hover: #1f2937;
            --sidebar-active: #374151;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --dark: #1f2937;
            --sidebar-bg: #111827;
            --sidebar-hover: #1f2937;
            --sidebar-active: #374151;
            --text-primary: #1f2937;
            --text-secondary: #6b7280;
            --border-color: #e5e7eb;
            --bg-gray: #f9fafb;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            color: var(--text-primary);
            line-height: 1.6;
            position: relative;
            overflow-x: hidden;
        }

        /* Float Animation */
        @keyframes subtleFloat {
            0%, 100% {
                transform: translateY(0) rotate(var(--rotate, 0deg)) scale(var(--scale, 1));
            }
            50% {
                transform: translateY(-15px) rotate(calc(var(--rotate, 0deg) + 2deg)) scale(calc(var(--scale, 1) * 1.05));
            }
        }

        .floating-icon {
            animation: subtleFloat 20s ease-in-out infinite;
            will-change: transform;
            filter: drop-shadow(0 6px 10px rgba(0, 0, 0, 0.08));
            opacity: 0.75;
            transition: all 0.4s ease;
        }

        .floating-icon:hover {
            opacity: 0.9;
            transform: scale(1.15) !important;
        }

        .pointer-events-none {
            pointer-events: none;
        }

        .dashboard-wrapper {
            display: flex;
            height: 100vh;
            overflow: hidden;
        }

        /* User Profile Header Section - Enhanced Glassmorphism */
        .user-profile-header-section {
            padding: 1rem 0.75rem;
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            position: relative;
            overflow: hidden;
        }

        .user-profile-header-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg,
                transparent 0%,
                rgba(99, 102, 241, 0.3) 50%,
                transparent 100%);
            opacity: 0.6;
        }

        .user-profile-card {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem;
            background: rgba(255, 255, 255, 0.02);
            backdrop-filter: blur(25px);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2),
                        inset 0 1px 0 rgba(255, 255, 255, 0.2);
        }

        .user-profile-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.05), transparent);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .user-profile-card:hover {
            background: rgba(255, 255, 255, 0.12);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
            border-color: rgba(255, 255, 255, 0.18);
        }

        .user-profile-card:hover::before {
            opacity: 1;
        }

        .user-avatar-wrapper {
            position: relative;
            flex-shrink: 0;
        }

        .user-avatar-img {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .user-profile-card:hover .user-avatar-img {
            transform: scale(1.05);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
        }

        .user-status-indicator {
            position: absolute;
            bottom: 2px;
            right: 2px;
            width: 12px;
            height: 12px;
            background: linear-gradient(135deg, #10b981, #059669);
            border: 2px solid var(--sidebar-bg);
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: translateY(-50%) scale(1); opacity: 0.8; box-shadow: 0 0 0 0 rgba(99, 102, 241, 0.4); }
            70% { transform: translateY(-50%) scale(1.1); opacity: 1; box-shadow: 0 0 0 8px rgba(99, 102, 241, 0); }
            100% { transform: translateY(-50%) scale(1); opacity: 0.8; box-shadow: 0 0 0 0 rgba(99, 102, 241, 0); }
        }

        .user-details {
            flex: 1;
            min-width: 0;
        }

        .user-name {
            font-size: 0.875rem;
            font-weight: 900;
            color: orange !important;
            margin-bottom: 0.125rem;
            line-height: 1.1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .user-email {
            font-size: 0.75rem;
            color: white;
            letter-spacing: 0.2px;
        }

        .user-role {
            font-size: 0.7rem;
            color: #87A2FF;
            font-weight: 800;
            margin-top: 0.2rem;
            display: inline-block;
            padding: 0.15rem 0.5rem;
            background: rgba(99, 102, 241, 0.15);
            border-radius: 4px;
            letter-spacing: 0.5px;
        }

        /* Sidebar Styles - Enhanced Floating Design */
        .sidebar {
            width: 260px;
            background: linear-gradient(to right, #111827, #1f2937, #1e1b4b);
            backdrop-filter: blur(20px);
            color: white;
            position: relative;
            overflow: hidden;
            border-right: 1px solid rgba(255, 255, 255, 0.05);
            box-shadow: 4px 0 15px rgba(0, 0, 0, 0.1);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 12px 0 40px rgba(0, 0, 0, 0.3),
                        inset -1px 0 0 rgba(255, 255, 255, 0.1),
                        0 0 0 1px rgba(255, 255, 255, 0.05);
            overflow-y: auto;
            overflow-x: hidden;
            position: relative;
            border-right: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 1px;
            height: 100%;
            background: linear-gradient(180deg,
                transparent 0%,
                rgba(99, 102, 241, 0.3) 50%,
                transparent 100%);
            opacity: 0.4;
            z-index: 1;
            pointer-events: none;
        }

        /* Subtle grid overlay */
        .sidebar::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.02) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.02) 1px, transparent 1px);
            background-size: 20px 20px;
            opacity: 0.5;
            pointer-events: none;
        }

        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.02);
            border-radius: 3px;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--primary, #6366f1), var(--secondary, #8b5cf6));
            border-radius: 3px;
            transition: all 0.3s ease;
        }

        .sidebar::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, var(--primary-dark, #4f46e5), var(--secondary, #8b5cf6));
        }

        .sidebar-header {
            padding: 1rem 0.75rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.15) 0%, rgba(139, 92, 246, 0.15) 100%);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }

        .sidebar-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg,
                transparent 0%,
                rgba(99, 102, 241, 0.5) 50%,
                transparent 100%);
            opacity: 0.8;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1rem;
            font-weight: 700;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
            position: relative;
            z-index: 1;
        }

        .logo:hover {
            transform: translateX(4px);
            color: rgba(255, 255, 255, 0.95);
        }

        .logo-icon {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 24px rgba(99, 102, 241, 0.3);
            transition: all 0.3s ease;
        }

        .logo:hover .logo-icon {
            transform: scale(1.05) rotate(5deg);
            box-shadow: 0 12px 32px rgba(99, 102, 241, 0.4);
        }

        .nav-menu {
            padding: 1rem 0;
        }

        .nav-section {
            margin-bottom: 1.5rem;
        }

        .nav-section-title {
            padding: 1.5rem 1rem 0.75rem;
            margin: 0.5rem 1rem 0.25rem;
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: white;
            position: relative;
        }

        .nav-section-title::after {
            content: '';
            position: absolute;
            left: 1rem;
            bottom: 0.5rem;
            width: 20px;
            height: 1px;
            background: linear-gradient(90deg, rgba(99, 102, 241, 0.6), transparent);
        }

        .nav-item {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            border-radius: 0 12px 12px 0;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            margin: 0.25rem 1rem 0.25rem 0.5rem;
            position: relative;
            overflow: hidden;
            z-index: 1;
        }

        .nav-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 3px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            transform: scaleY(0);
            transition: transform 0.3s ease;
            transform-origin: center;
            border-radius: 0 2px 2px 0;
        }

        .nav-item:hover {
            background: rgba(255, 255, 255, 0.08);
            color: rgba(255, 255, 255, 0.95);
            border-color: rgba(255, 255, 255, 0.12);
            transform: translateX(4px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .nav-item:hover::before {
            transform: scaleY(1);
        }

        .nav-item.active {
            /* Gradiente premium - Blanco con sutiles tonos índigo */
            background: linear-gradient(135deg,
                rgba(255, 255, 255, 0.95) 0%,
                rgba(248, 250, 252, 0.98) 50%,
                rgba(255, 255, 255, 0.95) 100%
            );

            /* Borde sutil con gradiente */
            border: 1px solid;
            border-image: linear-gradient(135deg,
                rgba(99, 102, 241, 0.15),
                rgba(139, 92, 246, 0.15),
                rgba(99, 102, 241, 0.15)
            ) 1;

            /* Texto sofisticado */
            color: #374151;
            font-weight: 500;
            letter-spacing: -0.01em;

            /* Sombras premium */
            box-shadow:
                0 1px 3px rgba(0, 0, 0, 0.05),
                0 4px 12px rgba(99, 102, 241, 0.08),
                0 0 0 1px rgba(99, 102, 241, 0.05),
                inset 0 1px 0 rgba(255, 255, 255, 0.8);

            /* Efectos de transición premium */
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);

            /* Posicionamiento relativo para efectos */
            position: relative;
            z-index: 1;

            /* Efecto de brillo interno */
            overflow: hidden;
        }



        .nav-item.active::before {
            transform: scaleY(1);
        }

        .nav-item i {
            font-size: 0.9rem;
            margin-right: 0.5rem;
            transition: all 0.3s ease;
        }

        .nav-item:hover i {
            transform: scale(1.1);
            color: rgba(255, 255, 255, 0.95);
        }

        .nav-item.active i {
            color: var(--primary);
            transform: scale(1.1);
        }

        .nav-item.settings {
            background: rgba(245, 158, 11, 0.1);
            border-color: rgba(245, 158, 11, 0.2);
            color: rgba(245, 158, 11, 0.9);
        }

        .nav-item.settings:hover {
            background: rgba(245, 158, 11, 0.15);
            border-color: rgba(245, 158, 11, 0.3);
            color: #f59e0b;
        }

        .nav-item.settings::before {
            background: #f59e0b;
        }

        .nav-item.settings i {
            color: rgba(245, 158, 11, 0.9);
        }

        .nav-item.settings:hover i {
            color: #f59e0b;
        }

        .nav-item.logout {
            background: rgba(239, 68, 68, 0.1);
            border-color: rgba(239, 68, 68, 0.2);
            color: rgba(239, 68, 68, 0.9);
        }

        .nav-item.logout:hover {
            background: rgba(239, 68, 68, 0.15);
            border-color: rgba(239, 68, 68, 0.3);
            color: #ef4444;
        }

        .nav-item.logout::before {
            background: #ef4444;
        }

        .nav-item.logout i {
            color: rgba(239, 68, 68, 0.9);
        }

        .nav-item.logout:hover i {
            color: #ef4444;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: var(--bg-gray);
            overflow: hidden;
        }

        /* Content Area */
        .content-area {
            flex: 1;
            padding: 1rem;
            overflow-y: auto;
            background: var(--bg-gray);
        }

        /* User Profile Section */
        .user-profile-section {
            padding: 1rem;
            margin: 0.75rem;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0.05) 100%);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 0.75rem;
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
        }

        .user-profile-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .user-profile-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1rem;
            box-shadow: 0 2px 8px rgba(99, 102, 241, 0.3);
        }

        .user-profile-info {
            flex: 1;
        }

        .user-profile-name {
            font-size: 0.875rem;
            font-weight: 600;
            color: white;
            margin-bottom: 0.125rem;
        }

        .user-profile-email {
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.7);
        }

        /* Mobile Menu Toggle */
        .mobile-menu-toggle {
            position: fixed;
            top: 1rem;
            left: 1rem;
            z-index: 100;
            display: none;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            border: none;
            background: var(--sidebar-bg);
            color: white;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
            transition: all 0.2s ease;
            font-size: 1.1rem;
        }

        .mobile-menu-toggle:hover {
            background: var(--sidebar-hover);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
        }

        /* Hide hamburger menu when sidebar is open */
        .sidebar.open ~ .main-content .mobile-menu-toggle {
            opacity: 0;
            pointer-events: none;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .sidebar {
                position: fixed;
                left: -260px;
                top: 0;
                height: 100vh;
                z-index: 50;
            }

            .sidebar.open {
                left: 0;
            }

            .mobile-menu-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .search-bar {
                width: 250px;
            }

            .content-area {
                padding: 1rem;
            }
        }

        @media (max-width: 768px) {
            .search-bar {
                width: 200px;
            }

            .top-header {
                padding: 1rem;
            }

            .content-area {
                padding: 0.75rem;
            }

            .user-info {
                display: none;
            }
        }

        @media (max-width: 640px) {
            .search-bar {
                display: none;
            }

            .header-right {
                gap: 0.5rem;
            }
        }
    </style>
</head>

<body>
    <!-- Fondo con formas geométricas -->
    <div class="fixed inset-0 -z-10 bg-white">
        <!-- Iconos de gestión de servicios -->
        <div class="absolute inset-0 overflow-hidden pointer-events-none">
            <!-- Fila superior -->
            <div class="absolute top-4 left-4 w-24 h-24 text-blue-400/50 transform -rotate-6">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
            </div>
            <div class="absolute top-8 right-24 w-26 h-26 text-indigo-400/50 transform rotate-12">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
            </div>
            <div class="absolute top-6 right-1/4 w-22 h-22 text-pink-400/50 transform rotate-3">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                </svg>
            </div>
            <div class="absolute top-10 left-1/4 w-24 h-24 text-purple-400/50 transform -rotate-8">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>

            <!-- Centro izquierda -->
            <div class="absolute top-1/4 -left-2 w-32 h-32 text-emerald-400/50 transform -rotate-3">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
            </div>
            <div class="absolute top-1/3 left-1/4 w-26 h-26 text-amber-400/50 transform rotate-8">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="absolute top-1/2 left-8 w-28 h-28 text-cyan-400/50 transform -rotate-12">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>

            <!-- Centro derecha -->
            <div class="absolute top-1/3 -right-6 w-28 h-28 text-amber-400/50 transform rotate-6">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <div class="absolute top-1/4 right-1/4 w-24 h-24 text-purple-400/50 transform -rotate-12">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
                </svg>
            </div>
            <div class="absolute top-1/2 right-1/4 w-28 h-28 text-red-400/50 transform rotate-12">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
            </div>

            <!-- Inferior izquierda -->
            <div class="absolute bottom-20 left-6 w-28 h-28 text-rose-400/50 transform -rotate-12">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
            <div class="absolute bottom-28 left-1/3 w-24 h-24 text-teal-400/50 transform rotate-6">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
            </div>
            <div class="absolute bottom-12 left-1/4 w-26 h-26 text-lime-400/50 transform -rotate-6">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>

            <!-- Inferior derecha -->
            <div class="absolute bottom-16 -right-4 w-32 h-32 text-violet-400/50 transform rotate-9">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
            </div>
            <div class="absolute bottom-28 right-1/4 w-26 h-26 text-yellow-400/50 transform -rotate-8">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
            </div>
            <div class="absolute bottom-10 right-1/3 w-24 h-24 text-orange-400/50 transform rotate-4">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4" />
                </svg>
            </div>

            <!-- Centro -->
            <div class="absolute top-1/3 left-1/2 w-30 h-30 text-pink-400/50 transform -rotate-3">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z" />
                </svg>
            </div>
            <div class="absolute top-2/3 left-1/3 w-28 h-28 text-cyan-400/50 transform rotate-6">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
            </div>
        </div>
    </div>

    <div class="dashboard-wrapper" x-data="{ sidebarOpen: false }">
        <!-- Sidebar -->
        <aside class="sidebar" :class="{ 'open': sidebarOpen }">
            <!-- User Profile Section -->
            <div class="user-profile-header-section">
                <div class="user-profile-card">
                    <div class="user-avatar-wrapper">
                        <img src="{{ asset('images/cochito.gif') }}" alt="Usuario" class="user-avatar-img">
                        <div class="user-status-indicator"></div>
                    </div>
                    <div class="user-details">
                        <div class="user-name">{{ Auth::user()->name }}</div>
                        <div class="user-email">{{ Auth::user()->email }}</div>
                        <div class="user-role">{{ Auth::user()->roles->first()->name }}</div>
                    </div>
                </div>
            </div>

            <div class="sidebar-header">
                <a href="{{ route('home.home') }}" class="logo">
                    <div class="logo-icon">
                        <i class="bi bi-graph-up"></i>
                    </div>
                    <span>ERP MTISS</span>
                </a>
            </div>

            <nav class="nav-menu">
                <div class="nav-section">
                    <div class="nav-section-title">Principal</div>
                    <a href="{{ route('home.home') }}" class="nav-item {{ request()->routeIs('home.home') ? 'active' : '' }}">
                        <i class="bi bi-house-door"></i>
                        <span>Dashboard</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Navegación</div>
                    @foreach ($items as $route => $data)
                        @if (in_array($route, $permissions->toArray()))
                            <a href="{{ route($route) }}" class="nav-item {{ request()->routeIs($route) ? 'active' : '' }}">
                                <i class="bi {{ $data['icon'] }}"></i>
                                <span>{{ $data['name'] }}</span>
                            </a>
                        @endif
                    @endforeach
                </div>

                <div class="mt-auto pt-2 border-t border-white/10">
                    <div class="nav-section-title">Cuenta</div>
                    <a href="#" class="nav-item" data-bs-toggle="modal" data-bs-target="#modalcambiarmicontraseña">
                        <i class="bi bi-shield-lock text-indigo-400"></i>
                        <span>Cambiar Contraseña</span>
                    </a>
                    <a href="#" class="nav-item text-rose-400 hover:text-rose-300" onclick="event.preventDefault(); document.getElementById('logout-form').submit()">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Cerrar Sesión</span>
                    </a>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
                        @csrf
                    </form>
                </div>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Mobile Menu Toggle -->
            <button class="mobile-menu-toggle" @click="sidebarOpen = !sidebarOpen">
                <i class="bi bi-list"></i>
            </button>

            <!-- Content Area -->
            <div class="content-area">
                {{ $slot }}
            </div>
        </main>
    </div>

    <!-- Componente de alertas -->
    <x-dashboard.alerts />

    <!-- Modals -->
    @include('core::user.modalcambiarmicontraseña')

    <!-- Scripts -->
    {{-- Alpine va en resources/js/app.js (sin CDN) --}}
    <script>
        // Fallback for mobile menu toggle
        document.addEventListener('DOMContentLoaded', function() {
            const toggleButton = document.querySelector('.mobile-menu-toggle');
            const sidebar = document.querySelector('.sidebar');

            if (toggleButton && sidebar) {
                toggleButton.addEventListener('click', function() {
                    sidebar.classList.toggle('open');
                });

                // Close sidebar when clicking outside
                document.addEventListener('click', function(e) {
                    if (window.innerWidth <= 1024) {
                        if (!sidebar.contains(e.target) && !toggleButton.contains(e.target)) {
                            sidebar.classList.remove('open');
                        }
                    }
                });

                // Close sidebar when window resizes to desktop
                window.addEventListener('resize', function() {
                    if (window.innerWidth > 1024) {
                        sidebar.classList.remove('open');
                    }
                });
            }
        });
    </script>
    @vite(['resources/js/app.js'])
    <script src="/app/index.js"></script>
    @yield('scripts')
</body>

</html>
