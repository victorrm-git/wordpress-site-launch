# 7. Custom theme

- **Priority:** High.
- **Who acts:** Claude writes the theme; the user tests it (phase 8).
- **Done when:** the theme works on desktop and mobile and the form delivers messages.

A classic one-page WordPress theme is small, fast and easy to maintain.

## Step 1. Create the structure
```
my-theme/
├── style.css          # theme header + component styles
├── tokens.css         # colors, type, spacing, radii (CSS variables)
├── base.css           # base rules (reset, type, focus)
├── functions.php      # theme supports, CSS loading, Customizer, form
├── header.php / footer.php / front-page.php / page.php / index.php
├── screenshot.png     # 1200 × 900, shown in Appearance > Themes
├── inc/agents.php     # AI agent readiness (phase 10, optional)
└── assets/fonts/ assets/img/
```

## Step 2. Add the building blocks
Copy each file from `templates/theme/` and change the prefixes `mytheme` and `MYTHEME`.
1. **CSS loading** (`enqueue.php`). Load each CSS file with `wp_enqueue_style` and its `filemtime` as version, not with `@import` or the theme's version number. The browser and the hosting cache then never serve old styles.
2. **Editable texts** (`customizer.php`), in Appearance > Customize, with defaults in the code. Whatever the user leaves empty is not shown. Tell the user: a text saved in the Customizer wins over the defaults of newer theme versions.
3. **Form without plugins** (`quote-form.php` and `quote-form.html`):
   - Posts to `admin-post.php` with a nonce.
   - Hidden honeypot field for bots.
   - Submission limit per IP (transients).
   - Field validation and a privacy checkbox.
   - Optional PDF attachment with a maximum size, checked with `wp_check_filetype_and_ext` and deleted after sending.
   - `wp_mail` with the sender in `Reply-To`.
   - Result messages on the page itself.

## Step 3. Check quality
1. **Accessibility:** "skip to content" link, visible focus on every control, labels on every field, enough contrast.
2. **Content inside `<main>`** in every template: it helps screen readers and it is what phase 10 converts to Markdown.
3. **Fonts hosted in the theme** (woff2), not Google Fonts: faster and no data sent to third parties.
4. **Cover image:** without a photo of their own, a custom illustration (for example, an SVG map made with d3-geo and Natural Earth, which is public domain) beats a generic stock photo.

## Step 4. Preview without WordPress
To review the design locally, render the home page with a small PHP stub that defines the WordPress functions the theme uses (`get_header`, `esc_html`, `get_theme_mod`, etc.) and writes static HTML. Take desktop and mobile screenshots of it with Playwright.
