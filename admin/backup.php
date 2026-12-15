<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/phase5.php';
require_once __DIR__.'/../includes/admin_ui.php';
$u=require_role('admin');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $tmp=null; $cfg=null;
 try {
  $name=$_ENV['DB_NAME']??'autoline_db';
  if(!preg_match('/^[A-Za-z0-9_]+$/D',$name)) throw new RuntimeException('Unsupported database name.');
  $bin=$_ENV['DB_DUMP_BINARY']??'mysqldump';
  $tmp=tempnam(sys_get_temp_dir(),'autoline_sql_'); $cfg=tempnam(sys_get_temp_dir(),'autoline_cfg_');
  if($tmp===false||$cfg===false) throw new RuntimeException('Temporary storage unavailable.');
  chmod($tmp,0600); chmod($cfg,0600);
  $quote=static function($v){return '"'.str_replace(["\\","\"","\n","\r"],["\\\\","\\\"","\\n","\\r"],(string)$v).'"';};
  $options="[client]\n";
  foreach(['host'=>$_ENV['DB_HOST']??'127.0.0.1','port'=>$_ENV['DB_PORT']??'3306','user'=>$_ENV['DB_USER']??'root','password'=>$_ENV['DB_PASS']??''] as $k=>$v) $options.=$k.'='.$quote($v)."\n";
  if(file_put_contents($cfg,$options)===false) throw new RuntimeException('Unable to prepare export.');
  $cmd=[$bin,'--defaults-extra-file='.$cfg,'--single-transaction','--quick','--skip-lock-tables','--hex-blob','--default-character-set=utf8mb4','--no-tablespaces',$name];
  $proc=proc_open($cmd,[0=>['pipe','r'],1=>['file',$tmp,'wb'],2=>['pipe','w']],$pipes,null,null,['bypass_shell'=>true]);
  if(!is_resource($proc)) throw new RuntimeException('Export utility unavailable.');
  fclose($pipes[0]); stream_get_contents($pipes[2]); fclose($pipes[2]); $code=proc_close($proc);
  clearstatcache(true,$tmp);
  if($code!==0||!filesize($tmp)) throw new RuntimeException('Export failed. Configure DB_DUMP_BINARY or use phpMyAdmin.');
  p5run('INSERT INTO audit_logs(actor_id,action,target) VALUES(?,?,?)',[$u['user_id'],'Database export',$name]);
  header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="autoline-'.date('Ymd-His').'.sql"'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff');
  readfile($tmp);
 } catch(Throwable $e){$error='Unable to export. Check the database dump utility configuration or use phpMyAdmin.';}
 finally {foreach([$tmp,$cfg] as $f) if(is_string($f)&&is_file($f)) unlink($f);}
 if($error==='') exit;
}
admin_ui($u,'backup','Database backup.'); p5message($error);
?>
<style>.backup-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}.backup-panel{background:white;border:1px solid #c8cdd2;border-radius:14px;padding:28px;color:#172536}.backup-panel p,.backup-panel li{line-height:1.7}.backup-panel h2{margin-top:0}.backup-note{border-left:3px solid #b48a43;padding:12px 16px;background:#f5f1e8;margin:18px 0;color:#172536}@media(max-width:850px){.backup-grid{grid-template-columns:1fr}}</style>
<div class="backup-grid"><section class="backup-panel"><h2>Export database</h2><p>Download a consistent SQL snapshot of transactional tables, including database-stored photographs.</p><div class="backup-note">Contains confidential records. Store securely outside the web directory and never commit to GitHub.</div><form method="post"><?php p5token();?><button type="submit">Download SQL backup</button></form></section><section class="backup-panel"><h2>Protect uploaded files</h2><p>SQL does not include files stored on disk. Copy the project uploads directory and other uploaded assets separately. Keep configuration credentials in a secure separate location.</p><p>Keep dated copies outside Laragon and test recovery regularly.</p></section><section class="backup-panel"><h2>Recovery procedure</h2><ol><li>Stop application writes and preserve the current database and files.</li><li>Create a separate empty recovery database in phpMyAdmin.</li><li>Import the SQL backup into that database.</li><li>Restore matching uploaded files and test with a separate application configuration.</li><li>Switch the live application only after verification.</li></ol></section><section class="backup-panel"><h2>Alternative export</h2><p>In phpMyAdmin, select the Autoline database, choose Export, select SQL and download. Use this if the server export utility is unavailable.</p><p>No automatic backup schedule or live restore is enabled.</p></section></div>
<?php p5end(); ?>
