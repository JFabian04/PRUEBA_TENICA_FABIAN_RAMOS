<!-- USER MODAL -->
<div id="userModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
        <div class="bg-indigo-600 text-white p-6 rounded-t-xl">
            <h3 class="text-xl font-bold" id="userModalTitle">Nuevo Usuario</h3>
        </div>
        <form id="userForm" class="p-6 space-y-4">
            <input type="hidden" id="userId" name="id">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Nombre</label>
                <input type="text" id="userName" name="name"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                <input type="email" id="userEmail" name="email"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500" required>
            </div>
            <div id="passwordField">
                <label class="block text-sm font-medium text-gray-700 mb-2">Contraseña</label>
                <input type="password" id="userPassword" name="password"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Rol</label>
                <select id="userRole" name="role_id"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500" required>
                    <option value="">Seleccionar...</option>
                </select>
            </div>
            <div>
                <label class="flex items-center">
                    <input type="checkbox" id="userActive" name="is_active" class="mr-2" checked>
                    <span class="text-sm font-medium text-gray-700">Usuario activo</span>
                </label>
            </div>
            <div id="userQuotaField" class="hidden">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Cuota de Almacenamiento (MB)
                </label>
                <input type="number" id="userQuotaMb" name="quota_mb"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500" min="1"
                    step="0.01">
                <div class="mt-2">
                    <label class="flex items-center">
                        <input type="checkbox" id="userQuotaActive" name="quota_active" class="mr-2">
                        <span class="text-sm text-gray-600">Activar cuota personalizada (desactiva cuotas de
                            grupo/global)</span>
                    </label>
                </div>
            </div>
            <div class="flex justify-end space-x-3 pt-4">
                <button type="button" data-close-modal="user"
                    class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                    Cancelar
                </button>
                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                    Guardar
                </button>
            </div>
        </form>
    </div>
</div>
