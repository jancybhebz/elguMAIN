<?php if (!function_exists('fleet_v')) { function fleet_v($v) { return esc((string) $v); } } ?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Fleet Verification</title>
<style>
body{font-family:Arial,Helvetica,sans-serif;background:#f8fafc;margin:0;color:#0f172a}.card{max-width:560px;margin:48px auto;background:#fff;border:1px solid #e5e7eb;border-radius:12px;box-shadow:0 18px 45px rgba(15,23,42,.12);padding:28px}.brand{font-weight:700;color:#12335c;text-align:center}.ok{background:#dcfce7;color:#166534;padding:10px 12px;border-radius:8px;font-weight:700;text-align:center;margin:16px 0}.bad{background:#fee2e2;color:#991b1b;padding:10px 12px;border-radius:8px;font-weight:700;text-align:center;margin:16px 0}.row{display:flex;justify-content:space-between;border-bottom:1px solid #e5e7eb;padding:10px 0}.row span:first-child{color:#64748b}
</style>
</head>
<body>
<div class="card">
    <div class="brand">Verified by eLGU PaeteGov<br>Municipal Government of Paete, Laguna</div>
    <?php if($record): ?>
        <div class="ok">VALID FLEET RECORD</div>
        <div class="row"><span>Document Type</span><strong><?= fleet_v($record['document_type']); ?></strong></div>
        <div class="row"><span>Reference Number</span><strong><?= fleet_v($record['reference_number']); ?></strong></div>
        <div class="row"><span>Status</span><strong><?= fleet_v(ucwords(str_replace('_',' ', $record['status']))); ?></strong></div>
        <div class="row"><span>Issue Date</span><strong><?= fleet_v($record['issue_date']); ?></strong></div>
        <div class="row"><span>Verification Result</span><strong><?= fleet_v($record['verification_result']); ?></strong></div>
    <?php else: ?>
        <div class="bad">FLEET RECORD NOT FOUND</div>
    <?php endif; ?>
</div>
</body>
</html>
