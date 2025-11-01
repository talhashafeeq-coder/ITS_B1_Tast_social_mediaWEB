## Social App (PHP)

Simple, production-ready social media web app built with PHP, HTML, CSS, JavaScript, Bootstrap, and MySQL. No frameworks required.

### Highlights
- **Auth**: Register, Login, Logout
- **Feed**: Create, edit, delete posts; rich composer (text, media, feelings, topics)
- **Reactions**: Like, Heart, Angry, Laugh, Wow, Sad (one active reaction per user per post)
- **Comments**: Add and list comments per post
- **Profiles**: View/edit profile, avatar support
- **Messaging**: User-to-user messaging UI
- **Responsive UI**: Bootstrap 5 + Bootstrap Icons

## Tech Stack
- **Backend**: PHP 7.4+ (sessions, mysqli prepared statements)
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5
- **Server**: Apache (XAMPP/WAMP/MAMP) or PHP built-in server

## Requirements
- PHP 7.4+
- MySQL 5.7+
- Apache or any PHP-capable web server
- A modern browser

## Quick Start
1) Place the project under your web root (e.g., XAMPP `htdocs`) as `social_app`.

2) Create the database and tables:
   - Visit: `http://localhost/social_app/config/setup_database.php`

3) Configure DB if needed:
   - Edit `config/database.php` and set host/user/password/database.

4) Launch the app:
   - Login page: `http://localhost/social_app/auth/login.php`
   - Default credentials after setup:
     - Username: `admin`
     - Password: `password123`

## Project Structure
```
social_app/
├── actions/                   # Backend endpoints (AJAX/form handlers)
│   ├── create_post.php        # Create new post (composer)
│   ├── delete_post.php        # Delete post
│   ├── edit_post.php          # Edit post
│   ├── get_posts.php          # JSON feed with reaction counts
│   ├── get_comments.php       # JSON list of comments (per post)
│   ├── get_session.php        # JSON session helper
│   ├── post_interactions.php  # Reactions + add comment
│   └── send_message.php       # Send message
├── auth/
│   ├── login.php              # Login
│   ├── logout.php             # Logout
│   └── register.php           # Registration
├── config/
│   ├── database.php           # DB connection (mysqli, sessions)
│   └── setup_database.php     # Auto-creates schema and seed
├── includes/
│   ├── navbar.php             # Top navigation
│   ├── profile.php            # Profile page partial
│   └── messages.php           # Messages UI partial
├── uploads/
│   ├── posts/                 # User-uploaded post media
│   └── profile_pictures/      # User avatars
├── index.php                  # Home feed
├── messages.php               # Messages page
├── profile.php                # Full profile page
├── search.php                 # User/post search
├── .gitignore                 # VCS hygiene (uploads content, OS, IDE, Frontend)
├── INSTALL.md                 # Extra install/troubleshooting notes
└── PROJECT_OVERVIEW.md        # Additional overview (legacy paths corrected here)
```

## Configuration
Edit `config/database.php` and set your credentials:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'social_media');
```

## Key Endpoints (server-side)
- `actions/create_post.php`: handle composer submissions (text/media/feeling/topic)
- `actions/edit_post.php`: update a post
- `actions/delete_post.php`: delete a post
- `actions/get_posts.php`: returns JSON feed with per-reaction counts
- `actions/post_interactions.php`: toggle reactions; add comment
- `actions/get_comments.php`: list comments for a post (JSON)
- `actions/send_message.php`: send a message
- `actions/get_session.php`: current session info (JSON)

## Data & Uploads
- Uploaded media live under `uploads/posts/` and `uploads/profile_pictures/`.
- The repository ignores file contents inside `uploads/` but keeps folders via `.gitkeep`.

## .gitignore (what stays out of Git)
- `uploads/*` (except `.gitkeep` placeholders)
- OS/IDE clutter (`.DS_Store`, `Thumbs.db`, `.idea/`, `.vscode/`)
- Optional: `Frontend/` (React/Vite removed) and `node_modules/`
- PHP vendor directories if you later add Composer (`vendor/`, `composer.lock`)

## Security Notes
- Passwords: `password_hash()` / `password_verify()`
- SQL injection mitigation: prepared statements
- XSS mitigation: `htmlspecialchars()` where appropriate
- Session-based auth; protected routes redirect to login

## Development Tips
- Start Apache & MySQL (XAMPP/WAMP/MAMP), visit `http://localhost/social_app/`
- Check PHP error logs if something goes wrong
- Ensure `uploads/` is writable by the web server

## Roadmap
- Pagination and infinite scroll on the feed
- Real-time updates via AJAX polling or websockets
- Notifications, follows, and improved search

## Contributing
Pull requests are welcome. Please open an issue to discuss major changes.

## License
Choose a license for your repository (e.g., MIT). Add a `LICENSE` file to clarify usage.

