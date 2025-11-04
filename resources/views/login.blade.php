<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login - Sistema de Archivos Colsubsidio</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8">
            <!-- Logo -->
            <div class="text-center mb-8">
                <div class="inline-block bg-indigo-600 text-white rounded-full p-4 mb-4">
                    <i class="fas fa-file-upload text-4xl"></i>
                </div>
                <h1 class="text-3xl font-bold text-gray-800">Colsubsidio</h1>
                <p class="text-gray-600 mt-2">Sistema de Gestión de Archivos</p>
            </div>

            <!-- Alert Messages -->
            <div id="alert" class="hidden mb-4 p-4 rounded-lg"></div>

            <!-- Login Form -->
            <form id="loginForm">
                <div class="mb-6">
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="email">
                        <i class="fas fa-envelope mr-2"></i>Correo Electrónico
                    </label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                        placeholder="usuario@ejemplo.com"
                        required
                    >
                </div>

                <div class="mb-6">
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="password">
                        <i class="fas fa-lock mr-2"></i>Contraseña
                    </label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                        placeholder="••••••••"
                        required
                    >
                </div>

                <button 
                    type="submit" 
                    id="loginBtn"
                    class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-4 rounded-lg transition duration-200 transform hover:scale-105 flex items-center justify-center"
                >
                    <i class="fas fa-sign-in-alt mr-2"></i>
                    <span id="loginBtnText">Iniciar Sesión</span>
                    <i class="fas fa-spinner fa-spin ml-2 hidden" id="loginSpinner"></i>
                </button>
            </form>

            <!-- Demo Credentials -->
            <div class="mt-8 p-4 bg-blue-50 rounded-lg border border-blue-200">
                <p class="text-sm font-semibold text-blue-800 mb-2">
                    <i class="fas fa-info-circle mr-2"></i>Credenciales de Prueba:
                </p>
                <div class="text-xs space-y-1 text-blue-700">
                    <p><strong>Usuario:</strong> usuario@colsubsidio.com / user123</p>
                    <p><strong>Admin:</strong> admin@colsubsidio.com / admin123</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        const API_URL = 'http://localhost:8000/api';
        
        // Helper: Limpiar errores inline del formulario
        function clearFormErrors(form) {
            if (!form) return;
            form.querySelectorAll('.form-error').forEach(n => n.remove());
            form.querySelectorAll('.border-red-500').forEach(el => {
                el.classList.remove('border-red-500');
                el.classList.add('border-gray-300');
            });
        }
        
        // Helper: Mostrar errores inline debajo de cada campo
        function showFormErrors(form, errors) {
            if (!form || !errors) return;
            clearFormErrors(form);
            
            let firstEl = null;
            
            for (const key in errors) {
                const messages = errors[key];
                const field = form.querySelector(`[name="${key}"]`) || form.querySelector(`#${key}`);
                if (field) {
                    field.classList.remove('border-gray-300');
                    field.classList.add('border-red-500');
                    const err = document.createElement('p');
                    err.className = 'text-sm text-red-600 mt-1 form-error';
                    err.textContent = messages.join(' ');
                    field.parentNode.insertBefore(err, field.nextSibling);
                    
                    if (!firstEl) firstEl = field;
                } else {
                    // Si no se encuentra el campo, mostrar como toast fallback
                    showAlert(messages.join(' '), 'error');
                }
            }
            
            if (firstEl) {
                firstEl.focus();
                firstEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
        
        document.getElementById('loginForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const form = document.getElementById('loginForm');
            const loginBtn = document.getElementById('loginBtn');
            const loginBtnText = document.getElementById('loginBtnText');
            const loginSpinner = document.getElementById('loginSpinner');
            const alertDiv = document.getElementById('alert');
            
            // Limpiar errores previos
            clearFormErrors(form);
            alertDiv.classList.add('hidden');
            
            // Disable button
            loginBtn.disabled = true;
            loginBtnText.textContent = 'Iniciando...';
            loginSpinner.classList.remove('hidden');
            
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            
            try {
                const response = await fetch(`${API_URL}/login`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ email, password })
                });
                
                const data = await response.json();
                
                // Manejar errores de validación (422 o 200 con errors)
                if (response.status === 422 || (response.status === 200 && data && data.errors)) {
                    showFormErrors(form, data.errors || {});
                    loginBtn.disabled = false;
                    loginBtnText.textContent = 'Iniciar Sesión';
                    loginSpinner.classList.add('hidden');
                    return;
                }
                
                if (response.ok && data.success) {
                    // Save token and user info
                    localStorage.setItem('auth_token', data.data.token);
                    localStorage.setItem('user', JSON.stringify(data.data.user));
                    
                    // Show success message
                    showAlert('¡Login exitoso! Redirigiendo...', 'success');
                    
                    // Redirect based on role
                    setTimeout(() => {
                        if (data.data.user.role === 'admin') {
                            window.location.href = '/admin';
                        } else {
                            window.location.href = '/dashboard';
                        }
                    }, 1000);
                } else {
                    showAlert(data.error || 'Error al iniciar sesión', 'error');
                    loginBtn.disabled = false;
                    loginBtnText.textContent = 'Iniciar Sesión';
                    loginSpinner.classList.add('hidden');
                }
            } catch (error) {
                showAlert('Error de conexión. Verifica que el servidor esté corriendo.', 'error');
                loginBtn.disabled = false;
                loginBtnText.textContent = 'Iniciar Sesión';
                loginSpinner.classList.add('hidden');
            }
        });
        
        function showAlert(message, type) {
            const alertDiv = document.getElementById('alert');
            alertDiv.className = `mb-4 p-4 rounded-lg ${type === 'success' ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-red-100 text-red-800 border border-red-200'}`;
            alertDiv.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} mr-2"></i>
                ${message}
            `;
            alertDiv.classList.remove('hidden');
        }
    </script>
</body>
</html>
