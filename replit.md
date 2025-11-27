# Adept Play Web - Game Tournament Hosting Platform

## Overview
A PHP-based game tournament hosting website for BGMI, Free Fire, COD, and other mobile games. Features user registration, wallet system with UPI payments, tournament management, and admin panel.

## Current State
- Fully functional tournament hosting platform
- SQLite database (auto-created on first run)
- UPI wallet system with admin approval for deposits
- Admin panel for tournament and user management

## Default Credentials
- **Admin Login**: admin / admin123
- **Admin Panel URL**: /admin/login.php

## Project Structure
```
adept-play-web/
├── index.php              # Homepage - shows upcoming tournaments
├── login.php              # User login/registration
├── logout.php             # User logout
├── profile.php            # User profile management
├── wallet.php             # Wallet - add money, withdrawals
├── my_tournaments.php     # User's joined tournaments
├── common/
│   ├── config.php         # Database connection (SQLite)
│   ├── header.php         # User header
│   └── footer.php         # Footer
├── admin/
│   ├── index.php          # Admin dashboard
│   ├── login.php          # Admin login
│   ├── tournament.php     # Create/manage tournaments
│   ├── manage_tournament.php  # Room details & winner declaration
│   ├── deposits.php       # Approve/reject deposit requests
│   ├── withdrawals.php    # Process withdrawal requests
│   ├── users.php          # User management
│   ├── settings.php       # Admin settings (UPI ID)
│   └── common/
│       ├── header.php     # Admin header
│       └── footer.php     # Admin footer
└── database.sqlite        # SQLite database (auto-created)
```

## Database Tables
- **users**: User accounts with wallet balance
- **admin**: Admin accounts with UPI settings
- **tournaments**: Game tournaments with entry fees and prizes
- **participants**: Tournament registrations
- **transactions**: Wallet transaction history
- **deposits**: Deposit requests (pending/completed/failed)
- **withdrawals**: Withdrawal requests (pending/completed/failed)

## Key Features
1. **Tournament System**: Create tournaments, set entry fees, prize pools, manage room details
2. **Wallet System**: 
   - Users request deposits with UTR number
   - Admin verifies payment and approves
   - Users can request withdrawals to their UPI
3. **UPI Integration**: Manual verification system (no automatic payments)

## Recent Changes
- Nov 26, 2025: Converted from MySQL to SQLite for Replit compatibility
- Nov 26, 2025: Fixed wallet security - deposits now require admin approval
- Nov 26, 2025: Added deposit and withdrawal management pages for admin
- Nov 26, 2025: Fixed wallet balance auto-refresh - balance updates immediately after admin approves deposits

## Running the Project
The PHP built-in server runs on port 5000:
```bash
php -S 0.0.0.0:5000 -t adept-play-web
```

## User Preferences
- Dark theme UI using Tailwind CSS
- Mobile-responsive design
- Font Awesome icons
