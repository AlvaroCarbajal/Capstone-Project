<?php
session_start();
const DBC=['127.0.0.1','mundo_arcoiris','root',''];
function db(){static $p;if(!$p)$p=new PDO('mysql:host='.DBC[0].';dbname='.DBC[1].';charset=utf8mb4',DBC[2],DBC[3],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);return $p;}
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function auth(){if(empty($_SESSION['u'])){header('Location: index.php');exit;}if(empty($_SESSION['as'])){alertasSync();$_SESSION['as']=1;}}
function csrf(){return $_SESSION['t']??($_SESSION['t']=bin2hex(random_bytes(16)));}
function check(){if(!hash_equals(csrf(),$_POST['t']??''))die('Sesión inválida, recarga la página.');}
function flash($m=null,$k='ok'){if($m!==null){$_SESSION['f']=[$m,$k];return;}$f=$_SESSION['f']??null;unset($_SESSION['f']);return $f;}
function top($t,$a){$u=$_SESSION['u'];$f=flash();
$nav=['dashboard'=>['Panel','◐'],'productos'=>['Productos','✎'],'movimientos'=>['Movimientos','⇅'],'reportes'=>['Reportes','▤']];$ac=alertasActivas();
echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($t).' | Mundo de Arcoíris</title><link rel="stylesheet" href="assets/style.css?v='.filemtime(__DIR__.'/assets/style.css').'"></head><body><aside><div class="brand"><div class="pencils"><i></i><i></i><i></i><i></i><i></i><i></i></div><b>Mundo de Arcoíris</b><small>Control de inventario</small></div><nav>';
foreach($nav as $k=>[$l,$i])echo '<a href="'.$k.'.php" class="'.($a==$k?'on':'').'"><span>'.$i.'</span>'.$l.'</a>';
echo '</nav><div class="bell"><button type="button" id="bb" aria-haspopup="true" aria-expanded="false"><span aria-hidden="true">🔔</span> Alertas<em id="nb" class="nb"'.($ac?'':' hidden').'>'.count($ac).'</em></button><div id="bp" class="bpanel" hidden><b>Alertas activas</b><ul id="bl">';
foreach($ac as $x)echo '<li><span class="badge '.($x['nivel']=='agotado'?'red':'amb').'">'.$x['stock'].' / mín. '.$x['stock_minimo'].'</span> '.e($x['nombre']).'</li>';
if(!$ac)echo '<li class="muted">Sin alertas activas</li>';
echo '</ul><a href="alertas.php">Ver detalle</a></div></div><div class="me"><b>'.e($u['nombre']).'</b><small>'.e($u['rol']).'</small><a href="logout.php">Cerrar sesión</a></div></aside><main><h1>'.e($t).'</h1>';
if($f)echo '<div class="flash '.$f[1].'">'.e($f[0]).'</div>';}
function bottom(){$nu=alertaResumen(alertasNuevas());
echo '</main><dialog id="ad" class="adlg" aria-labelledby="adt"><h3 id="adt">⚠ Alerta de stock mínimo</h3><ul id="al">';
foreach($nu as $x)echo '<li>'.e($x).'</li>';
echo '</ul><div class="end"><button type="button" class="btn ghost" id="ax">Entendido</button><a class="btn" href="alertas.php">Ver alertas</a></div></dialog>';
echo <<<'JS'
<script>(()=>{const $=i=>document.getElementById(i),dlg=$('ad'),al=$('al'),bb=$('bb'),bp=$('bp'),bl=$('bl'),nb=$('nb');
const li=(t,c)=>{const x=document.createElement('li');x.textContent=t;if(c)x.className=c;return x};
function lista(a){bl.replaceChildren();if(!a.length)bl.append(li('Sin alertas activas','muted'));
 a.forEach(x=>{const l=document.createElement('li'),b=document.createElement('span');b.className='badge '+(x.nivel==='agotado'?'red':'amb');b.textContent=x.stock+' / mín. '+x.stock_minimo;l.append(b,' '+x.nombre);bl.append(l)});
 nb.textContent=a.length;nb.hidden=!a.length}
function abrir(t){t.forEach(s=>al.append(li(s)));if(t.length&&!dlg.open)dlg.showModal()}
dlg.addEventListener('close',()=>al.replaceChildren());$('ax').onclick=()=>dlg.close();
const cerrar=()=>{bp.hidden=true;bb.setAttribute('aria-expanded','false')};
bb.onclick=()=>{bp.hidden=!bp.hidden;bb.setAttribute('aria-expanded',String(!bp.hidden))};
document.addEventListener('click',e=>{if(!bp.hidden&&!e.target.closest('.bell'))cerrar()});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!bp.hidden){cerrar();bb.focus()}});
if(al.children.length)dlg.showModal();
setInterval(async()=>{try{const r=await fetch('alertas.php?poll=1',{credentials:'same-origin'});if(!r.ok)return;const j=await r.json();lista(j.activas);abrir(j.nuevas)}catch(e){}},10000);})();</script></body></html>
JS;
}

$COL=['#ef476f','#f78c3b','#f2c230','#3fb97a','#2ea8d8','#6c5ce7','#b24fd6'];
function colorCat($c){global $COL;return $COL[crc32($c)%7];}

