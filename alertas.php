<?php require 'inc.php';
// Consulta automática (cada 10 s): devuelve todas las alertas activas (campana) y las nuevas para este usuario (ventana emergente).
if(isset($_GET['poll'])){header('Content-Type: application/json; charset=utf-8');
 if(empty($_SESSION['u'])){http_response_code(401);echo '{}';exit;}
 echo json_encode(['activas'=>alertasActivas(),'nuevas'=>alertaResumen(alertasNuevas())],JSON_UNESCAPED_UNICODE);exit;}
auth();$d=db();
$act=$d->query("SELECT a.id,a.nivel,a.creado,p.id producto_id,p.codigo,p.nombre,p.categoria,p.stock_actual,p.stock_minimo FROM alertas a JOIN productos p ON p.id=a.producto_id WHERE a.estado='activa' ORDER BY a.nivel='agotado' DESC,p.stock_actual,a.creado")->fetchAll();
$his=$d->query("SELECT a.nivel,a.creado,a.resuelta,p.codigo,p.nombre FROM alertas a JOIN productos p ON p.id=a.producto_id WHERE a.estado='resuelta' ORDER BY a.resuelta DESC LIMIT 15")->fetchAll();
alertasNuevas(); // el usuario ya está viendo las alertas: no repetirlas en el aviso emergente
top('Alertas de stock','alertas');?>
<section class="card"><h3>Productos en stock mínimo (<?=count($act)?>)</h3>
<p class="muted">Las alertas se generan solas cuando el stock de un producto llega o baja del mínimo, y se cierran solas al reponerlo por encima del mínimo.</p>
<table><tr><th>Código</th><th>Producto</th><th>Categoría</th><th>Estado</th><th>Stock</th><th>Mínimo</th><th>Desde</th><th></th></tr>
<?php foreach($act as $a):?><tr><td><?=e($a['codigo'])?></td><td><?=e($a['nombre'])?></td><td><span class="dot" style="background:<?=colorCat($a['categoria'])?>"></span><?=e($a['categoria'])?></td>
<td><span class="badge <?=$a['nivel']=='agotado'?'red':'amb'?>"><?=$a['nivel']=='agotado'?'Agotado':'Stock bajo'?></span></td><td><b><?=$a['stock_actual']?></b></td><td><?=$a['stock_minimo']?></td><td><?=date('d/m/y H:i',strtotime($a['creado']))?></td>
<td class="act"><a class="btn ghost sm" href="movimientos.php?producto=<?=$a['producto_id']?>">Registrar entrada</a></td></tr>
<?php endforeach;if(!$act)echo '<tr><td colspan="8" class="muted">No hay alertas activas: todo el stock está sobre el mínimo.</td></tr>';?></table></section>
<section class="card"><h3>Alertas resueltas recientes</h3>
<table><tr><th>Código</th><th>Producto</th><th>Nivel</th><th>Alertó</th><th>Resuelta</th></tr>
<?php foreach($his as $h):?><tr><td><?=e($h['codigo'])?></td><td><?=e($h['nombre'])?></td><td><span class="badge <?=$h['nivel']=='agotado'?'red':'amb'?>"><?=$h['nivel']=='agotado'?'Agotado':'Stock bajo'?></span></td><td><?=date('d/m/y H:i',strtotime($h['creado']))?></td><td><?=date('d/m/y H:i',strtotime($h['resuelta']))?></td></tr>
<?php endforeach;if(!$his)echo '<tr><td colspan="5" class="muted">Todavía no hay alertas resueltas.</td></tr>';?></table></section>
<?php bottom();
