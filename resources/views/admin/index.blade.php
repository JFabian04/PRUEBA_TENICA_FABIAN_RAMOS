<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - Colsubsidio</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @vite(['resources/js/admin/index.js'])
</head>

<body class="bg-gray-50">
    <!-- Header -->
    @include('admin.components.header')

    <!-- Tabs Navigation -->
    @include('admin.components.tabs-navigation')

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Alert Messages -->
        <div id="alert" class="hidden mb-6 p-4 rounded-lg"></div>

        <!-- USERS TAB -->
        <div id="usersTab" class="tab-content">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold text-gray-800">
                        <i class="fas fa-users text-indigo-600 mr-2"></i>Gestión de Usuarios
                    </h2>
                    <button data-modal="user"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg transition">
                        <i class="fas fa-plus mr-2"></i>Nuevo Usuario
                    </button>
                </div>
                <div id="usersContainer">
                    <div class="text-center py-12">
                        <i class="fas fa-spinner fa-spin text-4xl text-gray-400"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- GROUPS TAB -->
        <div id="groupsTab" class="tab-content hidden">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold text-gray-800">
                        <i class="fas fa-layer-group text-indigo-600 mr-2"></i>Gestión de Grupos
                    </h2>
                    <button data-modal="group"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg transition">
                        <i class="fas fa-plus mr-2"></i>Nuevo Grupo
                    </button>
                </div>
                <div id="groupsContainer">
                    <div class="text-center py-12">
                        <i class="fas fa-spinner fa-spin text-4xl text-gray-400"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- QUOTAS TAB -->
        <div id="quotasTab" class="tab-content hidden">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold text-gray-800">
                        <i class="fas fa-database text-indigo-600 mr-2"></i>Gestión de Cuotas de Almacenamiento
                    </h2>
                    <button data-action="sync-quotas"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg transition">
                        <i class="fas fa-sync-alt mr-2"></i>Sincronizar Cuotas
                    </button>
                </div>
                <div class="mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                    <p class="text-sm text-blue-800">
                        <i class="fas fa-info-circle mr-2"></i>
                        <strong>NOTA:</strong> Las cuotas de usuario se editan desde el modal de usuario.
                    </p>
                </div>
                <div id="quotasContainer">
                    <div class="text-center py-12">
                        <i class="fas fa-spinner fa-spin text-4xl text-gray-400"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- EXTENSIONS TAB -->
        <div id="extensionsTab" class="tab-content hidden">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold text-gray-800">
                        <i class="fas fa-ban text-red-600 mr-2"></i>Extensiones Bloqueadas
                    </h2>
                    <button data-modal="extension"
                        class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg transition">
                        <i class="fas fa-plus mr-2"></i>Bloquear Extensión
                    </button>
                </div>
              
                <div id="extensionsContainer">
                    <div class="text-center py-12">
                        <i class="fas fa-spinner fa-spin text-4xl text-gray-400"></i>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Modals -->
    @include('admin.components.user-modal')
    @include('admin.components.group-modal')
    @include('admin.components.quota-modal')
    @include('admin.components.extension-modal')
    @include('admin.components.assign-groups-modal')
</body>

</html>
