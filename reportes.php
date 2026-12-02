<?php require 'inc.php';auth();$d=db();
if(isset($_GET['csv'])){$map=['stock'=>"SELECT codigo,nombre,categoria,precio,stock_actual,stock_minimo FROM productos WHERE activo=1 ORDER BY nombre",
 'bajo'=>"SELECT codigo,nombre,categoria,stock_actual,stock_minimo FROM productos WHERE activo=1 AND stock_actual<=stock_minimo ORDER BY stock_actual",
 'movs'=>"SELECT m.creado,p.nombre producto,m.tipo,m.cantidad,m.motivo FROM movimientos m JOIN productos p ON p.id=m.producto_id ORDER BY m.id DESC"];
 $k=$_GET['csv'];if(!isset($map[$k]))exit;$r=$d->query($map[$k])->fetchAll();
 header('Content-Type: text/csv; charset=utf-8');header("Content-Disposition: attachment; filename=reporte_$k.csv");echo "\xEF\xBB\xBF";$o=fopen('php://output','w');
 if($r)fputcsv($o,array_keys($r[0]));foreach($r as $x)fputcsv($o,$x);exit;}
$low=$d->query("SELECT * FROM productos WHERE activo=1 AND stock_actual<=stock_minimo ORDER BY stock_actual")->fetchAll();
$val=$d->query("SELECT categoria,COUNT(*) n,SUM(stock_actual) u,SUM(stock_actual*precio) v FROM productos WHERE activo=1 GROUP BY categoria ORDER BY v DESC")->fetchAll();
top('Reportes','reportes');?>
<div class="bar-top"><span class="muted">Descarga los datos en CSV para abrirlos en Excel.</span><span><a class="btn ghost" href="?csv=stock">Inventario</a> <a class="btn ghost" href="?csv=bajo">Stock bajo</a> <a class="btn ghost" href="?csv=movs">Movimientos</a></span></div>
<section class="card"><h3>Productos por reponer (<?=count($low)?>)</h3><table><tr><th>Código</th><th>Producto</th><th>Stock</th><th>Mínimo</th><th>Sugerido a pedir</th></tr>
<?php foreach($low as $p):?><tr><td><?=e($p['codigo'])?></td><td><?=e($p['nombre'])?></td><td><span class="badge <?=$p['stock_actual']==0?'red':'amb'?>"><?=$p['stock_actual']?></span></td><td><?=$p['stock_minimo']?></td><td><?=max(0,$p['stock_minimo']*2-$p['stock_actual'])?></td></tr><?php endforeach;if(!$low)echo '<tr><td colspan="5" class="muted">No hay productos por reponer.</td></tr>';?></table></section>
<section class="card"><h3>Inventario valorizado por categoría</h3><table><tr><th>Categoría</th><th>Productos</th><th>Unidades</th><th>Valor</th></tr>
<?php foreach($val as $v)echo '<tr><td><span class="dot" style="background:'.colorCat($v['categoria']).'"></span>'.e($v['categoria']).'</td><td>'.$v['n'].'</td><td>'.$v['u'].'</td><td>S/ '.number_format($v['v'],2).'</td></tr>';?></table></section>
<?php bottom();
