# 🗳️ PHP Polling System

A modern, feature-rich polling system built with PHP and MySQL that allows users to create, manage, and participate in polls with real-time results and analytics.

## 🛠️ Technologies Used

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript
- **Framework**: Bootstrap 5.3.0
- **Icons**: Bootstrap Icons 1.10.0
- **Server**: Apache/Nginx (XAMPP/WAMP/LAMP)
- **Security**: CSRF Protection, Session Management, Input Sanitization

## 📋 Project Overview

The PHP Polling System is a comprehensive web application that enables organizations, communities, and individuals to create and manage polls efficiently. The system provides both public voting interfaces and administrative controls, making it suitable for various use cases from simple surveys to complex decision-making processes.

### Core Functionality
- **Poll Creation**: Easy-to-use interface for creating polls with multiple options
- **Voting System**: Secure voting mechanism with IP-based tracking
- **Real-time Results**: Live updates and visual representation of poll results
- **Admin Panel**: Comprehensive management interface for poll administrators
- **Responsive Design**: Mobile-friendly interface that works on all devices

## ✨ Key Features

### For Administrators
- **Dashboard Analytics**: Real-time statistics and voting activity
- **Poll Management**: Create, edit, activate/deactivate polls
- **Results Visualization**: Charts and detailed vote breakdowns
- **User Management**: Session handling and security controls
- **Export Options**: Print and CSV export functionality

### For Voters
- **Easy Voting**: Simple one-click voting process
- **Real-time Results**: See results immediately after voting
- **Mobile Responsive**: Vote from any device
- **Multiple Vote Support**: Configurable voting restrictions
- **Visual Feedback**: Progress bars and percentage displays

### Security Features
- **CSRF Protection**: Prevents cross-site request forgery attacks
- **Input Sanitization**: All user inputs are properly sanitized
- **Session Management**: Secure admin session handling
- **IP Tracking**: Prevents duplicate voting (configurable)
- **SQL Injection Protection**: Prepared statements for all database queries

## 👥 User Roles

### 1. **Administrators**
- **Access**: Full admin panel access
- **Capabilities**:
  - Create and manage polls
  - View detailed analytics
  - Export results
  - Manage system settings
  - Monitor voting activity

### 2. **Voters (Public Users)**
- **Access**: Public voting interface
- **Capabilities**:
  - View active polls
  - Cast votes
  - View real-time results
  - Access poll history

## 📁 Project Structure

```
polling-system/
├── 📂 admin/                 # Admin panel files
│   ├── index.php            # Admin dashboard
│   ├── login.php            # Admin authentication
│   ├── polls.php            # Poll management
│   ├── create-poll.php      # Create new polls
│   ├── edit-poll.php        # Edit existing polls
│   ├── view-results.php     # View poll results
│   └── logout.php           # Admin logout
├── 📂 assets/               # Static assets
│   ├── css/                 # Stylesheets
│   │   ├── style.css        # Main styles
│   │   └── admin.css        # Admin panel styles
│   ├── js/                  # JavaScript files
│   │   └── main.js          # Main JavaScript
│   └── images/              # Image assets
├── 📂 includes/             # Core PHP files
│   ├── bootstrap.php        # Application bootstrap
│   ├── config.php           # Configuration settings
│   ├── functions.php        # Utility functions
│   ├── Database.php         # Database connection class
│   ├── Admin.php            # Admin management class
│   ├── Poll.php             # Poll management class
│   └── Vote.php             # Voting system class
├── 📂 public/               # Public interface
│   ├── index.php            # Public homepage
│   ├── vote.php             # Voting page
│   └── results.php          # Results page
├── 📂 sql/                  # Database files
│   └── setup.sql            # Database setup script
├── index.php                # Main redirect file
├── README.md                # Project documentation

```

## 🚀 Setup Instructions

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- XAMPP, WAMP, or LAMP stack

### Installation Steps

1. **Download/Clone the Project**
   ```bash
   git clone https://github.com/noah-s-dev/polling-system.git
   cd polling-system
   ```

2. **Database Setup**
   - Create a new MySQL database named `polling_system`
   - Import the database structure:
   ```bash
   mysql -u root -p polling_system < sql/setup.sql
   ```

3. **Configuration**
   - Open `includes/config.php`
   - Update database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'polling_system');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   ```
   - Update the base URL:
   ```php
   define('BASE_URL', 'http://localhost/polling-system');
   ```

4. **File Permissions**
   - Ensure web server has read/write access to the project directory
   - Set appropriate permissions for log files (if any)

5. **Access the Application**
   - **Public Interface**: `http://localhost/polling-system/public/`
   - **Admin Panel**: `http://localhost/polling-system/admin/`
   - **Default Admin Credentials**: 
     - Username: `admin`
     - Password: `admin123`

## 📖 Usage

### For Administrators

1. **Login to Admin Panel**
   - Navigate to `/admin/`
   - Use default credentials or create new admin account

2. **Create a Poll**
   - Click "Create New Poll"
   - Enter poll title and description
   - Add poll options (minimum 2, maximum 10)
   - Set voting preferences (multiple votes, active status)
   - Save the poll

3. **Manage Polls**
   - View all polls in the polls list
   - Edit existing polls
   - Activate/deactivate polls
   - View detailed results and analytics

4. **Monitor Results**
   - Access real-time voting statistics
   - Export results in various formats
   - Track voting activity and trends

### For Voters

1. **Access Public Interface**
   - Navigate to `/public/`
   - Browse available active polls

2. **Cast Votes**
   - Click "Vote Now" on any poll
   - Select your preferred option
   - Submit your vote

3. **View Results**
   - See immediate results after voting
   - Access detailed breakdowns
   - View historical poll data

## 🎯 Intended Use

### Educational Institutions
- Student council elections
- Course feedback surveys
- Event planning decisions
- Academic research polls

### Business Organizations
- Employee satisfaction surveys
- Product preference testing
- Meeting scheduling
- Decision-making processes

### Community Groups
- Event planning
- Community decisions
- Volunteer coordination
- Feedback collection

### Non-Profit Organizations
- Member voting
- Event planning
- Survey research
- Community engagement

### Personal Use
- Family decision making
- Event planning
- Opinion gathering
- Simple surveys

---

# 📄 License

**License for RiverTheme**

RiverTheme makes this project available for demo, instructional, and personal use. You can ask for or buy a license from [RiverTheme.com](https://RiverTheme.com) if you want a pro website, sophisticated features, or expert setup and assistance. A Pro license is needed for production deployments, customizations, and commercial use.

**Disclaimer**

The free version is offered "as is" with no warranty and might not function on all devices or browsers. It might also have some coding or security flaws. For additional information or to get a Pro license, please get in touch with [RiverTheme.com](https://RiverTheme.com).
