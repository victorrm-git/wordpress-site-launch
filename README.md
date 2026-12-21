# wordpress-site-launch

A skill for Claude that guides the launch of a professional WordPress site from start to finish: domain, security, email, legal pages, custom theme, releases, SSH deployment and readiness for AI agents.

It comes from a real launch and includes the mistakes made along the way, so that they are not repeated.

## Contents
- [Install](#install)
- [Use](#use)
- [What the agent does, step by step](#what-the-agent-does-step-by-step)
- [Deploy over SSH](#deploy-over-ssh)
- [What each file is for](#what-each-file-is-for)
- [Requirements](#requirements)
- [Privacy](#privacy)

## Install
**Claude Code, all your sessions:**
```bash
git clone https://github.com/victorrm-git/wordpress-site-launch ~/.claude/skills/wordpress-site-launch
```
To update it: `git -C ~/.claude/skills/wordpress-site-launch pull`

**Claude Code, a single project:** clone it into `.claude/skills/wordpress-site-launch` inside the project.

**claude.ai:** upload a zip of this folder in the Skills section of the settings.

## Use
Ask Claude in your own words. For example:
- "Launch a WordPress site for my company."
- "Review the security of my WordPress site."
- "Set up SSH deployment for my theme."
- "Prepare my WordPress site for AI agents."

## What the agent does, step by step

The steps are in priority order. Claude handles the texts, the code and the checks. You act in your own panels and make the decisions.

| # | Priority | What Claude does | What you do | Result |
|---|---|---|---|---|
| 0. Start | Critical | Reads the lessons, asks about the site and creates the task list | Answer what the site is for and what you already have | A plan with the phases that apply |
| 1. Domain and hosting | Critical | Compares plans and explains each screen | Choose the plan and point the nameservers | Domain connected |
| 2. Installation | Critical | Guides a clean installation and its settings | Click through the hosting panel and wp-admin | Clean WordPress |
| 3. Security | Critical | Guides the single administrator, 2FA, login page and backups | Create the user, scan the QR code and save the codes | Protected access |
| 4. Email | High | Guides the mailbox, alias and SMTP | Create the mailbox and confirm that the tests arrive | Forms that reach the inbox |
| 5. Legal pages | High | Fills in the templates without inventing data | Provide the facts, review and publish | Legal notice and privacy policy |
| 6. Design | High | Prepares three styles and comparison images | Choose | Approved design |
| 7. Custom theme | High | Writes the theme: CSS, editable texts, secure form | Review it | Working theme |
| 8. Release | High | Raises the version and builds the zip; pushes after your confirmation | Install the zip and test it | Published version |
| 9. SSH deployment | Medium | Prepares the script and its settings | Create the key and run the deployments | Updates with one command, with backup and rollback |
| 10. AI agents | Optional | Adds Content-Signal, Markdown, llms.txt, MCP and WebMCP, and checks them | Decide what AI may do with your content; publish the pages | A site that assistants can read and cite |

The detail of every step is in the matching guide in [`references/`](references/). Claude never pushes a theme before you have tested it, never deploys for you, and asks before anything that cannot be undone.

## Deploy over SSH

`scripts/deploy.sh` uploads only the theme files that changed, checks the PHP before touching the site, makes a backup and purges LiteSpeed.

**Set it up once:**
1. Create a key with a passphrase: `ssh-keygen -t ed25519 -f ~/.ssh/<KEY_NAME>`
2. Add the **public** key (`<KEY_NAME>.pub`) to the SSH section of your hosting panel.
3. Add an alias to `~/.ssh/config`, based on [`ssh-config.example`](templates/deploy/ssh-config.example), with the IP, port and user from the panel.
4. Test it: `ssh my-site 'php -v'`
5. Copy `scripts/deploy.sh` to the root of your theme repository, along with [`deploy.conf.example`](templates/deploy/deploy.conf.example) renamed to `deploy.conf`. Fill it in and add it to `.gitignore`.

**Each time:**
```bash
git commit -am "Describe the change"   # only committed files are deployed
./deploy.sh --dry-run                  # see what would change, upload nothing
./deploy.sh                            # deploy, after confirming
./deploy.sh --rollback                 # only if something went wrong
```

The IP, port, user and key stay in `~/.ssh/` on your computer. Never put them in a repository or paste them into a chat. The full guide, with each step of the script and the common problems, is in [`references/09-ssh-deployment.md`](references/09-ssh-deployment.md).

## What each file is for

### Root
| File | What it is for |
|---|---|
| `SKILL.md` | What Claude reads when it loads the skill: rules, phases and way of working |
| `README.md` | This document, for people |
| `LICENSE` | MIT license |
| `.gitignore` | Keeps zips, `.env` and `deploy.conf` out of the repository |
| `.gitattributes` | Keeps the line endings the scripts need, also on Windows |

### `references/`: one guide per phase
| File | What it is for |
|---|---|
| `01-domain-hosting.md` | Choosing a plan and connecting the domain without cutting off email |
| `02-installation.md` | Clean WordPress and initial settings |
| `03-security.md` | Single administrator, 2FA, custom login page, backups |
| `04-email.md` | Mailbox, alias and SMTP, to keep the form out of spam |
| `05-legal.md` | How to use the legal templates and what changes by country |
| `06-design.md` | Choosing the design with options and avoiding the "AI look" |
| `07-custom-theme.md` | Theme structure, building blocks and quality checks |
| `08-release.md` | Versions, zip, user test and GitHub |
| `09-ssh-deployment.md` | SSH key and alias, deployment, rollback and common problems |
| `10-ai-agents.md` | Readiness for AI agents, and how to keep the cache from serving Markdown to visitors |
| `11-lessons.md` | Mistakes made and what saved time |

### `scripts/`: tools you run
| File | What it is for | Changes anything? |
|---|---|---|
| `build-theme-zip.sh` | Packages a theme into a zip for WordPress | Only creates the zip |
| `deploy.sh` | Deploys a theme over SSH, with `--dry-run` and `--rollback` | Yes, the theme on the server, after asking |
| `check-agents.sh` | Checks phase 10 on a live site | No, it only reads |

### `templates/deploy/`: deployment settings
| File | What it is for |
|---|---|
| `ssh-config.example` | Block for `~/.ssh/config` with the server alias |
| `deploy.conf.example` | Folders and pages that `deploy.sh` uses, without credentials |

### `templates/legal/`: texts to fill in
| File | What it is for |
|---|---|
| `legal-notice.md` | Who owns the site and its terms |
| `privacy-policy.md` | What data the form collects and visitors' rights (GDPR) |

### `templates/theme/`: code for the theme
Change the prefix `mytheme` to your own.

| File | What it is for |
|---|---|
| `enqueue.php` | Loads the CSS so that the cache never serves an old version |
| `customizer.php` | Texts and contact details editable in Appearance > Customize |
| `quote-form.php` | Processes the form: validation, anti-spam, PDF attachment and email |
| `quote-form.html` | The form's HTML, for `front-page.php` |
| `agents.php` | Everything in phase 10: Content-Signal, JSON-LD, Markdown, llms.txt, MCP, WebMCP and pages. Includes texts in English and Spanish |

## Requirements
- `build-theme-zip.sh`: bash, git and zip.
- `deploy.sh`: bash 4.4 or later, git, ssh and tar on your computer (Git Bash works on Windows); SSH access, bash, tar and the PHP command line on the server. WP-CLI is optional.
- `check-agents.sh`: bash and curl.

## Privacy
This repository is public and contains only generic material. Do not add passwords, recovery codes, login addresses, usernames, server IPs, SSH ports, keys or client data. The examples use placeholders such as `<SERVER_IP>` and `example.com`.

## License
MIT. See `LICENSE`.
