(function () {
	"use strict";

	var cfg = window.tallberggkModulesAdmin;
	if (!cfg) {
		return;
	}

	function setStatus(row, message, type) {
		var el = row.querySelector(".tallberggk-module-status");
		if (!el) {
			return;
		}
		el.textContent = message || "";
		el.classList.remove("is-error", "is-ok");
		if (type) {
			el.classList.add(type);
		}
	}

	function setSettingsCell(row, enabled, settingsUrl, openLabel, emptyLabel) {
		var cell = row.querySelector(".tallberggk-col-settings");
		if (!cell) {
			return;
		}

		cell.replaceChildren();

		if (enabled && settingsUrl) {
			var link = document.createElement("a");
			link.href = settingsUrl;
			link.textContent = openLabel;
			cell.appendChild(link);
			return;
		}

		var span = document.createElement("span");
		span.className = "description";
		span.textContent = emptyLabel;
		cell.appendChild(span);
	}

	function onToggle(event) {
		var input = event.currentTarget;
		var row = input.closest("tr[data-module]");
		if (!row) {
			return;
		}

		var moduleId = row.getAttribute("data-module");
		var enabled = input.checked;
		var label = row.querySelector(".tallberggk-switch");

		input.disabled = true;
		if (label) {
			label.classList.add("tallberggk-switch--busy");
		}
		setStatus(row, cfg.i18n.saving, "");

		var body = new URLSearchParams();
		body.set("action", "tallberggk_toggle_module");
		body.set("nonce", cfg.nonce);
		body.set("module", moduleId);
		body.set("enabled", enabled ? "1" : "0");

		fetch(cfg.ajaxUrl, {
			method: "POST",
			credentials: "same-origin",
			headers: {
				"Content-Type": "application/x-www-form-urlencoded; charset=UTF-8",
			},
			body: body.toString(),
		})
			.then(function (res) {
				return res.json();
			})
			.then(function (json) {
				if (!json || !json.success) {
					throw new Error(
						(json && json.data && json.data.message) || cfg.i18n.error
					);
				}

				setSettingsCell(
					row,
					!!json.data.enabled,
					json.data.settings_url || "",
					cfg.i18n.open,
					cfg.i18n.empty
				);
				setStatus(row, cfg.i18n.saved, "is-ok");
			})
			.catch(function (err) {
				input.checked = !enabled;
				setStatus(row, err.message || cfg.i18n.error, "is-error");
			})
			.finally(function () {
				input.disabled = false;
				if (label) {
					label.classList.remove("tallberggk-switch--busy");
				}
			});
	}

	document.querySelectorAll(".tallberggk-switch__input").forEach(function (input) {
		input.addEventListener("change", onToggle);
	});
})();