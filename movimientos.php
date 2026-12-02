<?php require 'inc.php';auth();$d=db();
if($_SERVER['REQUEST_METHOD']==='POST'){check();
 $pid=(int)$_POST['producto'];$tp=$_POST['tipo']==='salida'?'salida':'entrada';$q=(int)$_POST['cantidad'];$mo=trim($_POST['motivo']??'');
 if($pid<1||$q<1)flash('Elige un producto y una cantidad mayor a 0.','err');
 else{$d->beginTransaction();
  $s=$d->prepare("SELECT stock_actual FROM productos WHERE id=? AND activo=1 FOR UPDATE");$s->execute([$pid]);$st=$s->fetchColumn();
  if($st===false){$d->rollBack();flash('El producto no existe.','err');}
  elseif($tp==='salida'&&$q>$st){$d->rollBack();flash("No hay stock suficiente: quedan $st unidades.",'err');}
  else{$d->prepare("UPDATE productos SET stock_actual=stock_actual".($tp==='entrada'?'+':'-')."? WHERE id=?")->execute([$q,$pid]);
   $d->prepare("INSERT INTO movimientos(producto_id,usuario_id,tipo,cantidad,motivo) VALUES(?,?,?,?,?)")->execute([$pid,$_SESSION['u']['id'],$tp,$q,$mo]);
   alertaRevisar($pid);$d->commit();flash(ucfirst($tp).' registrada.');}}
 header('Location: movimientos.php');exit;}
$ps=$d->query("SELECT id,codigo,nombre,stock_actual FROM productos WHERE activo=1 ORDER BY nombre")->fetchAll();$pre=(int)($_GET['producto']??0);
$f=$_GET['tipo']??'';$w=in_array($f,['entrada','salida'])?"WHERE m.tipo='$f'":'';
$h=$d->query("SELECT m.*,p.nombre,u.nombre usuario FROM movimientos m JOIN productos p ON p.id=m.producto_id JOIN usuarios u ON u.id=m.usuario_id $w ORDER BY m.id DESC LIMIT 100")->fetchAll();
top('Movimientos','movimientos');?>
<div class="grid2 wide-l">
<section class="card"><h3>Registrar movimiento</h3><form method="post"><input type="hidden" name="t" value="<?=csrf()?>">
<label>Producto<select name="producto" required><option value="">Elige un producto</option><?php foreach($ps as $p)echo '<option value="'.$p['id'].'"'.($p['id']==$pre?' selected':'').'>'.e($p['codigo'].' · '.$p['nombre']).' ('.$p['stock_actual'].')</option>';?></select></label>
<div class="seg"><label><input type="radio" name="tipo" value="entrada" checked><span>Entrada</span></label><label><input type="radio" name="tipo" value="salida"><span>Salida</span></label></div>
<label>Cantidad<input type="number" name="cantidad" min="1" required <?=$pre?'autofocus':''?>></label><label>Motivo<input name="motivo" placeholder="Compra a proveedor, venta, merma…"></label>
<button class="btn">Registrar movimiento</button></form></section>
<section class="card"><h3>Historial <span class="tabs"><a href="?" class="<?=$f?'':'on'?>">Todos</a><a href="?tipo=entrada" class="<?=$f=='entrada'?'on':''?>">Entradas</a><a href="?tipo=salida" class="<?=$f=='salida'?'on':''?>">Salidas</a></span></h3>
<table><tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th>Cant.</th><th>Motivo</th><th>Por</th></tr>
<?php foreach($h as $m):?><tr><td><?=date('d/m/y H:i',strtotime($m['creado']))?></td><td><?=e($m['nombre'])?></td><td><span class="badge <?=$m['tipo']=='entrada'?'grn':'amb'?>"><?=$m['tipo']?></span></td><td><?=$m['cantidad']?></td><td><?=e($m['motivo'])?></td><td><?=e($m['usuario'])?></td></tr><?php endforeach;?></table></section></div>
<?php bottom();
