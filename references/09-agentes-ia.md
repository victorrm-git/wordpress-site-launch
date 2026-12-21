# 9. Preparación para agentes de IA

Hace que asistentes como ChatGPT o Claude puedan leer la web, citarla y saber cómo contactar. Hazlo cuando la web ya esté publicada con su dominio y los textos sean definitivos.

El código está en `templates/theme/agents.php` y la comprobación en `scripts/check-agents.sh`.

## Qué se añade

| Mejora | Para qué sirve | Dónde se ve |
|---|---|---|
| Content-Signal | Declara para qué se puede usar el contenido | `/robots.txt` |
| Organization (JSON-LD) | Dice quién es la empresa, qué ofrece y cómo contactar | Código fuente de la portada |
| Markdown | El mismo contenido, sin menús ni scripts, para quien lo pida | `/?format=md` o cabecera `Accept: text/markdown` |
| llms.txt | Índice de la web para modelos de lenguaje | `/llms.txt` |
| Servidor MCP de solo lectura y Server Card | El agente consulta información, servicios y contacto sin leer la web | `/mcp`, `/mcp/server-card` y `/.well-known/mcp/server-card.json` |
| Herramientas WebMCP | Un agente en el navegador puede rellenar el formulario; la persona lo revisa y lo envía | Portada, en un Chrome con WebMCP |
| Sobre nosotros, Contacto y Condiciones | Páginas con dirección propia que dan confianza a personas y agentes | Pie de página |

## Antes de empezar
- **Pregunta al usuario qué permite.** `Content-Signal` es decisión suya. La plantilla trae `search=yes, ai-input=yes, ai-train=no`: buscadores sí, respuestas de IA sí, entrenar modelos no. Si la cambia, cambia también el texto de las condiciones de uso. Es una declaración: no bloquea a nadie técnicamente.
- **Mira si ya hay algo de esto.** Un plugin de SEO puede generar `llms.txt` o el nodo Organization. Deja una sola fuente para cada cosa.
- **Vuelve a mirar las especificaciones.** MCP, Server Card y WebMCP cambian cada pocos meses. La plantilla se revisó en diciembre de 2026: habla MCP `2026-07-28` y las versiones anteriores.

## Preparar el tema
1. Copia `templates/theme/agents.php` a `inc/agents.php` del tema y cambia los prefijos `mytheme` y `MYTHEME`.
2. Rellena `mytheme_agents_site()` con datos reales: ciudad, país, perfiles y servicios. **No inventes datos.** Lo que quede vacío no se publica, y todo lo que pongas será público.
3. Cárgalo en `functions.php`, después de `customizer.php`: `require_once get_template_directory() . '/inc/agents.php';`
4. En `footer.php`, añade `<?php echo mytheme_agents_footer_links(); ?>` junto a los enlaces legales. Solo salen las páginas publicadas.
5. Pon el contenido de cada plantilla dentro de `<main>`: es lo que se convierte a Markdown.
6. Si el formulario no es el de `templates/theme/quote-form.html`, adapta `fill_contact_form`.

Con Polylang funciona en varios idiomas; sin él, en el idioma del sitio. La plantilla trae textos en español e inglés.

## Desplegar, en este orden
1. **Copia de seguridad** de `public_html/.htaccess`.
2. **Regla de caché en `.htaccess`.** Pégala al principio de `public_html/.htaccess`, antes de `# BEGIN LSCACHE` y de `# BEGIN WordPress`:

   ```apache
   # BEGIN agentes: no cachear la version Markdown
   <IfModule LiteSpeed>
   RewriteEngine On
   RewriteCond %{HTTP_ACCEPT} text/markdown [NC]
   RewriteRule .* - [E=Cache-Control:no-cache]
   </IfModule>
   # END agentes
   ```

   Así LiteSpeed no guarda ni sirve páginas de la caché cuando alguien pide Markdown. Fuera de los bloques de WordPress y LiteSpeed, los plugins no la borran. Con otra caché o una CDN, busca la regla equivalente.
3. **Borra los archivos físicos** `public_html/llms.txt` y `public_html/robots.txt`, si existen: tapan los que genera el tema. Mira antes qué contienen y pasa a la configuración lo que haga falta conservar.
4. **Sube el tema.** Lo mejor es el zip (fase 8). Si subes archivos sueltos, el orden es `inc/agents.php`, `functions.php` y `footer.php`: al revés, la web da error fatal porque se llama a código que aún no está.
5. **Entra en wp-admin** una vez con un administrador. Se crean las páginas que falten, como **borrador**. El usuario completa los corchetes, las revisa y las publica. No se tocan las páginas que ya existan con esa dirección.
6. **Purga la caché:** LiteSpeed > Purgar todo y la CDN del hosting, si está activa. Si sigue saliendo el código antiguo, reinicia también OPcache desde el panel del hosting.

## Comprobar
```bash
scripts/check-agents.sh https://midominio.com
```
Solo lee. Comprueba cada pieza y, sobre todo, que después de pedir Markdown los visitantes siguen viendo la web normal.

- **No pruebes el Markdown pidiendo directamente la portada.** Si la caché falla, la portada se queda en Markdown para todos los visitantes. El script usa una dirección única para que eso no pase.
- Si la portada ya se ve como texto Markdown: purga la caché, corrige la regla de `.htaccess` y vuelve a pasar el script.
- Después, abre la web en una ventana privada, prueba el formulario y revisa el pie en todos los idiomas.
- Si el usuario usa un test externo de preparación para agentes, pásalo al final.

## Por qué hace falta tanto cuidado con la caché
La misma dirección devuelve HTML o Markdown según la cabecera `Accept`. LiteSpeed guarda una sola versión por dirección, y enviar `X-LiteSpeed-Cache-Control: no-cache` desde el tema no basta: el plugin LiteSpeed Cache manda su propia cabecera al final y la sobrescribe. Hacen falta las dos partes:
- **En el tema:** `mytheme_agents_no_cache()` usa la acción `litespeed_control_set_nocache` y las constantes `LSCACHE_NO_CACHE` y `DONOTCACHEPAGE`. Evita que el Markdown se guarde.
- **En `.htaccess`:** la regla evita que quien pide Markdown reciba el HTML guardado.

## Mantenimiento
- Cambios en servicios o contacto: solo en `mytheme_agents_site()`. Sube `MYTHEME_MCP_VERSION` si cambias las herramientas.
- Páginas nuevas en `mytheme_agents_pages()`: sube `MYTHEME_AGENT_PAGES_VERSION` para que se creen.
- **El servidor MCP es solo de lectura y público.** No añadas herramientas que envíen correos, escriban en la web o devuelvan datos privados sin autenticación y límite de uso.
