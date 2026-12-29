// App settings default
let appSettings = {
	appTheme: 'light',
	appSidebar: 'full',
	appColor: 'blue',
};

// Update settings
function setAppSettings(newSettings = {}) {
	appSettings = {
		...appSettings,
		...newSettings
	};
	applySettings();
}

// Apply settings to DOM
function applySettings() {
	document.documentElement.setAttribute("data-bs-theme", appSettings.appTheme);

	if (window.innerWidth >= 1200) {
		if (! document.documentElement.hasAttribute("data-app-sidebar")) {
			document.documentElement.setAttribute("data-app-sidebar", appSettings.appSidebar);
		}
	}

	document.documentElement.setAttribute("data-color-theme", appSettings.appColor);
}

// Initialize
document.addEventListener("DOMContentLoaded", applySettings);
document.addEventListener("emca:page-load", applySettings);
window.setAppSettings = setAppSettings;
