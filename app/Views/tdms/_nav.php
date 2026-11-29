<nav class="nav nav-tabs mb-3">
    <?php if (in_array('dashboard.view',$tdmsPermissions??[],true)): ?><a class="nav-link <?= service('router')->methodName()==='dashboard'?'active':''; ?>" href="<?= base_url('transaction-documents'); ?>">Overview</a><?php endif; ?>
    <?php if (in_array('transactions.view',$tdmsPermissions??[],true)): ?><a class="nav-link <?= in_array(service('router')->methodName(),['transactions','transaction'],true)?'active':''; ?>" href="<?= base_url('transaction-documents/transactions'); ?>">Transactions</a><?php endif; ?>
    <?php if (in_array('documents.view',$tdmsPermissions??[],true)): ?><a class="nav-link <?= service('router')->methodName()==='documents'?'active':''; ?>" href="<?= base_url('transaction-documents/documents'); ?>">Documents</a><?php endif; ?>
    <?php if (in_array('reports.view',$tdmsPermissions??[],true)): ?><a class="nav-link" href="<?= base_url('transaction-documents/reports/transactions.csv'); ?>">Export transactions</a><a class="nav-link" href="<?= base_url('transaction-documents/reports/documents.csv'); ?>">Export documents</a><?php endif; ?>
    <?php if (in_array('workflow.manage',$tdmsPermissions??[],true)): ?><a class="nav-link <?= service('router')->methodName()==='workflow'?'active':''; ?>" href="<?= base_url('transaction-documents/workflow'); ?>">Routing workflow</a><?php endif; ?>
    <?php if (in_array('audit.view',$tdmsPermissions??[],true)): ?><a class="nav-link <?= service('router')->methodName()==='audit'?'active':''; ?>" href="<?= base_url('transaction-documents/audit'); ?>">Audit history</a><?php endif; ?>
    <?php if (in_array('permissions.manage',$tdmsPermissions??[],true)): ?><a class="nav-link" href="<?= base_url('transaction-documents/permissions'); ?>">Permissions</a><?php endif; ?>
</nav>
