<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
	<meta name="description" content="Responsive Admin &amp; Dashboard Template based on Bootstrap 5">
	<meta name="author" content="Gilang Heavy">
	<meta name="keywords" content="Gilang Heavy, bootstrap, bootstrap 5, admin, dashboard, template, responsive, css, sass, html, theme, front-end, ui kit, web">

	<?php $preferences = $SystemPreferences ?? ['application_name' => 'Municipal Government of Paete', 'favicon_path' => null]; ?>
	<title><?= esc($title ?? ''); ?> | <?= esc($preferences['application_name']); ?></title>

	<link rel="shortcut icon" href="<?= esc(! empty($preferences['favicon_path']) ? base_url($preferences['favicon_path']) : base_url('favicon.ico'), 'attr'); ?>" />
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.1/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-F3w7mX95PdgyTmZZMECAngseQB83DfGTowi0iMjiWaeVhAn4FJkqJByhZMI3AhiU" crossorigin="anonymous">
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
	<link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
	<link href="https://cdn.datatables.net/2.3.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
	<link href="https://cdn.datatables.net/responsive/3.0.7/css/responsive.bootstrap5.min.css" rel="stylesheet">
	<link href="<?= base_url('assets/css/layout-tuning.css') ?>" rel="stylesheet">

</head>

<body data-theme="light">
	<div class="wrapper">
		<?= $this->include('layouts/sidebar'); ?>
		<div class="main">
			<?= $this->include('layouts/header'); ?>
			<main class="content">
				<div class="container-fluid p-0">
					<?= $this->include('components/alerts'); ?>
					<?= $this->renderSection('content'); ?>
				</div>
			</main>
			<?= $this->include('layouts/footer'); ?>
		</div>
	</div>
	<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
	<script src="<?= base_url('assets/js/app.js') ?>"></script>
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
		});
	</script>
	<?= $this->renderSection('javascript'); ?>
</body>

</html>
