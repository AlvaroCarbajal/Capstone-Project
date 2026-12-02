INSTALACION EN XAMPP
1. Copia la carpeta mundo_arcoiris a C:\xampp\htdocs\
2. Abre XAMPP y enciende Apache y MySQL.
3. Entra a http://localhost/mundo_arcoiris/install.php (crea la BD, tablas y datos de ejemplo).
4. Entra a http://localhost/mundo_arcoiris/  ->  admin / Arcoiris2026   (empleado / Tienda2026)
Si tu MySQL tiene clave para root, cambia DBC en inc.php.

ALERTAS DE STOCK MINIMO
- Se generan solas cuando un producto llega o baja de su stock minimo (al registrar una salida, editar el minimo o crear el producto).
- Aparecen en una ventana emergente centrada y quedan registradas en la campana (menu lateral, encima del usuario) con todas las alertas activas. Se revisan cada 10 s sin recargar. "Ver detalle" abre alertas.php.
- Se cierran solas cuando el stock vuelve a quedar sobre el minimo.
- Si ya tienes el sistema instalado NO hace falta volver a ejecutar install.php: la tabla "alertas" se crea sola al entrar.
