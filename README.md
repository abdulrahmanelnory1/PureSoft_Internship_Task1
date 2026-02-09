# MyBlog - A Simple PHP Blog Application

A dynamic blog platform designed with PHP and MySQL, featuring a sleek, user-friendly interface. It enables publishing, interactive commenting, and smooth content management for a modern, engaging reader experience.

## Features

 **Core Features**
- **User Authentication**: Secure login and registration system
- **Post Management**: Create, edit, and delete your blog posts
- **Comments System**: Add nested/threaded comments to posts
- **Comment Management**: Edit and delete your own comments
- **Public Feed**: View all posts from all users
- **Session Management**: Secure session handling with logout functionality
- **Responsive Design**: Mobile-friendly interface with gradient styling

## Tech Stack

- **Backend**: PHP 7.0+
- **Database**: MySQL/MariaDB
- **Frontend**: HTML5, CSS3, JavaScript
- **Icons**: Font Awesome 6.4.0
- **CSS Framework**: Bootstrap 5.3.0
- **Architecture**: MVC-style with procedural PHP

## Requirements

- PHP 7.0 or higher
- MySQL 5.7 or higher
- Apache Web Server
- XAMPP (for local development)

### 2. Start the Application

## Project Structure

```
blog/
├── Auth/
│   ├── login.php          # User login page
│   ├── register.php       # User registration page
│   └── logout.php         # Session logout handler
├── config/
│   └── database.php       # Database connection
├── index.php              # Dashboard (user's own posts)
├── home.php               # Public feed (all posts)
├── README.md              # Project documentation
└── .gitignore            # Git ignore file
```

## Usage

### Dashboard (index.php)
- **View Your Posts**: All your published posts are displayed in reverse chronological order
- **Create Post**: Click "Create New Post" to write a new blog post
- **Edit Post**: Click the edit (pencil) icon on any of your posts
- **Delete Post**: Click the delete (trash) icon to remove a post
- **Comments**: View, edit, and delete comments on your posts

### Public Feed (home.php)
- **Browse All Posts**: View posts from all users
- **Read Comments**: See comments and replies on posts
- **Add Comments**: Post your own comments on any post
- **Reply to Comments**: Reply directly to specific comments

## Features in Detail

### Post Management
- **Create**: Add new posts with title and content
- **Edit**: Update any of your posts inline
- **Delete**: Remove posts (cascading delete - removes all comments)
- **Display**: Posts show author, creation date, and comment count

### Comment System
- **Nested Comments**: Reply to specific comments (threaded discussion)
- **Edit Comments**: Update your comments after posting
- **Delete Comments**: Remove your comments
- **Indentation**: Visual hierarchy for nested replies
- **Author Info**: See who commented and when

### Authentication
- **Secure Login**: Session-based authentication
- **Registration**: New user sign-up with validation
- **Logout**: Properly destroys session and redirects to login
- **Session Protection**: Pages require authentication

## File Descriptions

| File | Purpose |
|------|---------|
| `index.php` | User dashboard showing own posts and comments |
| `home.php` | Public feed showing all posts from all users |
| `Auth/login.php` | User login form |
| `Auth/register.php` | User registration form |
| `Auth/logout.php` | Session destruction and logout |
| `config/database.php` | Database connection credentials |
| `README.md` | Project documentation |"# PureSoft_Internship_Task1" 
