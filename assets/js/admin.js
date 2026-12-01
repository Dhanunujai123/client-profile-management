/**
 * Admin Dashboard Interactions (Sidebar Toggle & Delete Modal)
 */
document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('adminSidebar');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const closeBtn = document.getElementById('sidebarCloseBtn');
    const backdrop = document.getElementById('sidebarBackdrop');

    function openSidebar() {
        sidebar?.classList.add('open');
        backdrop?.classList.add('show');
    }

    function closeSidebar() {
        sidebar?.classList.remove('open');
        backdrop?.classList.remove('show');
    }

    toggleBtn?.addEventListener('click', openSidebar);
    closeBtn?.addEventListener('click', closeSidebar);
    backdrop?.addEventListener('click', closeSidebar);

    // Populate delete confirmation modal
    const deleteButtons = document.querySelectorAll('.delete-profile-btn');
    const deleteIdInput = document.getElementById('deleteProfileIdInput');
    const deleteNameText = document.getElementById('deleteProfileNameText');

    deleteButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (deleteIdInput) {
                deleteIdInput.value = btn.getAttribute('data-profile-id') || '';
            }
            if (deleteNameText) {
                deleteNameText.textContent = btn.getAttribute('data-profile-name') || '';
            }
        });
    });
});
