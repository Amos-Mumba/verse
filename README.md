# Verse

A minimalist poetry platform where author names are hidden by default.  
Readers experience poems without bias, then choose to reveal the writer.

Built with PHP · MySQL · Vanilla JavaScript

---

## Quick Setup (XAMPP)

### 1. Place the project
Copy `verse-prod/` into your XAMPP `htdocs` directory:
```
C:\xampp\htdocs\verse-prod\
```

### 2. Create the database
In phpMyAdmin or from terminal:
```sql
CREATE DATABASE verse CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3. Run the installer
```bash
mysql -u root -p verse < database/install.sql
```
One command. Creates all tables and loads demo content.

### 4. Configure environment
Copy `.env.example` to `.env` and fill in your values:
```ini
DB_HOST=127.0.0.1
DB_NAME=verse
DB_USER=root
DB_PASS=         # blank for default XAMPP
APP_ENV=local    # shows error traces in development
```

### 5. Enable mod_rewrite
In `httpd.conf`, ensure `AllowOverride All` is set for your htdocs directory.
The `.htaccess` handles all URL routing.

### 6. Open the site
```
http://localhost/verse-prod/
```

---

## Demo Accounts (local development only)

All demo passwords: **password123**

| Email | Role |
|-------|------|
| creator@verse.local | Creator (admin) |
| elara@verse.local | User |
| leah@verse.local | User |
| milo@verse.local | User |
| jonah@verse.local | User |

Demo credentials are shown on the login page only when `APP_ENV=local`.  
They are never shown in production.

---

## Environment Modes

**`APP_ENV=local`** (development)
- Full error traces displayed
- Email verification auto-completes (no SMTP needed)
- Demo credentials shown on login page

**`APP_ENV=production`**
- Errors logged to `storage/logs/error.log`, never shown to users
- Email verification requires SMTP
- Clean 500 error page

---

## Features

| Feature | Description |
|---------|-------------|
| **Blind Read** | Author hidden by default; revealed on request |
| **Read Count** | Counted only after author reveal, once per user |
| **Slow Read** | Animated stanza-by-stanza with optional audio |
| **Unfinished Room** | Open poems for collaborations, with approval flow |
| **Archive Letters** | Notes sealed 30 days, then public |
| **Mood System** | 9 moods + custom moods with colour and image |
| **Drafts** | Save privately, publish when ready |
| **Messages** | Direct user-to-user messaging |
| **Creator Dashboard** | Poem/user management, mood settings, reports |

---

## Audio for Slow Read

Paste any supported link in the "Add Sound" field when writing:

| Source | Example URL pattern |
|--------|-------------------|
| MP3/WAV/OGG | `https://example.com/audio.mp3` |
| SoundCloud | `https://soundcloud.com/artist/track` |
| YouTube | `https://www.youtube.com/watch?v=ID` |

**Spotify is not supported.** Its embed API does not allow reliable audio sync.

For best synchronisation, use a direct `.mp3` link.

---

## Image Links

All image fields (poem image, profile cover, mood image) accept direct image URLs:
`.jpg` `.jpeg` `.png` `.webp` `.gif` `.avif`

**Google image links will not work.** They redirect to an HTML page, not the image.  
To get a direct URL: right-click the image → "Open image in new tab" → copy that URL.

---

## Database

One canonical file manages the full database:
```
database/install.sql
```
Run it once. Contains schema + demo data. Safe to re-run (drops and recreates).

`database/schema.sql` and `database/seed.sql` are kept for reference only.

---

## Security

- All POST forms are CSRF-protected
- All SQL uses prepared statements
- Passwords hashed with bcrypt (cost 12)
- Sessions use `HttpOnly` + `SameSite=Lax`
- Session ID regenerated on login
- Rate limiting on comments, follows, reports, publishing, messages
- Private IP ranges blocked on media validation (SSRF prevention)
- `.env` blocked by `.htaccess` (never served to browser)
- `config/`, `database/`, `views/` directories blocked
- Errors never exposed to users in production

---

## Scalability

XAMPP is for local development only.

On **shared hosting**, Verse may handle small traffic with standard PHP limits.

On a properly configured **VPS or cloud server** with indexed database queries, pagination, opcode caching (OPcache), and optimised media handling, Verse can support thousands of users.

Actual capacity depends on hosting resources, database size, traffic patterns, caching, and media usage. All feed queries are paginated (20 poems per page) and use indexed columns.

---

## Email Verification, Password Reset, and Promotions

The database includes `users.email_verified_at` and `users.email_verify_token`.

To enable production email flows, configure SMTP in `.env`:
```ini
SMTP_HOST=smtp.yourprovider.com
SMTP_PORT=587
SMTP_USER=your@email.com
SMTP_PASS=yourpassword
SMTP_FROM=noreply@verse.local
SMTP_FROM_NAME=Verse
SMTP_SECURE=tls
```

Without SMTP, `APP_ENV=local` auto-verifies accounts for development and writes verification/reset links to `storage/logs/mail.log`.  
In production, configure SMTP before opening registration so verification, password reset, promotional emails, and unsubscribe links work correctly.

---

## Project Structure

```
verse-prod/
├── index.php              Single-file router (all routes)
├── .env.example           Environment template (copy to .env)
├── .htaccess              URL routing + security rules
├── config/
│   ├── database.php       PDO connection
│   ├── helpers.php        All helper functions
│   └── media.php          Media classification (URL type detection)
├── views/                 PHP view files (one per page)
├── assets/
│   ├── css/style.css      Design system
│   ├── js/app.js          All frontend interactions
│   └── img/               SVG placeholders
├── database/
│   ├── install.sql        ← USE THIS (schema + seed)
│   ├── schema.sql         Reference only
│   └── seed.sql           Reference only
├── storage/logs/          Error logs (production)
└── uploads/avatars/       User-uploaded images
```
