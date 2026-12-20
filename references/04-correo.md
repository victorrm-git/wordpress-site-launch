# 4. Correo

- Crea **un buzón** con nombre de persona (`nombre@dominio`) para escribir a proveedores y clientes: genera más confianza que `info@`.
- Crea `info@` como **alias o redirección** a ese buzón para la web y los textos legales. No cuesta otro buzón.
- El correo empieza a recibir cuando el dominio termina de conectar.

## Que el formulario no acabe en spam
1. Instala **WP Mail SMTP** y conéctalo al buzón del dominio (SMTP del hosting).
2. Envíate una prueba desde el propio plugin y otra desde el formulario de la web.
3. Comprueba que el dominio tiene SPF, DKIM y DMARC (el hosting suele crearlos al activar el correo).
