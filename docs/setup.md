# Setup and deployment

## Environments

| Environment | Deploys from | How |
| --- | --- | --- |
| Dev | `main` | Automatic, via GitHub Actions on every merge |
| Staging | manual | Joseph, via WP Engine copy or manual run |
| Production | manual | Joseph, after ChangeLine approval |

## One-time setup for the Dev deploy

1. In WP Engine, add an SSH key for GitHub Actions (User Portal > Profile > SSH Keys). Use a new key just for this repo.
2. In GitHub, go to **Settings > Environments**, create an environment named `dev`, and add:
   - Secret `WPE_SSHG_KEY_PRIVATE`: the private half of that key.
   - Variable `WPE_DEV_ENV`: the WP Engine environment name (Dev is `tcmhanext`, https://tcmhanext.wpenginepowered.com).
3. On the Dev site, install and activate **Hello Elementor** (parent theme), **Elementor**, and **Elementor Pro**.
4. Merge to `main` (or run the workflow by hand from the Actions tab). Then activate the **TCMHA** theme and the **TCMHA Core** plugin in WP admin.

The deploy only adds or updates files from this repo. It never deletes other plugins, themes, or uploads.

## Elementor

- Build with **Atomic (V4) elements only**. The Elementor MCP can only edit V4 layouts.
- Define colors, type, and spacing as Elementor global variables using the same names as `themes/tcmha-child/assets/css/tokens.css`.
- Connect the Elementor MCP on Dev only (Elementor > Elementor MCP). Never paste the setup prompt or config in chat: it contains a live Application Password.
- `.mcp.json` points Claude at the Dev MCP endpoint without credentials. The `Authorization: Basic ...` value lives only in the Claude cloud environment as a **network secret** for host `tcmhanext.wpenginepowered.com`, so it never enters the repo.
- Use a dedicated WordPress user for the MCP (Editor or Administrator on Dev only), so its Application Password can be revoked without affecting anyone's login.

## Pre-launch visitor gate

`tcmha-core/includes/visitor-gate.php` keeps the build private until launch:

- Logged-in editors and administrators see every page.
- A page with a WordPress password (Page settings > Visibility > Password protected) can be opened by anyone who has the link and the password. The stakeholder progress page works this way.
- Everyone else is redirected to the published page with the slug `coming-soon`.

It is on unless the site's home URL is `tcmha.org` or `www.tcmha.org`, so it lifts by itself when the domain moves to the new site at launch. (WP Engine Dev did not report a non-production environment type, so that check can't be used.) To force it on or off, set `define( 'TCMHA_VISITOR_GATE', true );` (or `false`) in `wp-config.php`. **Check at launch that the public can see the site.**

## WordPress admin look and feel

Lives in `tcmha-core/includes/admin-brand.php` with `assets/css/admin.css` and `admin-colors.css`. No third-party plugins.

- **Login page:** TCMHA mark and name, Lexend, pill buttons, and a "Need help right now? Call or text 988 / Call 911" box.
- **Colors:** a "TCMHA" admin color scheme (light lavender menu, purple toolbar). It is the default for anyone still on WordPress's default scheme; people can pick another under Profile.
- **Buttons and fields:** WordPress buttons are pills that match the site's `tcmha-btn-primary` and `tcmha-btn-outline`. Focus rings use `color-focus` (#1A5FB4).
- **Simple admin:** on by default for everyone who is not an administrator. Hides Comments, Tools, Templates, Appearance, Plugins, Users, Settings, Elementor settings, and update notices. Administrators can preview it under Profile > Simple admin. Hiding a menu does not change what anyone is allowed to do.
- **Sidebar groups:** Dashboard / content (Pages, Organizations, Services, Events, Learn items, Glossary, Polls, Meeting polls, Posts, Media, Comments) / design (Elementor, Templates, Appearance) / plugin tools (anything a plugin adds) / site management (Users, Plugins, Tools, Settings), with a divider between groups. New plugin menus land in the plugin tools group automatically.
- **Dashboard:** a welcome box with quick links (only the ones the person can use) and a "Waiting for review" box listing pending items of every content type. WordPress news and Quick Draft are removed.
- **Footer:** "Need help?" with the site's admin email. Change it with the `tcmha_admin_support_email` filter.

## Organizer dashboard (/dashboard/)

Lives in `tcmha-core/includes/dashboard.php` (framework, roles, routing), `templates/dashboard.php`, `assets/css/dashboard.css`, and `assets/js/dashboard.js`. Each tool has its own file; the first is `includes/dashboard-polls.php`.

