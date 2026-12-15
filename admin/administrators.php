<?php
require_once __DIR__.'/../includes/phase5.php';
require_once __DIR__.'/../includes/admin_ui.php';
$u=require_role('admin');
$rows=p5rows("SELECT u.user_id,u.full_name,u.email,u.account_status FROM users u WHERE u.role='admin' OR EXISTS (SELECT 1 FROM user_roles ur JOIN roles r ON r.role_id=ur.role_id WHERE ur.user_id=u.user_id AND r.role_name='admin') ORDER BY u.full_name");
admin_ui($u,'administrators','Administrator accounts');
?>
<link rel="stylesheet" href="/autoline/assets/css/employee-centre.css?v=1">
<div class="ec"><section class="ec-panel"><div class="ec-heading"><div><h2>Administrator accounts (<?=count($rows)?>)</h2><p>Privileged accounts are separate from operational employees.</p></div><a class="ec-primary" href="/autoline/admin/index.php?page=profile">Manage my profile</a></div><div style="overflow-x:auto"><table><thead><tr><th>Name</th><th>Work email</th><th>Status</th><th>Access</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=h5($r['full_name'])?> <?= (int)$r['user_id']===(int)$u['user_id']?' (You)':''?></td><td><?=h5($r['email'])?></td><td><span class="ec-status" data-state="<?=h5($r['account_status'])?>"><?=h5(ucfirst($r['account_status']))?></span></td><td>Protected administrator</td></tr><?php endforeach;?></tbody></table></div><p>For safety, this directory does not allow deletion, role changes or password resets for other administrators. Use My profile to manage your own account.</p></section></div>
<?php p5end();
