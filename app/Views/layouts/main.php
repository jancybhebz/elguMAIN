<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
	<meta name="description" content="Municipal Government of Paete administration portal">

	<?php $preferences = $SystemPreferences ?? ['application_name' => 'Municipal Government of Paete', 'favicon_path' => null]; ?>
	<title><?= esc($title ?? ''); ?> | <?= esc($preferences['application_name']); ?></title>

	<link rel="shortcut icon" href="<?= esc(! empty($preferences['favicon_path']) ? base_url($preferences['favicon_path']) : base_url('favicon.ico'), 'attr'); ?>" />
	<link href="<?= base_url('assets/css/bootstrap.min.css'); ?>" rel="stylesheet">
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
	<link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
	<link href="https://cdn.datatables.net/2.3.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
	<link href="https://cdn.datatables.net/responsive/3.0.7/css/responsive.bootstrap5.min.css" rel="stylesheet">
	<link href="<?= base_url('assets/css/layout-tuning.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/layout-tuning.css') ?: '1'; ?>" rel="stylesheet">
	<link href="<?= base_url('assets/css/legislative.css') ?>" rel="stylesheet">
	<link href="<?= base_url('assets/css/ui-theme.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/ui-theme.css') ?: '1'; ?>" rel="stylesheet">
	<?php
	$uiThemeService = new \App\Services\UiThemeService();
	$uiThemeResolved = $uiThemeService->resolveFromPreferences($preferences);
	$uiThemeConfig = $uiThemeResolved['config'];
	?>
	<style <?= csp_style_nonce() ?>><?= $uiThemeService->renderCssVariables($uiThemeConfig); ?></style>
	<script <?= csp_script_nonce() ?>>
		(function () {
			try {
				var defaultScale = <?= (int) ($uiThemeConfig['font_scale'] ?? 100); ?>;
				var raw = window.localStorage.getItem('elgu_root_scale');
				var scale = raw ? parseInt(raw, 10) : defaultScale;
				if (!isNaN(scale) && scale >= 75 && scale <= 125 && scale !== 100) {
					document.documentElement.style.fontSize = scale + '%';
				}
			} catch (e) {}
		})();
	</script>
	<?= $this->renderSection('styles'); ?>

</head>

