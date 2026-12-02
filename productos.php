<?php require 'inc.php';auth();$d=db();$adm=$_SESSION['u']['rol']==='admin';
if($_SERVER['REQUEST_METHOD']==='POST'){check();
 if(($_POST['a']??'')==='del'&&$adm){$d->prepare("UPDATE productos SET activo=0 WHERE id=?")->execute([(int)$_POST['id']]);alertaRevisar((int)$_POST['id']);flash('Producto eliminado.');}
 else{$id=(int)($_POST['id']??0);$c=trim($_POST['codigo']);$n=trim($_POST['nombre']);$g=trim($_POST['categoria']);$pr=(float)$_POST['precio'];$mi=(int)$_POST['stock_minimo'];$s=max(0,(int)($_POST['stock_actual']??0));
  if($c===''||$n===''||$g===''||$pr<0||$mi<0)flash('Completa código, nombre y categoría con valores válidos.','err');
  else try{
   if($id){$d->prepare("UPDATE productos SET codigo=?,nombre=?,categoria=?,precio=?,stock_minimo=? WHERE id=?")->execute([$c,$n,$g,$pr,$mi,$id]);alertaRevisar($id);}
   else{$d->prepare("INSERT INTO productos(codigo,nombre,categoria,precio,stock_actual,stock_minimo) VALUES(?,?,?,?,?,?)")->execute([$c,$n,$g,$pr,$s,$mi]);$nid=(int)$d->lastInsertId();
    if($s>0)$d->prepare("INSERT INTO movimientos(producto_id,usuario_id,tipo,cantidad,motivo) VALUES(?,?,'entrada',?,'Stock inicial')")->execute([$nid,$_SESSION['u']['id'],$s]);
    alertaRevisar($nid);}
   flash('Producto guardado.');
  }catch(PDOException $x){flash('Ese código ya existe. Usa uno distinto.','err');}}
 header('Location: productos.php');exit;}
$q=trim($_GET['q']??'');$s=$d->prepare("SELECT * FROM productos WHERE activo=1 AND (nombre LIKE ? OR codigo LIKE ? OR categoria LIKE ?) ORDER BY nombre");$l="%$q%";$s->execute([$l,$l,$l]);$ps=$s->fetchAll();
$cats=$d->query("SELECT DISTINCT categoria FROM productos WHERE activo=1")->fetchAll(PDO::FETCH_COLUMN);
top('Productos','productos');?>
<div class="bar-top"><form class="search"><input name="q" value="<?=e($q)?>" placeholder="Buscar por nombre, código o categoría"><button class="btn ghost">Buscar</button></form><button class="btn" onclick="abrir()">Nuevo producto</button></div>
<section class="card"><table><tr><th>Código</th><th>Producto</th><th>Categoría</th><th>Precio</th><th>Stock</th><th></th></tr>
<?php foreach($ps as $p):$b=$p['stock_actual']<=$p['stock_minimo'];?><tr><td><?=e($p['codigo'])?></td><td><?=e($p['nombre'])?></td><td><span class="dot" style="background:<?=colorCat($p['categoria'])?>"></span><?=e($p['categoria'])?></td><td>S/ <?=number_format($p['precio'],2)?></td>
<td><span class="badge <?=$p['stock_actual']==0?'red':($b?'amb':'grn')?>"><?=$p['stock_actual']?></span> <small class="muted">mín. <?=$p['stock_minimo']?></small></td>
<td class="act"><button class="btn ghost sm" data-p='<?=e(json_encode($p))?>' onclick="abrir(JSON.parse(this.dataset.p))">Editar</button>
<?php if($adm):?><form method="post" onsubmit="return confirm('¿Eliminar este producto?')"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="a" value="del"><input type="hidden" name="id" value="<?=$p['id']?>"><button class="btn ghost sm danger">Eliminar</button></form><?php endif;?></td></tr>
<?php endforeach;if(!$ps)echo '<tr><td colspan="6" class="muted">No hay productos con esa búsqueda. Crea uno con “Nuevo producto”.</td></tr>';?></table></section>
<dialog id="dlg"><form method="post"><h3 id="ttl">Nuevo producto</h3><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="id" id="id">
<label>Código<input name="codigo" id="codigo" required></label><label>Nombre<input name="nombre" id="nombre" required></label>
<label>Categoría<input name="categoria" id="categoria" list="cats" required></label><datalist id="cats"><?php foreach($cats as $c)echo '<option value="'.e($c).'">';?></datalist>
<div class="two"><label>Precio (S/)<input type="number" step="0.01" min="0" name="precio" id="precio" required></label><label>Stock mínimo<input type="number" min="0" name="stock_minimo" id="stock_minimo" value="5" required></label></div>
<label id="lst">Stock inicial<input type="number" min="0" name="stock_actual" id="stock_actual" value="0"></label>
<div class="end"><button type="button" class="btn ghost" onclick="dlg.close()">Cancelar</button><button class="btn">Guardar producto</button></div></form></dialog>
<script>const dlg=document.getElementById('dlg');function abrir(p){const f=k=>document.getElementById(k);['id','codigo','nombre','categoria','precio','stock_minimo'].forEach(k=>f(k).value=p?p[k]:(k=='stock_minimo'?5:''));f('ttl').textContent=p?'Editar producto':'Nuevo producto';f('lst').style.display=p?'none':'';dlg.showModal();}</script>
<?php bottom();
