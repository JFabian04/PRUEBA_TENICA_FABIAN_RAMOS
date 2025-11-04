<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Usuario - Colsubsidio</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @vite(['resources/js/dashboard.js'])
</head>

<body class="bg-gray-50 min-h-screen">
    <!-- Header -->
    <header class="bg-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <i class="fas fa-file-upload text-indigo-600 text-2xl mr-3"></i>
                    <h1 class="text-2xl font-bold text-gray-800">Colsubsidio</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <div class="text-right">
                        <p class="text-sm font-medium text-gray-700" id="userName"></p>
                        <p class="text-xs text-gray-500">Usuario</p>
                    </div>
                    <button id="logoutBtn"
                        class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg transition">
                        <i class="fas fa-sign-out-alt mr-2"></i>Cerrar Sesión
                    </button>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Storage Info Card -->
        <div class="bg-gradient-to-r from-indigo-500 to-purple-600 rounded-2xl shadow-xl p-6 mb-8 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold mb-2">Almacenamiento</h2>
                    <p class="text-indigo-100">Cuota disponible para tus archivos</p>
                </div>
                <i class="fas fa-hdd text-6xl opacity-20"></i>
            </div>
            <div class="mt-6">
                <div class="flex justify-between text-sm mb-2">
                    <span id="storageUsedText">Calculando...</span>
                    <span id="storageQuotaText"></span>
                </div>
                <div class="w-full bg-indigo-300 rounded-full h-4">
                    <div id="storageBar" class="bg-white rounded-full h-4 transition-all duration-500"
                        style="width: 0%"></div>
                </div>
                <p class="text-sm text-indigo-100 mt-2">
                    <i class="fas fa-info-circle mr-1"></i>
                    <span id="storagePercentage">0%</span> utilizado
                </p>
            </div>
        </div>

        <!-- Alert Messages -->
        <div id="alert" class="hidden mb-6 p-4 rounded-lg"></div>

        <!-- Upload Section -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
            <h2 class="text-xl font-bold text-gray-800 mb-4">
                <i class="fas fa-cloud-upload-alt text-indigo-600 mr-2"></i>
                Subir Archivo
            </h2>

            <form id="uploadForm" class="space-y-4">
                <!-- Drag & Drop Zone -->
                <div id="dropZone"
                    class="border-2 border-dashed border-gray-300 rounded-xl p-8 text-center hover:border-indigo-500 transition cursor-pointer bg-gray-50">
                    <i class="fas fa-cloud-upload-alt text-5xl text-gray-400 mb-4"></i>
                    <p class="text-gray-600 mb-2">
                        <span class="font-semibold text-indigo-600">Click para seleccionar</span> o arrastra el archivo
                        aquí
                    </p>
                    <p class="text-sm text-gray-500">Tamaño máximo: 100MB</p>
                    <input type="file" id="fileInput" name="file" class="hidden" required>
                </div>

                <!-- Selected File Info -->
                <div id="fileInfo" class="hidden bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <i class="fas fa-file text-blue-600 text-2xl mr-3"></i>
                            <div>
                                <p id="fileName" class="font-semibold text-gray-800"></p>
                                <p id="fileSize" class="text-sm text-gray-600"></p>
                            </div>
                        </div>
                        <button type="button" id="clearFileBtn" class="text-red-500 hover:text-red-700">
                            <i class="fas fa-times-circle text-xl"></i>
                        </button>
                    </div>
                </div>

                <!-- Upload Progress -->
                <div id="uploadProgress" class="hidden">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm font-medium text-gray-700">Subiendo archivo...</span>
                        <span id="progressPercent" class="text-sm font-medium text-indigo-600">0%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <div id="progressBar" class="bg-indigo-600 h-2 rounded-full transition-all" style="width: 0%">
                        </div>
                    </div>
                </div>

                <button disabled type="submit" id="uploadBtn"
                    class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-6 rounded-lg transition transform hover:scale-105 flex items-center justify-center disabled:opacity-50 disabled:cursor-not-allowed">
                    <i class="fas fa-upload mr-2"></i>
                    <span>Subir Archivo</span>
                </button>
            </form>
        </div>

        <!-- Files List -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-gray-800">
                    <i class="fas fa-folder-open text-indigo-600 mr-2"></i>
                    Mis Archivos
                </h2>
                <span id="filesCount"
                    class="bg-indigo-100 text-indigo-800 px-3 py-1 rounded-full text-sm font-semibold">
                    0 archivos
                </span>
            </div>

            <div id="filesContainer">
                <div class="text-center py-12">
                    <i class="fas fa-spinner fa-spin text-4xl text-gray-400 mb-4"></i>
                    <p class="text-gray-500">Cargando archivos...</p>
                </div>
            </div>
        </div>
    </main>
</body>

</html>
