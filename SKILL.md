---
name: wordpress-site-launch
description: Lanzar una web WordPress profesional de principio a fin (dominio, hosting, instalación, seguridad, correo, textos legales, tema propio con diseño a medida, releases en GitHub, preparación para agentes de IA). Úsala cuando el usuario quiera crear, rediseñar, asegurar o publicar una web WordPress o un tema propio, o prepararla para agentes de IA (llms.txt, Markdown, servidor MCP, WebMCP, Content-Signal).
---

# Lanzar una web WordPress

Guía probada en un lanzamiento real: una web corporativa de una página con formulario de presupuesto, tema propio y hosting compartido (Hostinger), con el dominio registrado en otro proveedor. Sigue las fases en orden. La 9 también se puede aplicar sola a una web que ya esté publicada. Cada fase tiene su guía en `references/`.

## Reglas que no se saltan

1. **Nunca escribas en el repositorio, en commits ni en mensajes públicos** contraseñas, códigos de recuperación, la dirección de acceso personalizada al panel, nombres de usuario de administrador ni datos personales del cliente. Si el usuario te los da, no los repitas.
2. **El usuario prueba antes de subir a GitHub.** Entrega primero un .zip del tema; solo haz commit y push cuando confirme que funciona en su web.
3. **Enseña opciones antes de aplicar cambios de diseño** (estilos, fotos, botones): una imagen comparativa con 3 o 4 variantes y una recomendación. Aplica solo la elegida.
4. **No reutilices nunca un número de versión del tema** y carga los CSS con la fecha de modificación como versión (ver `references/06-tema-propio.md`). Reutilizarlo hizo que la caché sirviera estilos antiguos y la web se descuadró.
5. **Pasos que no se deshacen** (borrar usuarios, cambiar DNS con correo activo, trasladar dominios): explica el efecto y espera la confirmación del usuario.
6. **Guía al usuario pantalla a pantalla** cuando la acción ocurre en su panel (hPanel, WordPress, registrador): una pantalla por mensaje, con los nombres exactos de los botones, y pide captura si algo no coincide.
7. **No pidas la versión Markdown de la portada en producción** hasta que `scripts/check-agents.sh` salga bien. Con la caché mal configurada, el Markdown se guarda y todos los visitantes lo ven en lugar de la web (ver `references/09-agentes-ia.md`).

## Fases

| Fase | Qué se hace | Guía |
|---|---|---|
| 1. Dominio y hosting | Elegir plan, apuntar nameservers, no trasladar el dominio si no hace falta | `references/01-dominio-hosting.md` |
| 2. Instalar WordPress | Instalación limpia, sin creador con IA, ajustes generales | `references/02-instalacion.md` |
| 3. Seguridad | Un solo administrador, 2FA, página de acceso propia, actualizaciones, copias | `references/03-seguridad.md` |
| 4. Correo | Buzón propio, alias, SMTP y prueba del formulario | `references/04-correo.md` |
| 5. Textos legales | Aviso legal y política de privacidad | `references/05-legal.md` y `templates/legal/` |
| 6. Tema propio | Estructura, Personalizador, formulario seguro, caché | `references/06-tema-propio.md` y `templates/theme/` |
| 7. Diseño | Estilos a elegir, revisión anti "aspecto de IA", iteraciones | `references/07-diseno.md` |
| 8. Release | Zip, prueba manual, registro de cambios, ramas y versiones | `references/08-release.md` y `scripts/build-theme-zip.sh` |
| 9. Agentes de IA | Content-Signal, datos de empresa, Markdown, llms.txt, servidor MCP, WebMCP y páginas de confianza | `references/09-agentes-ia.md`, `templates/theme/agents.php` y `scripts/check-agents.sh` |

Las lecciones aprendidas están en `references/10-lecciones.md`: léelas antes de empezar.

## Al empezar un proyecto nuevo

1. Pregunta para qué es la web (público, objetivo de la página, idioma), qué dominio y hosting tiene ya y si quiere tema propio o uno existente.
2. Crea una lista de tareas (en Notion o donde trabaje el usuario) con las 9 fases y marca lo que ya esté hecho.
3. Propón empezar por la fase que desbloquea más: normalmente apuntar los DNS (tarda horas en propagarse) y, mientras tanto, el diseño.
