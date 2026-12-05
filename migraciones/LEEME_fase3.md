# Fase 3 - Login, recuperación de contraseña, sesión y subida de imágenes

## Cómo instalarlo (en este orden)
1. **Respaldo**: `mysqldump -u root -p sistema > respaldo_antes_fase3.sql`
2. Ejecuta `migracion_fase3.sql` (phpMyAdmin > Importar, o `mysql -u root -p sistema < migracion_fase3.sql`).
   Solo vuelve opcional la fecha de vencimiento de los productos; no toca datos y se puede repetir.
3. Sube el código nuevo.
4. Prueba: inicia sesión, registra un producto **sin** fecha de vencimiento y con foto, y pide
   "¿Olvidaste tu contraseña?" con tu correo.

## Qué cambia para los usuarios
| Antes | Ahora |
|---|---|
| Al fallar el login decía "EL CORREO NO EXISTE" o "CONTRASEÑA INCORRECTA" (se podía averiguar qué correos están registrados) | Siempre "CORREO O CONTRASEÑA INCORRECTOS" |
| Se podían probar contraseñas sin límite | Tras **5 fallos** con el mismo correo desde la misma IP se bloquea **15 minutos** (también 20 fallos por IP o 30 por correo). Otros usuarios pueden seguir entrando |
| "Olvidé mi contraseña" decía si el correo existía | Mensaje igual exista o no; máximo 5 pedidos por IP cada 15 minutos |
| El enlace del correo era `md5(fecha y hora)`: **se podía adivinar** y nunca vencía | Enlace aleatorio de 64 caracteres, **vence en 30 minutos** y sirve **una sola vez** |
| Nueva contraseña de cualquier largo, visible al escribirla | Mínimo 8 caracteres, campos ocultos |
| Fotos de productos: **no se guardaban** (el formulario envía `foto` y el código leía `imagen`) y la ruta mostrada era incorrecta | Se guardan y se ven; quitar o cambiar la foto borra la anterior |
| Producto sin fecha de vencimiento: "ERROR AL REGISTRAR" | Se puede dejar vacía (el producto no vence) |
| Fotos, perfil y logo aceptaban cualquier archivo | Solo imágenes reales JPG, PNG, GIF o WEBP de hasta 2 MB |

Los intentos fallidos quedan en el registro de accesos (evento "Login fallido") y los pedidos de
recuperación como "Recuperar clave".

**Si un usuario queda bloqueado** y no quiere esperar los 15 minutos, en phpMyAdmin > SQL:
```sql
DELETE FROM acceso WHERE evento = 'Login fallido' AND detalle = 'correo@del-usuario.com';
```

## Detalles técnicos
- **Token de recuperación**: en `usuarios.token` se guarda `sha256(token):vencimiento`, no el token: quien vea
  la base no puede armar un enlace. Los enlaces pedidos antes de esta actualización dejan de servir (hay que pedir otro).
- **Correo**: el remitente ahora es `USER_SMTP` de `Config.local.php` (Gmail exige que coincida con la cuenta) y,
  si el servidor de correo no responde en 20 segundos, se avisa en vez de dejar la pantalla esperando.
  El detalle del error va al log de PHP, no a la pantalla.
- **Sesión**: al iniciar sesión se genera un id nuevo; la cookie es `HttpOnly` y `SameSite=Lax` (y `Secure` con HTTPS);
  se rechazan ids de sesión inventados.
- **Fotos**: carpeta `assets/images/productos/` en minúsculas (en Linux `Assets` y `assets` son carpetas distintas).
  Se guarda la ruta completa, igual que en las fotos antiguas, que siguen funcionando.
- `estructura.sql` ya incluye este cambio, y se le quitó una línea que solo entienden las versiones
  nuevas de MariaDB (la consola `mysql` de XAMPP daba error al importarlo).

## Cómo se probó
MariaDB 10.11 + PHP 8.3 + Apache:
- Mismo mensaje con correo inexistente; bloqueo tras 5 fallos aun con la clave correcta; otro usuario de la misma IP entra.
- Cookie HttpOnly/SameSite, id nuevo al entrar, la sesión y el token CSRF siguen funcionando, id inventado rechazado.
- Enlace válido, clave corta rechazada, cambio de clave, enlace reutilizado rechazado, login con la clave nueva,
  enlace vencido y enlace viejo (md5) rechazados, límite de pedidos.
- Archivo PHP renombrado a `.jpg` rechazado en productos, perfil y logo; producto con foto y sin vencimiento,
  quitar foto, conservar foto al editar y cambiar foto.
- Suites anteriores: e2e 40/40, flujos 17/17, inyección 9/9, carrito 7/7, smoke y paginación sin errores.
- No se probó el envío real de correo (requiere tu cuenta SMTP): prueba "Olvidé mi contraseña" después de instalar.
