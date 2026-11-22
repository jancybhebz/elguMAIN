<?php
$title=(string)($title??'Fleet record'); $css=(string)($css??''); $html=(string)($html??'');
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= esc($title); ?></title><style><?= $css; ?></style></head><body><div class="print-sheet"><?= $html; ?></div><div class="no-print"><button type="button" onclick="window.print()">Print / Save as PDF</button></div></body></html>
