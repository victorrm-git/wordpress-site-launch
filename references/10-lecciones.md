# 10. Lecciones aprendidas

- **Versión repetida = web descuadrada.** Al bajar la versión del tema a un número que ya había usado la primera versión, la caché sirvió el CSS antiguo con el HTML nuevo. Solución: versiones nuevas siempre y CSS con `filemtime`.
- **El creador con IA del hosting** genera una web que luego estorba para subir un tema propio. Elegir siempre WordPress limpio.
- **No trasladar el dominio el primer día:** apuntar los nameservers basta y no corta nada. El traslado, si se quiere, más adelante.
- **Los registros DNS se añaden donde apuntan los nameservers,** no en el registrador.
- **Códigos de recuperación del 2FA:** aparecen en la página tras pulsar el botón; si no salen, es la caché o un bloqueador.
- **Fotos de archivo:** el usuario rechazó varias seguidas. Una ilustración propia y significativa (un mapa con rutas comerciales) convenció a la primera.
- **Botones en píldora y titulares gigantes** se perciben como "hecho con IA". Enseñar alternativas concretas en una imagen comparativa acelera la decisión.
- **Una sola página con un objetivo claro** (en ese caso, recibir presupuestos de proveedores) bajó la estimación de 35 horas a unas 6 u 8.
- **Probar antes de subir:** el usuario prefiere probar el zip en su web antes de cualquier push. Respétalo siempre.
- **La portada se convirtió en Markdown.** Tras activar la versión para agentes, una sola petición con `Accept: text/markdown` dejó el Markdown guardado en la caché de LiteSpeed, y los visitantes lo vieron hasta purgar. La cabecera `no-cache` del tema no bastaba: el plugin de caché la sobrescribe. Solución: usar la API del plugin, añadir la regla de `.htaccess` y probar siempre con una dirección única (`scripts/check-agents.sh`).
- **Un `llms.txt` físico tapa el que genera el tema.** El servidor sirve el archivo antes de llegar a WordPress. Lo mismo pasa con `robots.txt`.
