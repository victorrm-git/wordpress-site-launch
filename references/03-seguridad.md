# 3. Seguridad

Hazlo con plugins pequeños y conocidos, **no dentro del tema**: si se cambia de tema, la seguridad sigue activa.

## Un solo administrador, sin "admin"
WordPress no deja cambiar el nombre de usuario. Para acabar con un único administrador:
1. Si el usuario quiere conservar su correo en el nuevo administrador, cambia primero el correo de "admin" por un alias (en Gmail, `nombre+admin@gmail.com` llega al mismo buzón) y confirma el enlace que llega.
2. Usuarios > Añadir nuevo: nombre de usuario difícil de adivinar (no "admin", ni el nombre de la persona, ni el dominio), contraseña larga generada, perfil Administrador.
3. Cerrar sesión, entrar con el nuevo y **borrar "admin" atribuyendo el contenido** al nuevo usuario.

## Verificación en dos pasos: plugin "Two-Factor"
1. Plugins > Añadir nuevo > "Two-Factor" (WordPress.org Contributors) > instalar y activar.
2. En la pantalla de ajustes del plugin, **desmarca "Correo electrónico"** como método: es menos seguro y, sin SMTP configurado, el código puede no llegar. Deja Authenticator y Códigos de recuperación.
3. Usuarios > Perfil > Opciones de dos factores: escanear el QR con una app (Google o Microsoft Authenticator), confirmar el código.
4. **Códigos de recuperación:** guarda primero el perfil y luego pulsa "Generar". Se muestran en la misma página (no se descargan solos). Si no aparece nada: purga la caché (LiteSpeed > Purgar todo), Ctrl + F5 o ventana privada.
5. Prueba: cerrar sesión y volver a entrar; debe pedir el código.

## Página de acceso propia: plugin "WPS Hide Login"
1. Instalar y activar "WPS Hide Login".
2. Ajustes > Generales > abajo: "URL de acceso" = palabra que solo sepa el usuario (sin "login", "acceso", "admin"). Redirección: 404.
3. Guardar la nueva dirección en favoritos y en un gestor de contraseñas. **No la escribas nunca en el repositorio ni en mensajes.**
4. Prueba en ventana privada: `/wp-admin` debe dar error; la dirección nueva debe pedir usuario, contraseña y código.
5. Si se olvida: desactivar el plugin renombrando su carpeta en `wp-content/plugins` desde el gestor de archivos del hosting.

## Mantenimiento
- Activa las actualizaciones automáticas de WordPress, plugins y tema desde el panel del hosting o desde Escritorio > Actualizaciones.
- Copias de seguridad: comprueba que el hosting las hace a diario y cómo se restauran.
- Pocos plugins: cada uno es una puerta más. Borra los que no uses (no basta con desactivarlos).
- SSL: comprueba que el certificado está activo y que la web fuerza https.
