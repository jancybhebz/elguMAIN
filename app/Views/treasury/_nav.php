<?php $p = $treasuryPermissions ?? []; ?>
<nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Treasury and Finance">
<?php if(in_array('dashboard.view',$p,true)): ?><a class="btn btn-sm btn-outline-secondary" href="<?= base_url('treasury'); ?>">Overview</a><?php endif; ?>
<?php if(in_array('collections.view',$p,true)): ?><a class="btn btn-sm btn-outline-secondary" href="<?= base_url('treasury/cashier'); ?>">Cashier</a><?php endif; ?>
<?php if(in_array('rptas.view',$p,true)): ?><a class="btn btn-sm btn-outline-secondary" href="<?= base_url('treasury/properties'); ?>">Properties</a><a class="btn btn-sm btn-outline-secondary" href="<?= base_url('treasury/rptas'); ?>">Declarations &amp; assessments</a><?php endif; ?>
<?php if(in_array('finance.view',$p,true)): ?><a class="btn btn-sm btn-outline-secondary" href="<?= base_url('treasury/finance'); ?>">Payables &amp; deposits</a><?php endif; ?>
<?php if(in_array('reports.view',$p,true)): ?><a class="btn btn-sm btn-outline-secondary" href="<?= base_url('treasury/reports'); ?>">Revenue reports</a><?php endif; ?>
<?php if(in_array('permissions.manage',$p,true)): ?><a class="btn btn-sm btn-outline-secondary" href="<?= base_url('treasury/permissions'); ?>">Permissions</a><?php endif; ?>
</nav>