- **Who:** anyone with the `tcmha_use_dashboard` capability. Administrators and editors have it. For people who only run tools, add a user with the **Organizer (dashboard only)** role: they land on /dashboard/ after logging in, get no WordPress toolbar, and are sent back to the dashboard if they open WP admin (uploads, form actions, and Profile still work). Logged-out visitors are sent to the login page.
- **Polls tool:** list of both poll types with status and answer counts, start a poll or a meeting poll, set it up, publish, copy the link, see answers, and run the same actions as WP admin (close, reopen, pick a time, email the tally or invites, download, delete answers, delete the poll). The forms are the same boxes as the WP admin screens and save through the same code.
- **Poll capabilities:** both poll types use their own capabilities (`edit_tcmha_polls`, `publish_tcmha_polls`, ...), not the blog post ones. Organizers can see and edit every poll, not only their own.
- **Adding a tool:** add an entry with the `tcmha_dashboard_tools` filter (keys documented on `tcmha_dashboard_tools()`). It gets /dashboard/<slug>/..., a home card, and a menu link.
- **Setup runs once** per `TCMHA_DASHBOARD_SETUP_VERSION` (roles, capabilities, rewrite flush). Bump it when any of those change.

## Content types, fields, and tags

Lives in `tcmha-core/includes/`: `content-types.php`, `fields.php`, `taxonomies.php`, and `content-setup.php` (starter tags, runs once per `TCMHA_CONTENT_SETUP_VERSION`).

- **Organization** (`tcmha_organization`, /find-help/name/), **Service**, and **Location** are linked. Services and locations have no page of their own; their links go to the organization. **Event**, **Learn item** (`tcmha_resource`), and **Glossary** are public too. **Correction** is private.
- **Linking fields:** a service has `tcmha_organization` (one id) and `tcmha_locations` (one meta row per id). A location has `tcmha_organization`.
- **Private fields** have keys that start with `_tcmha_` (member contacts, owner, review date, import notes). They are not in the REST API and Elementor doesn't offer them as dynamic content. Never print them on a public page.
- **Tags:** the nine shared sets, plus Insurance accepted and Specialties on services. **Collections** are staff only: never shown, and hidden from public REST output.

## Importing records from the old site

`tools/import-records.py` sends converted records to the site as drafts. Administrators only, and it stops working at launch (when the visitor gate turns off). **Never commit the records file: this repository is public and the file holds contact names.**

- Running it again updates records by key. Anything staff have edited, published, or trashed is left alone.
- `--undo` says what would be removed; `--undo --confirm` removes that batch's untouched drafts, pictures, and tags for good.

## Site templates (Elementor Theme Builder)

Built December 20, 2026 on Dev through the Elementor MCP, with Atomic (V4) elements and the `tcmha-` global classes and variables only. Find them under **Templates > Theme Builder**.

| Template | ID | Shows on |
| --- | --- | --- |
| TCMHA Header | 91 | Every page except Canvas pages |
| TCMHA Footer | 92 | Every page except Canvas pages |
| TCMHA Page | 103 | All pages except 41, 50, 76 (Canvas): title band + page content |
| TCMHA News post | 104 | Posts: title, date, body, "More news" (3 newest, not this one) |
| TCMHA Resource | 105 | Resources: title, summary, body, "More to read" |
| TCMHA Organization profile | 106 | Organizations: title, summary, "Last checked", body, crisis box, back link |
| TCMHA Glossary term | 107 | Glossary words |
| TCMHA Listing (all archives) | 108 | Every archive: News, Learn items, Glossary, and tag pages (title + tag description as the intro + 12 cards + Previous/Next) |
| TCMHA Search results | 109 | Search results |
| TCMHA Page not found | 110 | 404 |

New global classes: `tcmha-nav-link`, `tcmha-footer-link`, `tcmha-footer-heading`, `tcmha-page-header`, `tcmha-stack`, `tcmha-crisis-numbers`.

Rules that came out of building these:

- **Crisis numbers:** never type them. Add an Atomic Paragraph (tag `span`), set its text to the **Shortcode** dynamic tag with `[tcmha_crisis_numbers]`, and give it the `tcmha-crisis-numbers` class. The list comes from `tcmha_crisis_actions()` in TCMHA Core, the same source as the crisis bar.
- **Landmarks:** Elementor already wraps the header and footer in `<header>` and `<footer>`, so their inner containers use `div`. Each single, archive, search, and 404 template's outer container uses `main`. Only the header menu is a `nav`.
- **Skip link:** TCMHA Core prints "Skip to main content" before the crisis bar and its target right after the header.
- **Menu:** the header menu is five Atomic buttons (no WordPress menu, no script). On phones it wraps onto two lines. Change links in the header template.
- **Pages that need their own design** (for example Home): either use the Elementor Canvas or Full Width layout, or add `exclude/singular/page/<id>` to the TCMHA Page template's conditions.
- Elementor's signed preview links can show an older copy of a page's content. Check pages logged in.
