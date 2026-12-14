<?php
declare(strict_types=1);
function portal_switch(array $u,string $active): string {
    $labels=['customer'=>'Customer','mechanic'=>'Mechanic','inventory'=>'Inventory','admin'=>'Administrator','driver'=>'Tow truck driver'];
    $roles=array_intersect_key($labels,array_flip($u['roles']??[]));
    if(count($roles)<2 || !isset($roles[$active])) return '';
    $html='<details class="portal-switch" style="width:100%;box-sizing:border-box;border:1px solid #e9bb7755;border-radius:8px;padding:10px;color:#e9bb77;background:#192535"><summary style="cursor:pointer;font-size:14px;font-weight:600">Switch portal</summary><div style="margin-top:8px;display:grid;gap:4px">';
    foreach($roles as $role=>$label){
        if($role===$active) $html.='<span aria-current="page" style="display:block;padding:10px;color:#e9bb77;font-size:13px;border-radius:6px;background:#ffffff0d">'.e($label).' <small style="display:block;color:#e9bb77">Current workspace</small></span>';
        else $html.='<a style="display:block;padding:10px;color:#e1e7ef;font-size:13px;text-decoration:none" href="/autoline/'.e($role).'/index.php">'.e($label).' &#8599;</a>';
    }
    return $html.'</div></details>';
}
