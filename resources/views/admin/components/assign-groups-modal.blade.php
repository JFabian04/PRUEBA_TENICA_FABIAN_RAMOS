<!-- Assign Groups Modal -->
<div id="assignGroupsModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl shadow-2xl max-w-md w-full p-6">
            <h3 class="text-xl font-bold text-gray-800 mb-4">
                <i class="fas fa-users text-green-600 mr-2"></i>Asignar Grupos
            </h3>
            <form id="assignGroupsForm">
                <input type="hidden" id="assignUserId" name="user_id">

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Usuario</label>
                    <input type="text" id="assignUserName" name="user_name" readonly
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Grupos Disponibles
                    </label>
                    <div id="groupsCheckboxList"
                        class="space-y-2 max-h-60 overflow-y-auto border border-gray-200 rounded-lg p-3">
                        <!-- Checkboxes will be populated here -->
                    </div>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button" data-close-modal="assignGroups"
                        class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                        <i class="fas fa-save mr-2"></i>Asignar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
