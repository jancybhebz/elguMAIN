<?php
$fullName=trim(implode(' ',array_filter([$citizen['first_name']??'',$citizen['middle_name']??'',$citizen['last_name']??'',$citizen['suffix']??''])));
$photo=!empty($citizen['photo_id'])?'data:image/jpeg;base64,'.base64_encode($citizen['photo_id']):'data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=';
$tokens=['citizen_name'=>$fullName,'cid'=>(string)($citizen['cid']??''),'birth_date'=>(string)($citizen['birth_date']??'—'),'barangay'=>(string)($citizen['barangay_name']??$citizen['barangay']??'—'),'verification_status'=>ucfirst((string)($citizen['verification_status']??'registered')),'issued_date'=>date('F j, Y'),'expiry_date'=>'Municipal registry credential','qr_data_uri'=>'data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=','photo_data_uri'=>$photo,'notice'=>'This is not a PhilSys National ID. Validate through authorized municipal channels.','system_name'=>(string)($systemName??'Municipal Government of Paete')];
$rendered=(new \App\Services\TemplateDesignerService())->render('cims.citizen-id',$tokens);
?>
<style><?= $rendered['css']; ?></style><?= $rendered['html']; ?>