<body data-theme="light" class="admin-shell <?= esc($uiThemeService->getBodyClasses($uiThemeConfig), 'attr'); ?>" data-user-override="<?= ! empty($uiThemeConfig['allow_user_override']) ? '1' : '0'; ?>">
	<div class="wrapper admin-shell__wrapper">
		<div class="main admin-shell__main">
			<?= $this->include('layouts/header'); ?>
			<main class="content admin-shell__content">
				<div class="container-fluid admin-shell__page">
					<?php
					$bcSegment = trim((string) ($segment ?? ''), '/');
					$bcSubsegment = trim((string) ($subsegment ?? ''), '/');
					$bcTitle = trim((string) ($title ?? ''));
					$bcModuleLabel = $bcSegment !== '' ? ucwords(str_replace(['-', '_'], ' ', $bcSegment)) : '';
					$bcSubLabel = $bcSubsegment !== '' ? ucwords(str_replace(['-', '_'], ' ', $bcSubsegment)) : '';
					$isHomeDashboard = ($bcSegment === '' || $bcSegment === 'dashboard');
					?>
					<nav aria-label="Breadcrumb" class="mb-3">
						<ol class="breadcrumb mb-0 small bg-white border rounded-3 px-3 py-2 shadow-sm">
							<?php if ($isHomeDashboard) : ?>
								<li class="breadcrumb-item active d-inline-flex align-items-center gap-1" aria-current="page">
									<i data-feather="home" style="width:14px;height:14px;" aria-hidden="true"></i>
									<span>Home</span>
								</li>
							<?php else : ?>
								<li class="breadcrumb-item">
									<a href="<?= esc(base_url('dashboard'), 'attr'); ?>" class="text-decoration-none d-inline-flex align-items-center gap-1">
										<i data-feather="home" style="width:14px;height:14px;" aria-hidden="true"></i>
										<span>Home</span>
									</a>
								</li>
								<?php if ($bcSubsegment !== '') : ?>
									<li class="breadcrumb-item">
										<a href="<?= esc(base_url($bcSegment), 'attr'); ?>" class="text-decoration-none"><?= esc($bcModuleLabel); ?></a>
									</li>
									<li class="breadcrumb-item active" aria-current="page">
										<?= esc($bcTitle !== '' ? $bcTitle : $bcSubLabel); ?>
									</li>
								<?php else : ?>
									<li class="breadcrumb-item active" aria-current="page">
										<?= esc($bcTitle !== '' ? $bcTitle : $bcModuleLabel); ?>
									</li>
								<?php endif; ?>
							<?php endif; ?>
						</ol>
					</nav>
					<?= $this->include('components/alerts'); ?>
					<?= $this->renderSection('content'); ?>
				</div>
			</main>
			<?= $this->include('layouts/footer'); ?>
		</div>
	</div>
	<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
	<script src="<?= base_url('assets/js/app.js') ?>"></script>
	<script <?= csp_script_nonce() ?>>
		if (window.feather && window.feather.icons) {
			document.querySelectorAll('[data-feather]').forEach(function (el) {
				var name = (el.getAttribute('data-feather') || '').trim();
				if (!name || !Object.prototype.hasOwnProperty.call(window.feather.icons, name)) {
					el.setAttribute('data-feather', 'circle');
				}
			});
		}
	</script>
	<script src="https://cdn.datatables.net/2.3.6/js/dataTables.min.js"></script>
	<script src="https://cdn.datatables.net/2.3.6/js/dataTables.bootstrap5.min.js"></script>
	<script src="https://cdn.datatables.net/responsive/3.0.7/js/dataTables.responsive.min.js"></script>
	<script src="https://cdn.datatables.net/responsive/3.0.7/js/responsive.bootstrap5.min.js"></script>
	<script <?= csp_script_nonce() ?>>
		$(function () {
			$(document).on('submit', 'form[data-confirm]', function (event) {
				if (!window.confirm($(this).attr('data-confirm'))) event.preventDefault();
			});
			$('.data-table').each(function () {
				new DataTable(this, {
					responsive: true,
					autoWidth: false,
					pageLength: 10,
					lengthMenu: [10, 25, 50, 100],
					order: [],
					columnDefs: [{ targets: 'actions-column', orderable: false, searchable: false }]
				});
			});
			$(document).on('draw.dt', function () {
				if (window.feather) window.feather.replace();
			});
			(function loadHeaderNotifications() {
				const badge = $('#notifBellBadge');
				const list = $('#notifDropdownItems');
				if (!badge.length) return;
				$.getJSON('<?= base_url('notifications/dropdown'); ?>', function (res) {
					const unread = Number(res.unread || 0);
					badge.text(unread > 99 ? '99+' : unread).toggleClass('d-none', unread <= 0);
					list.empty();
					if (!res.items || res.items.length === 0) {
						list.append('<div class="p-3 text-muted text-center">No notifications</div>');
						return;
					}
					res.items.forEach(function (n) {
						const href = n.link_url ? '<?= base_url(); ?>' + n.link_url : '<?= base_url('notifications'); ?>';
						list.append('<a href="' + href + '" class="list-group-item list-group-item-action ' + (Number(n.is_read) === 0 ? 'fw-semibold bg-light' : '') + '"><div>' + $('<span>').text(n.title).html() + '</div><div class="text-muted text-truncate">' + $('<span>').text(n.message).html() + '</div></a>');
					});
				});
			})();
			$(document).on('shown.bs.tab', 'button[data-bs-toggle="tab"]', function () {
				$('.data-table').each(function () {
					if ($.fn.dataTable.isDataTable(this)) {
						$(this).DataTable().columns.adjust().responsive.recalc();
					}
				});
			});
			$('.app-form-modal[data-open-on-load="true"]').each(function () {
				const modal = bootstrap.Modal.getInstance(this) || new bootstrap.Modal(this);
				this.addEventListener('shown.bs.modal', function () {
					const field = this.querySelector('input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled])');
					if (field && window.matchMedia('(min-width: 576px)').matches) field.focus({ preventScroll: true });
				}, { once: true });
				modal.show();
			});
			(function () {
				var STORAGE_KEY = 'elgu_root_scale';
				var MIN = 75, MAX = 125, DEFAULT = 100;
				var slider = document.querySelector('[data-scale-slider]');
				if (!slider) return;
				var badge = document.querySelector('[data-scale-badge]');
				var readout = document.querySelector('[data-scale-readout]');
				var resetBtn = document.querySelector('[data-scale-reset]');
				var presets = document.querySelectorAll('[data-scale-preset]');
				var steps = document.querySelectorAll('[data-scale-step]');

				function clamp(val) {
					var n = parseInt(val, 10);
					if (isNaN(n)) return DEFAULT;
					return Math.min(MAX, Math.max(MIN, n));
				}

				function readSaved() {
					try {
						var raw = window.localStorage.getItem(STORAGE_KEY);
						return raw ? clamp(raw) : DEFAULT;
					} catch (e) {
						return DEFAULT;
					}
				}

				function applyScale(val, persist) {
					var scale = clamp(val);
					document.documentElement.style.fontSize = scale === DEFAULT ? '' : scale + '%';
					slider.value = String(scale);
					var px = (scale / 100 * 16).toFixed(1).replace(/\.0$/, '');
					if (badge) badge.textContent = scale + '%';
					if (readout) readout.textContent = scale + '% \u00b7 ' + px + 'px';
					if (resetBtn) resetBtn.disabled = scale === DEFAULT;
					presets.forEach(function (btn) {
						btn.classList.toggle('is-active', parseInt(btn.getAttribute('data-scale-preset'), 10) === scale);
					});
					if (persist) {
						try {
							if (scale === DEFAULT) {
								window.localStorage.removeItem(STORAGE_KEY);
							} else {
								window.localStorage.setItem(STORAGE_KEY, String(scale));
							}
						} catch (e) {}
					}
				}

				function adjustTables() {
					if (!$.fn.dataTable) return;
					$('.data-table').each(function () {
						if ($.fn.dataTable.isDataTable(this)) {
							$(this).DataTable().columns.adjust().responsive.recalc();
						}
					});
				}

				applyScale(readSaved(), false);

				slider.addEventListener('input', function () {
					applyScale(this.value, true);
				});
				slider.addEventListener('change', adjustTables);

				steps.forEach(function (btn) {
					btn.addEventListener('click', function () {
						var delta = parseInt(this.getAttribute('data-scale-step'), 10) || 0;
						applyScale(clamp(slider.value) + delta, true);
						adjustTables();
					});
				});

				presets.forEach(function (btn) {
					btn.addEventListener('click', function () {
						applyScale(this.getAttribute('data-scale-preset'), true);
						adjustTables();
					});
				});

				if (resetBtn) {
					resetBtn.addEventListener('click', function () {
						applyScale(DEFAULT, true);
						adjustTables();
					});
				}
			})();

			(function () {
				if (document.body.getAttribute('data-user-override') !== '1') return;
				var DENSITY_KEY = 'elgu_ui_density';
				var densityButtons = document.querySelectorAll('[data-ui-density-btn]');
				function applyDensity(mode, persist) {
					if (['table', 'compact', 'touch'].indexOf(mode) === -1) return;
					document.body.classList.remove('ui-density-table', 'ui-density-compact', 'ui-density-touch');
					document.body.classList.add('ui-density-' + mode);
					densityButtons.forEach(function (b) {
						b.classList.toggle('is-active', b.getAttribute('data-ui-density-btn') === mode);
					});
					if (persist) {
						try { window.localStorage.setItem(DENSITY_KEY, mode); } catch (e) {}
					}
				}
				try {
					var savedDensity = window.localStorage.getItem(DENSITY_KEY);
					if (savedDensity) applyDensity(savedDensity, false);
				} catch (e) {}
				densityButtons.forEach(function (btn) {
					btn.addEventListener('click', function () {
						applyDensity(this.getAttribute('data-ui-density-btn'), true);
					});
				});
			})();
		});
	</script>
	<?= $this->renderSection('javascript'); ?>
	<?= view_cell(\App\Cells\PbxAgentCell::class . '::renderFooter'); ?>
</body>

</html>
