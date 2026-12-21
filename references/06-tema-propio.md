# 6. Tema propio

Un tema clásico de WordPress de una página es pequeño, rápido y fácil de mantener. Estructura mínima:

```
mi-tema/
├── style.css          # cabecera del tema + estilos de componentes
├── tokens.css         # colores, tipografías, espacios, radios (variables CSS)
├── base.css           # reglas base (reset, tipografía, foco)
├── functions.php      # soportes, carga de CSS, Personalizador, formulario
├── header.php / footer.php / front-page.php / page.php / index.php
├── screenshot.png     # 1200 × 900, la vista que sale en Apariencia > Temas
├── inc/agents.php     # preparación para agentes de IA (fase 9, opcional)
└── assets/fonts/ assets/img/
```

## Reglas
- **Carga cada CSS con `wp_enqueue_style` y su `filemtime` como versión**, no con `@import` ni con el número de versión del tema. Así la caché del navegador y del hosting nunca sirve estilos viejos. Fragmento en `templates/theme/enqueue.php`.
- **Fuentes alojadas en el propio tema** (woff2), no en Google Fonts: más rápido y sin enviar datos a terceros.
- **Textos y datos editables en el Personalizador** (Apariencia > Personalizar), con valores por defecto en el código. Lo que el usuario deja vacío no se muestra. Fragmento en `templates/theme/customizer.php`.
  - Aviso al usuario: si guarda un texto en el Personalizador, ese texto gana a los valores por defecto de versiones nuevas del tema.
- **Formulario sin plugins** (fragmento en `templates/theme/quote-form.php`):
  - Envío a `admin-post.php` con nonce.
  - Campo trampa oculto para bots.
  - Límite de envíos por IP (transients).
  - Validación de campos y casilla de privacidad.
  - Adjunto solo PDF con tamaño máximo, comprobado con `wp_check_filetype_and_ext`, y borrado tras enviarlo.
  - `wp_mail` con `Reply-To` del remitente.
  - Mensajes de resultado en la propia página.
- **Contenido dentro de `<main>`** en todas las plantillas: ayuda a los lectores de pantalla y es lo que se convierte a Markdown en la fase 9.
- **Accesibilidad:** enlace "saltar al contenido", foco visible en todos los controles, etiquetas en todos los campos, contraste suficiente.
- **Imagen de portada:** si no hay foto propia, mejor una ilustración propia (por ejemplo, un mapa SVG generado con d3-geo y Natural Earth, de dominio público) que una foto de archivo genérica.

## Probar sin WordPress
Para revisar el diseño en local, renderiza la portada con un pequeño "stub" de PHP que defina las funciones de WordPress que usa el tema (`get_header`, `esc_html`, `get_theme_mod`, etc.) y genere un HTML estático. Con eso puedes sacar capturas en escritorio y móvil con Playwright.
