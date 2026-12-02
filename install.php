<?php
// Ejecutar UNA vez: http://localhost/mundo_arcoiris/install.php
$p=new PDO('mysql:host=127.0.0.1;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$p->exec("CREATE DATABASE IF NOT EXISTS mundo_arcoiris CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");$p->exec("USE mundo_arcoiris");
$p->exec("CREATE TABLE IF NOT EXISTS usuarios(id INT AUTO_INCREMENT PRIMARY KEY,nombre VARCHAR(80) NOT NULL,usuario VARCHAR(40) UNIQUE NOT NULL,clave VARCHAR(255) NOT NULL,rol ENUM('admin','empleado') NOT NULL DEFAULT 'empleado')");
$p->exec("CREATE TABLE IF NOT EXISTS productos(id INT AUTO_INCREMENT PRIMARY KEY,codigo VARCHAR(30) UNIQUE NOT NULL,nombre VARCHAR(120) NOT NULL,categoria VARCHAR(60) NOT NULL,precio DECIMAL(10,2) NOT NULL DEFAULT 0,stock_actual INT NOT NULL DEFAULT 0,stock_minimo INT NOT NULL DEFAULT 5,activo TINYINT(1) NOT NULL DEFAULT 1)");
$p->exec("CREATE TABLE IF NOT EXISTS movimientos(id INT AUTO_INCREMENT PRIMARY KEY,producto_id INT NOT NULL,usuario_id INT NOT NULL,tipo ENUM('entrada','salida') NOT NULL,cantidad INT NOT NULL,motivo VARCHAR(160),creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(producto_id) REFERENCES productos(id),FOREIGN KEY(usuario_id) REFERENCES usuarios(id))");
$p->exec("CREATE TABLE IF NOT EXISTS alertas(id INT AUTO_INCREMENT PRIMARY KEY,producto_id INT NOT NULL,nivel ENUM('bajo','agotado') NOT NULL,stock INT NOT NULL,stock_minimo INT NOT NULL,estado ENUM('activa','resuelta') NOT NULL DEFAULT 'activa',creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,resuelta TIMESTAMP NULL DEFAULT NULL,FOREIGN KEY(producto_id) REFERENCES productos(id),INDEX(producto_id,estado))");
if(!$p->query("SELECT COUNT(*) FROM usuarios")->fetchColumn()){
 $s=$p->prepare("INSERT INTO usuarios(nombre,usuario,clave,rol) VALUES(?,?,?,?)");
 $s->execute(['Rubi Arroyo','admin',password_hash('Arcoiris2026',PASSWORD_DEFAULT),'admin']);
 $s->execute(['Personal de tienda','empleado',password_hash('Tienda2026',PASSWORD_DEFAULT),'empleado']);
 $d=[['LC-001','Cuaderno A4 cuadriculado 100 hojas','Cuadernos',4.50,40,10],['LC-002','Cuaderno A4 rayado 100 hojas','Cuadernos',4.50,6,10],['LP-001','Lápiz HB caja x12','Escritura',9.90,25,8],['LP-002','Lapicero azul x10','Escritura',7.50,3,8],['CL-001','Colores x12 largos','Arte',12.00,18,6],['CL-002','Plumones gruesos x12','Arte',14.50,9,6],['PA-001','Papel bond A4 paquete 500','Papelería',17.00,30,10],['PA-002','Cartulina blanca A3 x unidad','Papelería',1.20,60,20],['ME-001','Mochila escolar','Mochilas',65.00,5,3],['ME-002','Lonchera térmica','Mochilas',28.00,2,3],['OF-001','Goma en barra 40g','Útiles',2.80,35,12],['OF-002','Tijera escolar punta roma','Útiles',3.50,4,10]];
 $i=$p->prepare("INSERT INTO productos(codigo,nombre,categoria,precio,stock_actual,stock_minimo) VALUES(?,?,?,?,?,?)");
 $m=$p->prepare("INSERT INTO movimientos(producto_id,usuario_id,tipo,cantidad,motivo) VALUES(?,1,'entrada',?,'Stock inicial')");
 foreach($d as $r){$i->execute($r);$m->execute([$p->lastInsertId(),$r[4]]);}
}
echo '<meta charset="utf-8"><body style="font-family:sans-serif;padding:40px"><h2>Instalación lista ✔</h2><p>Usuario <b>admin</b> / clave <b>Arcoiris2026</b></p><p><a href="index.php">Ir al sistema</a></p>';