/* ===== Alertas de stock mínimo ===== */
const ALERTAS_DDL="CREATE TABLE IF NOT EXISTS alertas(id INT AUTO_INCREMENT PRIMARY KEY,producto_id INT NOT NULL,nivel ENUM('bajo','agotado') NOT NULL,stock INT NOT NULL,stock_minimo INT NOT NULL,estado ENUM('activa','resuelta') NOT NULL DEFAULT 'activa',creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,resuelta TIMESTAMP NULL DEFAULT NULL,FOREIGN KEY(producto_id) REFERENCES productos(id),INDEX(producto_id,estado))";
/* Compara el stock del producto con su mínimo y deja la tabla de alertas al día.
   Devuelve los datos de la alerta si se acaba de generar (o si pasó de "bajo" a "agotado"); si no, null.
   Llamar siempre después de cambiar stock_actual, stock_minimo o activo. */
function alertaRevisar($pid){$d=db();
 $s=$d->prepare("SELECT id,nombre,stock_actual,stock_minimo,activo FROM productos WHERE id=?");$s->execute([$pid]);$p=$s->fetch();if(!$p)return null;
 $s=$d->prepare("SELECT id,nivel FROM alertas WHERE producto_id=? AND estado='activa'");$s->execute([$pid]);$act=$s->fetch();
 if(!$p['activo']||$p['stock_actual']>$p['stock_minimo']){
  if($act)$d->prepare("UPDATE alertas SET estado='resuelta',resuelta=NOW() WHERE producto_id=? AND estado='activa'")->execute([$pid]);
  return null;}
 $nv=$p['stock_actual']==0?'agotado':'bajo';
 $r=['producto_id'=>$pid,'nombre'=>$p['nombre'],'stock'=>(int)$p['stock_actual'],'stock_minimo'=>(int)$p['stock_minimo'],'nivel'=>$nv];
 if(!$act){$d->prepare("INSERT INTO alertas(producto_id,nivel,stock,stock_minimo) VALUES(?,?,?,?)")->execute([$pid,$nv,$r['stock'],$r['stock_minimo']]);$r['id']=(int)$d->lastInsertId();return $r;}
 $d->prepare("UPDATE alertas SET nivel=?,stock=?,stock_minimo=? WHERE id=?")->execute([$nv,$r['stock'],$r['stock_minimo'],$act['id']]);
 $r['id']=(int)$act['id'];return $act['nivel']!==$nv?$r:null;}
function alertaTexto($a){
 if($a['nivel']==='agotado')return '«'.$a['nombre'].'» se agotó (0 unidades).';
 return '«'.$a['nombre'].'» '.($a['stock']==$a['stock_minimo']?'llegó al':'bajó del').' stock mínimo ('.$a['stock'].' de mín. '.$a['stock_minimo'].').';}
/* Marca la alerta como ya mostrada a este usuario, para no repetirla en el aviso emergente. */
function alertaVista($a){$_SESSION['av'][$a['id']]=$a['nivel'];}
/* Alertas activas que este usuario todavía no ha visto (o que empeoraron a "agotado"). Las marca como vistas. */
function alertasNuevas(){$v=$_SESSION['av']??[];$r=[];
 foreach(db()->query("SELECT a.id,a.nivel,p.id producto_id,p.nombre,p.stock_actual stock,p.stock_minimo FROM alertas a JOIN productos p ON p.id=a.producto_id WHERE a.estado='activa' ORDER BY a.id")->fetchAll() as $x){
  if(($v[$x['id']]??null)!==$x['nivel']){$r[]=$x;alertaVista($x);}}
 return $r;}
/* Todas las alertas activas con el stock actual (para la campana). */
function alertasActivas(){return db()->query("SELECT a.id,a.nivel,p.nombre,p.stock_actual stock,p.stock_minimo FROM alertas a JOIN productos p ON p.id=a.producto_id WHERE a.estado='activa' ORDER BY a.nivel='agotado' DESC,p.stock_actual,a.id")->fetchAll();}
/* Hasta 4 líneas de texto; el resto se agrupa en "y N más". */
function alertaResumen($l){$t=array_map('alertaTexto',array_slice($l,0,4));if(count($l)>4)$t[]='…y '.(count($l)-4).' más.';return $t;}
/* Crea la tabla si falta y concilia alertas con el stock actual (productos que ya estaban bajo el mínimo, cambios hechos fuera del sistema). */
function alertasSync(){$d=db();$d->exec(ALERTAS_DDL);
 $ids=$d->query("SELECT p.id FROM productos p WHERE (p.activo=1 AND p.stock_actual<=p.stock_minimo AND NOT EXISTS(SELECT 1 FROM alertas a WHERE a.producto_id=p.id AND a.estado='activa')) OR ((p.activo=0 OR p.stock_actual>p.stock_minimo) AND EXISTS(SELECT 1 FROM alertas a WHERE a.producto_id=p.id AND a.estado='activa'))")->fetchAll(PDO::FETCH_COLUMN);
 foreach($ids as $i)alertaRevisar((int)$i);}
