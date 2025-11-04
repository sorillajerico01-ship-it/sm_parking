# SM Parking Management System

A comprehensive parking management system for SM City General Santos, built with PHP and MySQL.

## Features

- **Multi-role Access Control**: Admin, Manager, Attendant, and Guard roles
- **Parking Slot Management**: Floor, Zone, and Slot-based parking organization
- **Vehicle Tracking**: Real-time vehicle entry and exit tracking
- **Transaction Management**: Complete parking transaction history
- **Penalty System**: Fine management and payment tracking
- **Activity Logging**: Comprehensive audit trail of all system activities
- **ALPR Integration**: Automatic License Plate Recognition support
- **Dashboard Analytics**: Real-time statistics and reporting

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- XAMPP (for local development)

## Installation

1. Clone the repository:
   ```bash
   git clone https://github.com/yourusername/sm_parking.git
   cd sm_parking
   ```

2. Set up the database:
   - Import `database/schema.sql` to create the database structure
   - Import `database/sample_data.sql` for sample data (optional)

3. Configure database connection:
   - Update `config/database.php` with your database credentials
   - Or set environment variables: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`

4. Start your web server and access the application

## Default Credentials

### Admin
- Username: `Juan Dela Cruz` or `juan.delacruz@smcitygensan.ph`
- Password: `1234`

### Attendant
- Username: `John Doe` or `09171234567`
- Password: `1234`
- Run `seed_attendant_user.php` in browser to create

### Guard
- Username: `John Guard` or `09175551234`
- Password: `1234`
- Run `seed_guard_user.php` in browser to create

## Project Structure

```
sm_parking/
├── admin/          # Admin panel
├── attendant/      # Attendant interface
├── guard/          # Guard ticketing system
├── config/         # Configuration files
├── database/       # Database schema and migrations
└── index.php       # Main login page
```

## Database Schema

See `database/README.md` for detailed database documentation.

## License

This project is part of the SM City General Santos Parking Management System.

