@php
    // Importar el helper de permisos para obtener los permisos del usuario actual
    use App\Helpers\PermissionHelper;
    $permissions = PermissionHelper::getUserPermissions(); // Obtener permisos del usuario
@endphp

<style>
.header-snow {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 0.75rem 1rem;
    margin: 0 0 1rem 0;
    position: relative;
    overflow: hidden;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.06);
    transition: all 0.3s ease;
}

.header-snow::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 1px;
    background: linear-gradient(90deg, #8b5cf6, #3b82f6, #8b5cf6);
    background-size: 200% 100%;
    opacity: 0;
    transition: opacity 0.4s ease;
    animation: gradient-shift 3s ease infinite;
}

.header-snow:hover {
    box-shadow: 0 3px 12px rgba(0, 0, 0, 0.12);
    transform: translateY(-1px);
}

.header-snow:hover::before {
    opacity: 1;
}

@keyframes gradient-shift {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

.header-container {
    margin: 0;
    position: relative;
    z-index: 1;
}

.header-content {
    display: flex;
    align-items: flex-end;
    justify-content: flex-start;
    gap: 1rem;
}

.header-left {
    flex: 1;
    min-width: 0;
}

.breadcrumb-snow {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    margin-bottom: 0.5rem;
    font-size: 0.6875rem;
    font-weight: 500;
    letter-spacing: 0.025em;
}

.breadcrumb-snow a {
    color: #6b7280;
    text-decoration: none;
    transition: all 0.3s ease;
    padding: 0.125rem 0.375rem;
    border-radius: 4px;
    position: relative;
    background: rgba(139, 92, 246, 0.05);
    border: 1px solid rgba(139, 92, 246, 0.1);
}

.breadcrumb-snow a:hover {
    color: #8b5cf6;
    background: rgba(139, 92, 246, 0.1);
    border-color: rgba(139, 92, 246, 0.2);
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(139, 92, 246, 0.15);
}

.breadcrumb-snow .separator {
    color: #9ca3af;
    margin: 0 0.0625rem;
    font-weight: 400;
}

.breadcrumb-snow .home-icon {
    color: #8b5cf6;
    font-size: 0.6875rem;
    padding: 0.125rem;
    border-radius: 4px;
    background: rgba(139, 92, 246, 0.1);
    border: 1px solid rgba(139, 92, 246, 0.2);
    transition: all 0.3s ease;
}

.breadcrumb-snow .home-icon:hover {
    background: rgba(139, 92, 246, 0.15);
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(139, 92, 246, 0.2);
}

.header-title-snow {
    font-size: 1.25rem;
    font-weight: 700;
    color: #1f2937;
    margin: 0;
    line-height: 1.2;
    letter-spacing: -0.025em;
    position: relative;
}

.header-title-snow::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 30px;
    height: 1px;
    background: linear-gradient(90deg, #8b5cf6, #3b82f6);
    border-radius: 1px;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.header-snow:hover .header-title-snow::after {
    opacity: 1;
}

.header-actions-snow {
    flex-shrink: 0;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-snow {
    background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
    color: white;
    border: none;
    border-radius: 6px;
    padding: 0.375rem 0.875rem;
    font-weight: 600;
    font-size: 0.75rem;
    letter-spacing: 0.025em;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    position: relative;
    overflow: hidden;
    box-shadow: 0 2px 6px rgba(139, 92, 246, 0.25);
}

.btn-snow::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.6s ease;
}

.btn-snow:hover {
    background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(139, 92, 246, 0.35);
}

.btn-snow:hover::before {
    left: 100%;
}

.btn-snow:active {
    transform: translateY(-1px);
}

.btn-snow i {
    font-size: 0.6875rem;
}

@media (max-width: 768px) {
    .header-snow {
        padding: 0.625rem 0.875rem;
        margin: 0 0 0.875rem 0;
        border-radius: 6px;
    }
    
    .header-content {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.75rem;
    }
    
    .header-title-snow {
        font-size: 1.125rem;
    }
    
    .breadcrumb-snow {
        font-size: 0.625rem;
        margin-bottom: 0.375rem;
        gap: 0.1875rem;
    }
    
    .btn-snow {
        padding: 0.3125rem 0.75rem;
        font-size: 0.6875rem;
    }
    
    .header-actions-snow {
        width: 100%;
        justify-content: flex-start;
    }
}

@media (max-width: 480px) {
    .header-title-snow {
        font-size: 1rem;
    }
    
    .header-snow {
        padding: 0.5rem 0.75rem;
    }
    
    .btn-snow {
        padding: 0.25rem 0.625rem;
        font-size: 0.625rem;
        gap: 0.25rem;
    }
}
</style>

<div class="header-snow">
    <!-- Figuras decorativas oscuras (detrás del contenido) -->
    <div class="absolute -top-6 -right-6 w-24 h-24 text-gray-800/10 transform rotate-12">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
        </svg>
    </div>
    <div class="absolute top-1/4 -left-6 w-20 h-20 text-gray-800/10 transform -rotate-12">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
    </div>
    <div class="absolute bottom-1/3 right-1/4 w-16 h-16 text-gray-800/10 transform rotate-6">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
        </svg>
    </div>
    <div class="header-container">
        <div class="header-content">
            <div class="header-left">
                <div id="links-header" class="breadcrumb-snow">
                    <!-- Enlace a la página de inicio -->
                    <a href="/" class="home-icon"><i class="bi bi-house-fill"></i></a>
                </div>
                <h1 class="header-title-snow">
                    {{ $title }}
                </h1>
            </div>

            @isset($button)
                @if (in_array($button['url'], $permissions->toArray()))
                    <!-- Mostrar botón si el usuario tiene permiso -->
                    <div class="header-actions-snow">
                        <a class="btn-snow" href="{{ route($button['url']) }}">
                            <i class="bi bi-plus-lg"></i>
                            {{ $button['name'] }}
                        </a>
                    </div>
                @endif
            @endisset
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', e => {
        let links = document.getElementById('links-header'); // Obtener el contenedor de enlaces
        let urls = window.location.pathname.split('/'); // Dividir la URL actual en segmentos
        urls.shift(); // Eliminar el primer elemento vacío del array

        let text = ''; // Variable para almacenar el texto del enlace
        let url = ''; // Variable para construir la URL de los enlaces
        urls.forEach((element, index) => {
            text = element; // Crear texto para el enlace
            url += '/' + element; // Construir la URL progresivamente
            
            if (index > 0) {
                links.innerHTML += `<span class="separator">›</span>`;
            }
            
            links.innerHTML +=
                `<a href="${url}">${text}</a>`; // Añadir enlace al contenedor
        });
    })
</script>
