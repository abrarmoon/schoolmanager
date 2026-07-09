(() => {
	const desktopToggle = document.getElementById('desktopSidebarToggle');

	if (desktopToggle) {
		desktopToggle.addEventListener('click', () => {
			document.body.classList.toggle('sidebar-collapsed');
		});
	}
})();
