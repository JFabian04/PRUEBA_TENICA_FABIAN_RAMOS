<!-- GROUP MODAL -->
<div id="groupModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-4">
        <div class="bg-indigo-600 text-white p-6 rounded-t-xl">
            <h3 class="text-xl font-bold" id="groupModalTitle">Nuevo Grupo</h3>
        </div>
        <form id="groupForm" class="p-6 space-y-4">
            <input type="hidden" id="groupId" name="id">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Nombre del Grupo</label>
                <input type="text" id="groupName" name="name"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Descripción</label>
                <textarea id="groupDescription" name="description" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500"
                    rows="3"></textarea>
            </div>
            <div>
                <label class="flex items-center">
                    <input type="checkbox" id="groupActive" name="is_active" class="mr-2" checked>
                    <span class="text-sm font-medium text-gray-700">Grupo activo</span>
                </label>
            </div>
            <div class="flex justify-end space-x-3 pt-4">
                <button type="button" data-close-modal="group"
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
