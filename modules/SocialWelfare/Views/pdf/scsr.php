<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #111; line-height: 1.5; }
.header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 14px; }
.sec { font-weight: bold; margin-top: 12px; text-transform: uppercase; border-bottom: 1px solid #999; }
table { width: 100%; border-collapse: collapse; margin-top: 6px; }
th, td { border: 1px solid #555; padding: 4px; font-size: 10px; }
</style>
</head>
<body>
<div class="header">
    <div><strong><?= esc($preferences['application_name'] ?? 'Local Social Welfare and Development Office'); ?></strong></div>
    <h2 style="margin:4px 0;">SOCIAL CASE STUDY REPORT (SCSR)</h2>
    <div style="font-size:10px;">LSWDO Standard | Control No.: <strong><?= esc($req['control_no']); ?></strong></div>
</div>

<div class="sec">I. Identifying Information</div>
<p>
    <strong>Name of Beneficiary:</strong> <?= esc($req['last_name'] . ', ' . $req['first_name']); ?><br>
    <strong>Birthdate / Sex / Civil Status:</strong> <?= esc($req['birthdate'] . ' | ' . $req['sex'] . ' | ' . $req['civil_status']); ?><br>
    <strong>Address:</strong> <?= esc(($req['address_line'] ?? '') . ' ' . ($req['barangay_name'] ?? '')); ?><br>
    <strong>Assistance Requested:</strong> <?= esc($req['assistance_type']); ?> — PHP <?= number_format((float) $req['amount_approved'], 2); ?>
</p>

<div class="sec">II. Family Composition</div>
<table>
    <thead><tr><th>Name</th><th>Relationship</th><th>Age</th><th>Occupation</th><th>Income</th></tr></thead>
    <tbody>
        <?php foreach ($household as $hm): ?>
            <tr><td><?= esc($hm['full_name']); ?></td><td><?= esc($hm['relationship']); ?></td><td><?= (int) $hm['age']; ?></td><td><?= esc($hm['occupation'] ?: '—'); ?></td><td>PHP <?= number_format((float) $hm['monthly_income'], 2); ?></td></tr>
        <?php endforeach; ?>
    </tbody>
</table>

<div class="sec">III. Case Assessment &amp; Narrative Findings</div>
<p><?= nl2br(esc($req['scsr_narrative'] ?: ($req['assessment_notes'] ?: 'No narrative recorded.'))); ?></p>

<div style="margin-top:36px;">
    Prepared &amp; Signed By:<br><br><br>
    <strong><u><?= esc($signatories['rsw']['full_name'] ?? ($signatories['mswdo_head']['full_name'] ?? 'Registered Social Worker')); ?></u></strong><br>
    <?= esc($signatories['rsw']['position_title'] ?? 'Registered Social Worker'); ?><br>
    PRC License No.: <strong><?= esc($signatories['rsw']['prc_license_no'] ?? ($signatories['mswdo_head']['prc_license_no'] ?? 'N/A')); ?></strong>
</div>
</body>
</html>
