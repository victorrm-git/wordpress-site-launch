---
name: wordpress-site-launch
description: Launch a professional WordPress site from start to finish (domain, hosting, installation, security, email, legal pages, custom theme and design, GitHub releases, SSH deployment, AI agent readiness). Use it when the user wants to create, redesign, secure, publish or deploy a WordPress site or a custom theme, set up SSH deployment or rollback for a theme, or prepare a site for AI agents (llms.txt, Markdown, MCP server, WebMCP, Content-Signal).
---

# Launch a WordPress site

Guide tested in a real launch: a one-page corporate site with a quote form, a custom theme and shared hosting (Hostinger), with the domain registered elsewhere. Phases are in priority order. Each one has a guide in `references/` with its steps, also in priority order.

## Rules that are never skipped

1. **Keep private data out of the repository, commits and public messages:** passwords, recovery codes, the custom login address, administrator usernames, SSH details (IP, port, user, keys) and the client's personal data. Do not ask for SSH credentials. If the user gives you any of this, do not repeat it.
2. **Wait for confirmation before steps that cannot be undone** (deleting users, changing DNS with active email, transferring domains). Explain the effect first.
3. **The user runs every deployment.** Prepare the commit and explain the command, but do not run `deploy.sh`, not even with `-y`. Always suggest `--dry-run` first.
4. **The user tests before anything is pushed to GitHub.** Deliver a zip or a local commit to deploy, and push only when they confirm that it works on their site.
5. **Do not request the Markdown version of a live home page** until `scripts/check-agents.sh` passes. With a misconfigured cache, the Markdown is saved and every visitor sees it instead of the site (see `references/10-ai-agents.md`).
6. **Never reuse a theme version number**, and load CSS with its modification date as version (see `references/07-custom-theme.md`). Reusing one made the cache serve old styles and broke the layout.
7. **Show options before applying design changes** (styles, photos, buttons): one comparison image with 3 or 4 variants and a recommendation. Apply only the chosen one.
8. **Guide the user screen by screen** when the action happens in their panel (hosting, WordPress, registrar): one screen per message, with the exact button names, and ask for a screenshot if something does not match.
9. **Use the right language.** Reply in the user's language, and write the site's texts in the language of its audience. The templates are in English: translate them.

## Phases, in priority order

| Phase | Priority | What is done | Guide and files |
|---|---|---|---|
| 1. Domain and hosting | Critical | Choose the plan, point the nameservers | `references/01-domain-hosting.md` |
| 2. Installation | Critical | Clean WordPress, initial settings | `references/02-installation.md` |
| 3. Security | Critical | One administrator, 2FA, custom login page, backups | `references/03-security.md` |
| 4. Email | High | Mailbox, alias, SMTP and form test | `references/04-email.md` |
| 5. Legal pages | High | Legal notice and privacy policy | `references/05-legal.md`, `templates/legal/` |
| 6. Design | High | Three styles to choose from, "AI look" review, iterations | `references/06-design.md` |
| 7. Custom theme | High | Structure, Customizer, secure form, CSS loading | `references/07-custom-theme.md`, `templates/theme/` |
| 8. Release | High | Version, zip, user test, GitHub | `references/08-release.md`, `scripts/build-theme-zip.sh` |
| 9. SSH deployment | Medium | SSH key and alias, `--dry-run`, deployment, `--rollback` | `references/09-ssh-deployment.md`, `scripts/deploy.sh`, `templates/deploy/` |
| 10. AI agents | Optional | Content-Signal, Markdown, llms.txt, MCP, WebMCP | `references/10-ai-agents.md`, `templates/theme/agents.php`, `scripts/check-agents.sh` |

Phases 3, 9 and 10 can also be applied on their own to an existing site.

## How to work

1. **Read `references/11-lessons.md`.**
2. **Ask** what the site is for (audience, goal, language), what domain and hosting the user already has, and whether they want a custom theme or an existing one. For an existing site, ask what is already done.
3. **Create a task list** (in Notion or wherever the user works) with the phases that apply, and mark what is done.
4. **Start with whatever unblocks the most:** usually pointing the DNS, which takes hours to propagate. Work on the design meanwhile.
5. **In each phase:** read its guide, do your part, guide the user through theirs, and check the "Done when" line before moving on.
6. **Before the site goes public,** check that phases 1 to 8 are done, or that the user has decided to leave something out.
7. **At the end,** summarize what was done, what is pending and how to update the site.
