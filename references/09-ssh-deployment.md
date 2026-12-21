# 9. Deploy over SSH

- **Priority:** Medium. Set it up when the theme is already installed and will keep changing.
- **Who acts:** Claude prepares `deploy.sh` and `deploy.conf`. **The user creates the key, fills in `~/.ssh/config` and runs every deployment.**
- **Done when:** `./deploy.sh --dry-run` lists the files without errors and the first deployment finishes with every page answering 200.

`scripts/deploy.sh` compares the last commit with the server, uploads only the theme files that changed, checks them, makes a backup and purges LiteSpeed.

## What must stay private
The server IP, port, SSH user, key and passphrase live only on the user's computer, in `~/.ssh/`.
- Claude does not need them and must not ask for them. If the user pastes them, do not repeat them or write them to any file in the repository.
- The **private key** (the file without `.pub`) is never shared, uploaded or committed.
- `deploy.conf` has no credentials, but it does show the server's folders: keep it in `.gitignore`.

Values between `<` and `>` below are placeholders.

## Requirements
- **Server:** SSH access, `bash`, `tar` and the PHP command line. WP-CLI is optional: it purges LiteSpeed.
- **Computer:** `git`, `ssh`, `tar` and bash 4.4 or later. On Windows, use Git Bash. macOS ships an older bash: install a newer one first.
- The theme must already be installed on the site (phase 8).

## Set up SSH (once)

### Step 1. Create a key for this site
```bash
ssh-keygen -t ed25519 -f ~/.ssh/<KEY_NAME> -C "<COMMENT>"
```
Choose a passphrase when it asks. It creates two files: `<KEY_NAME>` (private) and `<KEY_NAME>.pub` (public).

### Step 2. Add the public key to the hosting
1. Show the public key and copy it: `cat ~/.ssh/<KEY_NAME>.pub`
2. In the hosting panel, turn on SSH access and add the key. In Hostinger: **Advanced > SSH Access > SSH Keys > Add SSH key**.
3. On the same page, find the IP, port and user for the next step.

### Step 3. Create the alias
Add the block from `templates/deploy/ssh-config.example` to `~/.ssh/config` and fill it in:
```
Host my-site
    HostName <SERVER_IP>
    Port <SSH_PORT>
    User <SSH_USER>
    IdentityFile ~/.ssh/<KEY_NAME>
    IdentitiesOnly yes
```
From then on, `ssh my-site` replaces all those details, and no script needs to know them. On macOS and Linux, protect the files: `chmod 700 ~/.ssh && chmod 600 ~/.ssh/config ~/.ssh/<KEY_NAME>`.

### Step 4. Test the connection
```bash
ssh my-site 'php -v | head -1; wp --version; ls domains'
```
The first time it asks to accept the server's fingerprint. Compare it with the one in the hosting panel, if it shows one, and answer `yes`. If SSH later warns that the fingerprint **has changed**, stop and check with the hosting before continuing.

### Step 5. Add the script to the theme repository
1. Copy `scripts/deploy.sh` to the root of the theme repository.
2. Copy `templates/deploy/deploy.conf.example` there as `deploy.conf` and fill in the alias, folders and pages to check.
3. Add `deploy.conf` to `.gitignore`, and `*.sh text eol=lf` to `.gitattributes`. Without the second one, Windows can change the line endings and bash fails.
4. Commit `deploy.sh`, `.gitignore` and `.gitattributes`.

## Deploy, in this order
Run everything from the theme repository. On Windows, in Git Bash.

1. **Commit the changes.** Only the last commit is deployed. A local commit is enough: pushing is not needed, so the user can test on the site first.
2. **Look before uploading:**
   ```bash
   ./deploy.sh --dry-run
   ```
   It only reads. Check that the list matches what changed.
3. **Deploy:**
   ```bash
   ./deploy.sh
   ```
   It shows the list again and asks. Answer `y`.
4. **Check the site** in a private window, on desktop and mobile. If the old version still shows, purge the CDN in the hosting panel: the script purges LiteSpeed but not the CDN.
5. **If something is wrong, go back:**
   ```bash
   ./deploy.sh --rollback
   ```
6. **Push** once the user confirms that it works.

| Command | What it does |
|---|---|
| `./deploy.sh --dry-run` | Compares with the server and uploads nothing |
| `./deploy.sh` | Shows the changes, asks and deploys |
| `./deploy.sh -y` | Deploys without asking |
| `./deploy.sh --rollback` | Restores the latest backup, after asking |
| `./deploy.sh --help` | Shows the help |

## What the script does
1. Reads `deploy.conf`. If theme files have uncommitted changes, it stops. Windows line endings alone do not count.
2. Loads the key in a temporary `ssh-agent`, so that the passphrase is asked only once. The agent closes at the end.
3. Compares each file in the commit with the server (MD5) and lists changed and new files. It also lists files that are only on the server, but **never deletes them**.
4. Asks for confirmation.
5. Uploads only those files to a temporary folder on the server.
6. Checks the PHP syntax there with the server's PHP. If there is an error, it stops **without touching the live theme**.
7. Saves a backup in `~/deploy-backups/`, outside the public web folder, and keeps the last 5.
8. Installs in a safe order: new files, `inc/` and `assets/`, `functions.php`, and last the templates. No visit finds a half-installed theme.
9. Purges LiteSpeed with WP-CLI, or warns if it cannot.
10. Opens the pages in `CHECK_PATHS`. If any does not answer 200, it warns and suggests `--rollback`.

**Rollback** restores the theme as it was before the last deployment and removes the files that deployment added. It always uses the most recent backup: running it twice does not go back two versions. It does not touch the database, plugins or uploads.

## Common problems

| Message or symptom | What to do |
|---|---|
| Nearly every file shows as `changed` the first time | Normal if the theme was uploaded by hand from Windows: the line endings differ. After the first deployment, only real changes show. If the server may have edits that are not in the repository, download a copy first |
| `Could not connect to 'my-site'` | Check the alias in `~/.ssh/config`, that the public key is in the hosting panel and that SSH access is on |
| `Permission denied (publickey)` | The key does not match: check `IdentityFile` and the key added to the panel |
| `The theme folder does not exist on the server` | Correct `THEME_DIR` in `deploy.conf` |
| `There are uncommitted changes in theme files` | Commit or discard them |
| `there are PHP syntax errors` | Fix the file it names. The site has not changed |
| `LiteSpeed cache could not be purged` | Purge from wp-admin: LiteSpeed Cache > Purge All |
| `/dev/fd/63: No such file or directory` | The hosting has no `/dev/fd`. The script already avoids it: if you edit the parts that run on the server, use temporary files instead of `<(...)` |
| `$'\r': command not found` | `deploy.sh` has Windows line endings: add the `.gitattributes` rule and check the file out again |
| The passphrase is asked in every run | Normal. To enter it once per terminal session: `eval "$(ssh-agent -s)"; ssh-add ~/.ssh/<KEY_NAME>` |

## If the key is lost or exposed
Delete the public key in the hosting panel straight away. Then create another key and repeat steps 1 to 4.
