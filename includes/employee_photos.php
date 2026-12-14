<?php
function ep_save($id){
 $f=$_FILES['photo']??null;if(!$f||$f['error']===UPLOAD_ERR_NO_FILE)return;
 p5need($f['error']===UPLOAD_ERR_OK&&$f['size']<=5242880&&is_uploaded_file($f['tmp_name']),'Upload a photo under 5 MB.');
 $info=@getimagesize($f['tmp_name']);$mime=$info['mime']??'';p5need(in_array($mime,['image/jpeg','image/png','image/webp'],true)&&$info[0]<=6000&&$info[1]<=6000,'Use JPG, PNG or WebP up to 6000 pixels.');
 p5run('INSERT INTO employee_photos(user_id,mime,photo) VALUES(?,?,?) ON DUPLICATE KEY UPDATE mime=VALUES(mime),photo=VALUES(photo)',[$id,$mime,file_get_contents($f['tmp_name'])]);
}
function ep_avatar($d){$id=(int)$d['user_id'];$initial=strtoupper(substr($d['full_name'],0,1));return '<span class="ep-avatar"><img alt="" src="/autoline/employee_photo.php?id='.$id.'" onerror="this.remove()"><span>'.h5($initial).'</span></span>';}
