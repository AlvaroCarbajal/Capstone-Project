<?php require 'inc.php';
if(!empty($_SESSION['u'])){header('Location: dashboard.php');exit;}
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $s=db()->prepare("SELECT * FROM usuarios WHERE usuario=?");$s->execute([trim($_POST['usuario']??'')]);$u=$s->fetch();
 if($u&&password_verify($_POST['clave']??'',$u['clave'])){session_regenerate_id(true);$_SESSION['u']=$u;header('Location: dashboard.php');exit;}
 $err='Usuario o contraseña incorrectos.';
}?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Ingresar | Mundo de Arcoíris</title><link rel="stylesheet" href="assets/style.css"></head>
<body class="login"><form method="post" class="box"><div class="pencils big"><i></i><i></i><i></i><i></i><i></i><i></i></div>
<h2>Mundo de Arcoíris</h2><p class="muted">Ingresa para gestionar el inventario de la librería.</p>
<?php if($err)echo '<div class="flash err">'.e($err).'</div>';?>
<label>Usuario<input name="usuario" required autofocus></label><label>Contraseña<input type="password" name="clave" required></label>
<button class="btn">Ingresar</button></form></body></html>
