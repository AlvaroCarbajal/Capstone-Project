<?php require 'inc.php';auth();$d=db();
$t=$d->query("SELECT COUNT(*) n,COALESCE(SUM(stock_actual),0) u,COALESCE(SUM(stock_actual*precio),0) v,COALESCE(SUM(stock_actual<=stock_minimo),0) b FROM productos WHERE activo=1")->fetch();
$hoy=$d->query("SELECT COUNT(*) FROM movimientos WHERE DATE(creado)=CURDATE()")->fetchColumn();
$low=$d->query("SELECT * FROM productos WHERE activo=1 AND stock_actual<=stock_minimo ORDER BY stock_actual LIMIT 8")->fetchAll();
$cat=$d->query("SELECT categoria,SUM(stock_actual) s FROM productos WHERE activo=1 GROUP BY categoria ORDER BY s DESC")->fetchAll();
$mv=$d->query("SELECT m.*,p.nombre,u.nombre usuario FROM movimientos m JOIN productos p ON p.id=m.producto_id JOIN usuarios u ON u.id=m.usuario_id ORDER BY m.id DESC LIMIT 6")->fetchAll();
$max=max(1,...array_column($cat,'s')?:[1]);
top('Panel','dashboard');?>
<div class="stats">
<div class="stat"><span><?=$t['n']?></span>productos activos</div>
<div class="stat"><span><?=number_format($t['u'])?></span>unidades en almacén</div>
<div class="stat <?=$t['b']?'warn':''?>"><span><?=$t['b']?></span>con stock bajo</div>
<div class="stat"><span>S/ <?=number_format($t['v'],2)?></span>valor del inventario</div></div>
<div class="grid2">
<section class="card"><h3>Stock por categoría</h3>
<?php foreach($cat as $c):?><div class="bar"><label><?=e($c['categoria'])?><b><?=$c['s']?></b></label><div><i style="width:<?=round($c['s']/$max*100)?>%;background:<?=colorCat($c['categoria'])?>"></i></div></div><?php endforeach;if(!$cat)echo '<p class="muted">Registra productos para ver el stock aquí.</p>';?></section>
<section class="card"><h3>Reponer pronto</h3>
<?php foreach($low as $p):?><div class="row"><span><?=e($p['nombre'])?></span><span class="badge <?=$p['stock_actual']==0?'red':'amb'?>"><?=$p['stock_actual']?> / mín. <?=$p['stock_minimo']?></span></div><?php endforeach;if(!$low)echo '<p class="muted">Todo el stock está sobre el mínimo.</p>';?></section></div>
<section class="card"><h3>Últimos movimientos <small class="muted">(<?=$hoy?> hoy)</small></h3><table><tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th>Cant.</th><th>Usuario</th></tr>
<?php foreach($mv as $m):?><tr><td><?=date('d/m H:i',strtotime($m['creado']))?></td><td><?=e($m['nombre'])?></td><td><span class="badge <?=$m['tipo']=='entrada'?'grn':'amb'?>"><?=$m['tipo']?></span></td><td><?=$m['cantidad']?></td><td><?=e($m['usuario'])?></td></tr><?php endforeach;?></table></section>
<?php bottom();
