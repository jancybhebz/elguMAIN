<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #111; }
.header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 6px; margin-bottom: 8px; position: relative; }
.qr { position: absolute; right: 0; top: 0; width: 65px; }
table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
th, td { border: 1px solid #444; padding: 4px 5px; vertical-align: top; }
th { background: #f0f0f0; text-align: left; }
.sec { background: #222; color: #fff; font-weight: bold; padding: 3px 6px; font-size: 10px; margin-top: 6px; }
.privacy { border: 1px solid #000; padding: 6px; font-size: 9px; margin-top: 8px; }
.sig-row { margin-top: 18px; width: 100%; }
.thumb { width: 70px; height: 55px; border: 1px solid #000; text-align: center; font-size: 8px; padding-top: 40px; }
</style>
</head>
<body>
<div class="header">
    <?php if (! empty($qrUri)): ?><img src="<?= $qrUri; ?>" class="qr" alt="QR"><?php endif; ?>
    <div><strong>REPUBLIC OF THE PHILIPPINES</strong></div>
    <div><?= esc($preferences['application_name'] ?? 'Municipal Social Welfare and Development Office'); ?></div>
    <div style="font-size:12px; font-weight:bold; margin-top:2px;">GENERAL INTAKE SHEET (GIS)</div>
    <div style="font-size:9px;">DSWD-PMB-GF-011 / AICS MC No. 15 | Control No.: <strong><?= esc($req['control_no']); ?></strong></div>
</div>

<table>
    <tr>
        <td><strong>Date:</strong> <?= esc(substr((string) $req['created_at'], 0, 10)); ?></td>
        <td><strong>Mode of Admission:</strong> <?= esc($req['mode_of_admission']); ?></td>
        <td><strong>Assistance Type:</strong> <?= esc($req['assistance_type']); ?></td>
    </tr>
</table>

<div class="sec">I. IDENTIFYING INFORMATION (BENEFICIARY)</div>
<table>
    <tr>
        <td colspan="2"><strong>Full Name:</strong> <?= esc($req['last_name'] . ', ' . $req['first_name'] . ' ' . ($req['middle_name'] ?? '')); ?></td>
        <td><strong>ID No.:</strong> <?= esc($req['unique_id_no'] ?: 'N/A'); ?></td>
    </tr>
    <tr>
        <td><strong>Birthdate:</strong> <?= esc($req['birthdate']); ?></td>
        <td><strong>Sex / Civil Status:</strong> <?= esc($req['sex'] . ' / ' . $req['civil_status']); ?></td>
        <td><strong>Contact:</strong> <?= esc($req['contact_no'] ?: 'N/A'); ?></td>
    </tr>
    <tr>
        <td colspan="2"><strong>Address:</strong> <?= esc(($req['address_line'] ? $req['address_line'] . ', ' : '') . ($req['barangay_name'] ?? '')); ?></td>
        <td><strong>Monthly Income:</strong> PHP <?= number_format((float) $req['monthly_income'], 2); ?></td>
    </tr>
    <tr>
        <td colspan="3"><strong>Claimant / Representative:</strong> <?= $req['client_is_beneficiary'] ? 'Same as Beneficiary (Self)' : esc(($req['client_name'] ?? '') . ' (' . $req['client_relationship'] . ')'); ?></td>
    </tr>
</table>

<div class="sec">II. FAMILY / HOUSEHOLD COMPOSITION</div>
<table>
    <thead><tr><th>Full Name</th><th>Relationship</th><th>Age</th><th>Occupation</th><th>Monthly Income</th></tr></thead>
    <tbody>
        <?php if (empty($household)): ?>
            <tr><td colspan="5" style="text-align:center;">No household members listed.</td></tr>
        <?php else: ?>
            <?php foreach ($household as $hm): ?>
                <tr>
                    <td><?= esc($hm['full_name']); ?></td>
                    <td><?= esc($hm['relationship']); ?></td>
                    <td><?= (int) $hm['age']; ?></td>
                    <td><?= esc($hm['occupation'] ?: '—'); ?></td>
                    <td>PHP <?= number_format((float) $hm['monthly_income'], 2); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<div class="sec">III. PROBLEM PRESENTED &amp; ASSESSMENT</div>
<table>
    <tr><td><strong>Amount Requested:</strong> PHP <?= number_format((float) $req['amount_requested'], 2); ?></td><td><strong>Recommended / Approved:</strong> PHP <?= number_format((float) $req['amount_approved'], 2); ?></td></tr>
    <tr><td colspan="2"><strong>Purpose / Remarks:</strong> <?= esc($req['purpose_remarks'] ?: '—'); ?></td></tr>
    <tr><td colspan="2"><strong>Social Worker Assessment:</strong> <?= esc($req['assessment_notes'] ?: 'Pending Assessment'); ?></td></tr>
</table>

<div class="privacy">
    <strong>DATA PRIVACY CONSENT (RA 10173):</strong> I hereby certify that all information provided in this General Intake Sheet is true and correct. Pursuant to the Data Privacy Act of 2012 (Republic Act No. 10173), I voluntarily consent to the collection, processing, and verification of my personal and sensitive personal information by the LGU Social Welfare Office and DSWD for AICS eligibility assessment, disbursement, and Commission on Audit (COA) liquidation purposes.
</div>

<table style="border:none; margin-top:16px;">
    <tr>
        <td style="border:none; width:45%; text-align:center;">
            <br><br>____________________________________<br>
            <strong>Signature Over Printed Name of Client</strong>
        </td>
        <td style="border:none; width:15%; text-align:center;">
            <div class="thumb">Right Thumbmark</div>
        </td>
        <td style="border:none; width:40%; text-align:center;">
            <br><br>____________________________________<br>
            <strong><?= esc($signatories['rsw']['full_name'] ?? 'Interviewing Social Worker'); ?></strong><br>
            <span style="font-size:9px;"><?= esc($signatories['rsw']['position_title'] ?? 'Registered Social Worker'); ?></span>
        </td>
    </tr>
</table>
</body>
</html>
