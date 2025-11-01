# Social Media Platform - Project Overview

## 🎯 Project Summary

A complete, fully functional social media platform built with HTML, CSS, Bootstrap, and PHP - similar to Facebook!

## 📁 Project Structure

```
hhs/
├── actions/                    # Backend action handlers
│   ├── create_post.php        # Creates new posts
│   ├── edit_post.php          # Edits existing posts  
│   ├── delete_post.php        # Deletes posts
│   └── send_message.php       # Sends messages
│
├── auth/                      # Authentication system
│   ├── login.php              # Login page
│   ├── register.php           # Registration page
│   └── logout.php             # Logout script
│
├── config/                    # Configuration files
│   ├── database.php           # Database connection
│   └── setup_database.php     # Auto-create database
│
├── includes/                  # Reusable components
│   ├── navbar.php             # Navigation bar
│   ├── profile.php            # User profile page
│   └── messages.php           # Messaging interface
│
├── index.php                  # Main feed/home page
├── README.md                  # Detailed documentation
├── INSTALL.md                 # Installation guide
├── .htaccess                  # Apache configuration
└── .gitignore                 # Git ignore rules
```

## ✨ Key Features

### 🔐 Authentication
- Secure login system with password hashing
- User registration with validation
- Session management
- Protected pages

### 📝 Posts Management
- Create new posts
- Edit your own posts
- Delete your own posts
- View all posts in a feed
- Display user information with each post

### 👤 User Profiles
- View user profiles
- Edit your own profile
- Add bio information
- Display user's posts on profile

### 💬 Messaging System
- Message other users
- Chat interface with sent/received messages
- Message history
- Read status tracking

### 🎨 UI/UX Features
- Beautiful gradient designs
- Bootstrap 5 responsive layout
- Mobile-friendly interface
- Modern card-based design
- Icon integration (Bootstrap Icons)

## 🚀 Getting Started

### Prerequisites
- PHP 7.4+
- MySQL 5.7+
- Apache/XAMPP/WAMP/MAMP
- Modern web browser

### Quick Setup (3 Steps!)

1. **Setup Database**
   ```
   Visit: http://localhost/hhs/config/setup_database.php
   ```

2. **Login**
   ```
   Visit: http://localhost/hhs/auth/login.php
   Username: admin
   Password: password123
   ```

3. **Start Using!**
   - Create posts
   - Edit profile
   - Send messages

## 🔧 Configuration

### Database Settings
Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'social_media');
```

## 🛡️ Security Features

- ✅ Password hashing (bcrypt)
- ✅ SQL injection prevention (prepared statements)
- ✅ XSS protection (htmlspecialchars)
- ✅ Session-based authentication
- ✅ Input validation

## 📱 Pages Overview

1. **Login Page** (`auth/login.php`)
   - User authentication
   - Redirect to register

2. **Register Page** (`auth/register.php`)
   - Create new account
   - Form validation

3. **Home Feed** (`index.php`)
   - Create posts
   - View all posts
   - Edit/delete own posts

4. **Profile Page** (`includes/profile.php`)
   - View user info
   - Edit profile (modal)
   - View user's posts

5. **Messages Page** (`includes/messages.php`)
   - List of users
   - Chat interface
   - Send messages

## 🎨 Design Theme

- **Primary Color**: Purple gradient (#667eea to #764ba2)
- **Background**: Light gray (#f0f2f5)
- **Cards**: White with subtle shadows
- **Icons**: Bootstrap Icons

## 📊 Database Schema

### Users Table
- id (Primary Key)
- username (Unique)
- email (Unique)
- password (Hashed)
- full_name
- bio
- profile_picture
- created_at

### Posts Table
- id (Primary Key)
- user_id (Foreign Key)
- content
- image
- created_at
- updated_at

### Messages Table
- id (Primary Key)
- sender_id (Foreign Key)
- receiver_id (Foreign Key)
- message
- created_at
- is_read

## 🔄 Workflow

```
Login → Home Feed → Create Post
                 → Profile → Edit Info
                 → Messages → Chat
```

## 🎓 Learning Points

This project demonstrates:
- MVC-style architecture
- Session management
- Database CRUD operations
- Form handling
- Secure authentication
- Responsive design
- Modern PHP practices

## 📝 Future Enhancements

Possible additions:
- [ ] Image uploads
- [ ] Like/comment system
- [ ] Friend requests
- [ ] Real-time notifications
- [ ] Post sharing
- [ ] Hashtags
- [ ] Search functionality
- [ ] Dark mode

## 📞 Support

Check `README.md` for detailed documentation and `INSTALL.md` for troubleshooting.

## 📄 License

Open source for educational purposes.

---

**Built with ❤️ using PHP, HTML, CSS, and Bootstrap**

