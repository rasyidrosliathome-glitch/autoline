<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once __DIR__.'/../config/database.php';
if(($argv[1]??'')!=='REMOVE-TOWING'){echo "Usage: php scripts/remove_towing.php REMOVE-TOWING\nBack up first. This permanently removes towing data and invoices.\n";exit(1);}
$db=Database::connect();
try{
if($db->query('SELECT DATABASE()')->fetchColumn()!=='autoline_db')throw new RuntimeException('Wrong database');
$db->beginTransaction();
foreach(explode(';',file_get_contents(__DIR__.'/../database/v73_purge_data.sql')) as $sql)if(trim($sql)!=='')$db->exec($sql);
$db->commit();
foreach($db->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='billing_invoices' AND COLUMN_NAME IN ('towing_request_id','roadside_request_id') AND REFERENCED_TABLE_NAME IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN) as $fk){$db->exec('ALTER TABLE billing_invoices DROP FOREIGN KEY `'.str_replace('`','``',$fk).'`');}
$db->exec('ALTER TABLE billing_invoices DROP COLUMN towing_request_id, DROP COLUMN roadside_request_id');
$db->exec("ALTER TABLE users MODIFY role ENUM('customer','mechanic','inventory','admin') NOT NULL DEFAULT 'customer'");
foreach(['roadside_towing_links','roadside_quotes','roadside_jobs','tow_driver_jobs','tow_charges','tow_dispatches','tow_truck_photos','tow_trucks','towing_requests','roadside_requests','roadside_rates','tow_rates'] as $t)$db->exec('DROP TABLE IF EXISTS `'.$t.'`');
foreach(json_decode(file_get_contents(__DIR__.'/v73_remove_files.json'),true) as $f){$p=__DIR__.'/../'.$f;if(is_file($p)&&!unlink($p))throw new RuntimeException('Cannot remove '.$f);}
echo "Removal complete. Run php scripts/check_system.php and test all portals.\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();fwrite(STDERR,"STOP: ".$e->getMessage()."\nIf schema changes began, restore backup before retrying.\n");exit(1);}
