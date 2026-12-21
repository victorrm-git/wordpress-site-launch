# 8. Release

- **Priority:** High.
- **Who acts:** Claude builds the zip; the user installs and tests it.
- **Done when:** the user confirms that it works on their site and the version is on GitHub.

## Steps
1. **Raise the version** in `style.css` (`Version:`) and in the constant in `functions.php`. They must match. **Never repeat a published number**, not even to reorder versions: to fix something, release a patch (1.0.0 → 1.0.1).
2. **Build the zip:**
   ```bash
   scripts/build-theme-zip.sh <theme-repo-folder> <theme-slug>
   ```
   The folder inside the zip must have the same name as the installed theme, so that WordPress replaces it and keeps the settings.
3. **The user tests first:** Appearance > Themes > Add New > Upload Theme > "Replace current with uploaded". Then purge the cache (LiteSpeed > Purge All) and press Ctrl + F5.
4. **Only when they confirm that it works:** commit, `release/X.Y.Z` branch, and push to `main` and to the release branch.
5. **Changelog in the theme's README**, with Added, Changed, Fixed and Removed sections per version.
6. If the theme includes phase 10, run `scripts/check-agents.sh` after each release.

## Next releases
Once the theme is installed, updates can go over SSH, which uploads only what changed, makes a backup and allows rolling back. See `references/09-ssh-deployment.md`.

**Avoid uploading loose files by hand.** If there is no other way, upload new files first (`inc/...`), then `functions.php`, and last the templates that use its functions (`footer.php`, etc.). In any other order the site can show a fatal error while a file is missing. Purge the cache at the end.

## Theme repository
- Private for a client's or a specific project's theme. Public only for generic content (like this skill).
- `.gitignore` with `node_modules/`, working screenshots, zips, `.env` and `deploy.conf`.
- No credentials, login address or personal data in the history.
