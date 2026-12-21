# 11. Lessons learned

Read them before starting. The most damaging mistakes come first.

## They broke the live site
- **The home page turned into Markdown.** After adding the version for agents, a single request with `Accept: text/markdown` left the Markdown in the LiteSpeed cache, and visitors saw it until the cache was purged. The theme's `no-cache` header was not enough: the cache plugin overwrites it. Fix: use the plugin's API, add the `.htaccess` rule and always test with a unique address (`scripts/check-agents.sh`).
- **Repeated version = broken layout.** Lowering the theme version to a number already used made the cache serve the old CSS with the new HTML. Fix: always new versions, and CSS loaded with `filemtime`.

## They blocked the work
- **The deployment worked in tests and failed on the server.** The hosting has no `/dev/fd`, so `<(...)` fails in remote scripts with `/dev/fd/63: No such file or directory`. Fix: temporary files. It failed before touching the theme, because the script checks everything first.
- **A deployment only uploads what is committed.** If a change does not appear on the site, first check that it was committed and that the confirmation was answered.
- **The hosting's AI builder** creates a site that later gets in the way of a custom theme. Always choose a clean WordPress.
- **DNS records go where the nameservers point,** not at the registrar.
- **2FA recovery codes** appear on the page after clicking the button. If they do not, it is the cache or a blocker.
- **A physical `llms.txt` hides the one the theme generates.** The server delivers the file before reaching WordPress. The same happens with `robots.txt`.

## They saved time
- **Do not transfer the domain on day one:** pointing the nameservers is enough and breaks nothing.
- **Test before pushing:** the user prefers to try the zip on their site before any push. Always respect it.
- **One page with one clear goal** (in that case, receiving quotes from suppliers) cut the estimate from 35 hours to 6 or 8.
- **Pill buttons and giant headlines** look "made with AI". Showing concrete alternatives in one comparison image speeds up the decision.
- **Stock photos:** the user rejected several in a row. A custom, meaningful illustration (a map with trade routes) convinced at the first try.
