# 3. Security

- **Priority:** Critical. Do it before the site has real content or visitors.
- **Who acts:** the user, in wp-admin. Claude guides and never asks for passwords or codes.
- **Done when:** there is one administrator, 2FA works, the login page has moved and backups can be restored.

Use small, well-known plugins, **not the theme**: if the theme changes, security stays active.

## Step 1. One administrator, not called "admin"
WordPress does not let you rename a user. To end up with a single administrator:
1. If the user wants to keep their email on the new administrator, first change the email of "admin" to an alias (in Gmail, `name+admin@gmail.com` reaches the same mailbox) and confirm the link that arrives.
2. Users > Add New: a username that is hard to guess (not "admin", the person's name or the domain), a long generated password, Administrator role.
3. Log out, log in with the new user and **delete "admin", attributing its content** to the new user.

## Step 2. Two-factor authentication: "Two-Factor" plugin
1. Plugins > Add New > "Two-Factor" (WordPress.org Contributors) > install and activate.
2. In the plugin settings, **uncheck "Email"** as a method: it is less secure and, without SMTP, the code may never arrive. Keep Authenticator app and Recovery codes.
3. Users > Profile > Two-Factor Options: scan the QR code with an app (Google or Microsoft Authenticator) and confirm the code.
4. **Recovery codes:** save the profile first, then click "Generate". They appear on the same page and are not downloaded. If nothing shows up, purge the cache (LiteSpeed > Purge All), press Ctrl + F5 or use a private window.
5. Test: log out and back in. It must ask for the code.

## Step 3. Custom login page: "WPS Hide Login" plugin
1. Install and activate "WPS Hide Login".
2. Settings > General > bottom: "Login url" = a word only the user knows (without "login", "access" or "admin"). Redirection: 404.
3. Save the new address in the browser's favorites and in a password manager. **Never write it in the repository or in messages.**
4. Test in a private window: `/wp-admin` must fail; the new address must ask for username, password and code.
5. If it is forgotten: disable the plugin by renaming its folder in `wp-content/plugins` from the hosting's file manager.

## Step 4. Backups, updates and SSL
1. Check that the hosting makes daily backups and how to restore them.
2. Check that the certificate is active and that the site forces https.
3. Turn on automatic updates for WordPress and plugins.
4. Keep few plugins: each one is another way in. Delete the ones not in use; deactivating them is not enough.
