# 10. Readiness for AI agents

- **Priority:** Optional. Do it when the site is live on its domain and the texts are final. It can also be applied on its own to an existing site.
- **Who acts:** Claude prepares the theme; the user decides what AI may do with the content, edits `.htaccess` and publishes the pages.
- **Done when:** `scripts/check-agents.sh` passes every check.

It lets assistants such as ChatGPT or Claude read the site, cite it and know how to get in touch. The code is in `templates/theme/agents.php`.

## What it adds

| Improvement | What it is for | Where to see it |
|---|---|---|
| Content-Signal | States what the content may be used for | `/robots.txt` |
| Organization (JSON-LD) | Says who the company is, what it offers and how to contact it | Source code of the home page |
| Markdown | The same content, without menus or scripts, for whoever asks for it | `/?format=md` or the `Accept: text/markdown` header |
| llms.txt | Index of the site for language models | `/llms.txt` |
| Read-only MCP server and Server Card | The agent looks up information, services and contact details without reading the site | `/mcp`, `/mcp/server-card` and `/.well-known/mcp/server-card.json` |
| WebMCP tools | An agent in the browser can fill in the form; the person reviews and sends it | Home page, in a Chrome with WebMCP |
| About, Contact and Terms | Pages with their own address that build trust with people and agents | Footer |

## Step 1. Decide
1. **Ask the user what they allow.** `Content-Signal` is their decision. The template has `search=yes, ai-input=yes, ai-train=no`: search engines yes, AI answers yes, model training no. If they change it, change the text of the terms of use too. It is a statement: it does not technically block anyone.
2. **Check what already exists.** An SEO plugin may generate `llms.txt` or the Organization node. Keep a single source for each.
3. **Check the specifications again.** MCP, Server Card and WebMCP change every few months. The template was reviewed in December 2026: it speaks MCP `2026-07-28` and earlier versions.

## Step 2. Prepare the theme
1. Copy `templates/theme/agents.php` to the theme's `inc/agents.php` and change the prefixes `mytheme` and `MYTHEME`.
2. Fill in `mytheme_agents_site()` with real data: city, country, profiles and services. **Do not invent data.** Whatever stays empty is not published, and everything you add is public.
3. Load it in `functions.php`, after `customizer.php`: `require_once get_template_directory() . '/inc/agents.php';`
4. In `footer.php`, add `<?php echo mytheme_agents_footer_links(); ?>` next to the legal links. Only published pages appear.
5. Put the content of each template inside `<main>`: that is what gets converted to Markdown.
6. If the form is not the one in `templates/theme/quote-form.html`, adapt `fill_contact_form`.

With Polylang it works in several languages; without it, in the site's language. The template has texts in English and Spanish.

## Step 3. Deploy, in this order
1. **Back up** `public_html/.htaccess`.
2. **Add the cache rule.** Paste it at the top of `public_html/.htaccess`, before `# BEGIN LSCACHE` and `# BEGIN WordPress`:

   ```apache
   # BEGIN agents: do not cache the Markdown version
   <IfModule LiteSpeed>
   RewriteEngine On
   RewriteCond %{HTTP_ACCEPT} text/markdown [NC]
   RewriteRule .* - [E=Cache-Control:no-cache]
   </IfModule>
   # END agents
   ```

   LiteSpeed then neither saves nor serves cached pages when someone asks for Markdown. Outside the WordPress and LiteSpeed blocks, plugins do not delete it. With another cache or a CDN, find the equivalent rule.
3. **Remove the physical files** `public_html/llms.txt` and `public_html/robots.txt`, if they exist: they hide the ones the theme generates. Look at what they contain first and keep whatever is needed.
4. **Upload the theme** over SSH (phase 9) or as a zip (phase 8).
5. **Open wp-admin** once as an administrator. The missing pages are created as **drafts**. The user completes the brackets, reviews and publishes them. Existing pages with the same address are not touched.
6. **Purge the cache:** LiteSpeed > Purge All, and the hosting's CDN if it is active. If the old code still shows, restart OPcache from the hosting panel too.

## Step 4. Check
```bash
scripts/check-agents.sh https://example.com
```
It only reads. It checks each part and, above all, that visitors still see the normal site after a Markdown request.

1. **Do not test the Markdown by requesting the home page directly.** If the cache fails, the home page stays in Markdown for every visitor. The script uses a unique address to prevent that.
2. If the home page already shows as Markdown text: purge the cache, correct the `.htaccess` rule and run the script again.
3. Then open the site in a private window, try the form and check the footer in every language.
4. If the user has an external agent readiness test, run it last.

## Why the cache needs so much care
The same address returns HTML or Markdown depending on the `Accept` header. LiteSpeed saves one version per address, and sending `X-LiteSpeed-Cache-Control: no-cache` from the theme is not enough: the LiteSpeed Cache plugin sends its own header at the end and overwrites it. Both parts are needed:
- **In the theme:** `mytheme_agents_no_cache()` uses the `litespeed_control_set_nocache` action and the `LSCACHE_NO_CACHE` and `DONOTCACHEPAGE` constants. It keeps the Markdown from being saved.
- **In `.htaccess`:** the rule keeps whoever asks for Markdown from receiving the saved HTML.

## Maintenance
- Changes in services or contact details: only in `mytheme_agents_site()`. Raise `MYTHEME_MCP_VERSION` if the tools change.
- New pages in `mytheme_agents_pages()`: raise `MYTHEME_AGENT_PAGES_VERSION` so that they are created.
- **The MCP server is read-only and public.** Do not add tools that send emails, write to the site or return private data without authentication and rate limits.
