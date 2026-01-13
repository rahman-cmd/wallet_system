# Wallet Integration Architecture

A resilient wallet system using bKash Tokenized Checkout with Laravel backend and Vue.js frontend.

## Features

- ✅ **Secure Authentication** - Laravel Sanctum API authentication
- ✅ **i18n Support** - English and Bangla language support with persistence
- ✅ **Agreement Binding** - Create and store encrypted bKash agreements
- ✅ **Balance Injection** - Add balance with Redis atomic locks to prevent double-submissions
- ✅ **Refund Logic** - Partial refund support with transaction tracking
- ✅ **Transaction History** - Paginated transaction history with Vue.js
- ✅ **PDF Statements** - Generate PDF statements using Gotenberg service
- ✅ **Docker Support** - Redis and Gotenberg services via Docker

## Tech Stack

- **Backend**: Laravel 11 (PHP 8.2+)
- **Frontend**: Vue.js 3 with Vue Router
- **Styling**: Tailwind CSS
- **Database**: MySQL 8.0
- **Cache/Locks**: Redis (Docker)
- **PDF Generation**: Gotenberg (Docker)
- **Authentication**: Laravel Sanctum

## Architecture Decisions

### 1. Authentication & Security
- **Laravel Sanctum** for API token authentication
- Wallet agreement tokens are **encrypted at rest** using Laravel's Crypt facade
- User-scoped wallet operations ensure data isolation

### 2. Atomic Transactions & Idempotency
- **Redis locks** using Laravel's Cache::lock() to prevent double-submissions
- Database transactions ensure atomicity for balance updates
- Payment operations are locked per user during processing

### 3. Localization
- Laravel's built-in localization system with JSON/PHP files
- Language preference stored in user model and localStorage
- Supports English (en) and Bangla (bn)

### 4. PDF Generation
- **Gotenberg** microservice for high-fidelity PDF generation
- HTML template rendered server-side with transaction data
- No DOMPDF dependency as per requirements

## Installation

### Prerequisites

- PHP 8.2 or higher
- Composer
- Node.js and npm
- MySQL 8.0
- Docker and Docker Compose (for Redis and Gotenberg)

### Step 1: Clone and Install Dependencies

```bash
# Install PHP dependencies
composer install

# Install Node dependencies
npm install
```

### Step 2: Environment Configuration

Copy `.env.example` to `.env` and configure:

```bash
cp .env.example .env
php artisan key:generate
```

Update `.env` with your database and bKash credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=wallet_system
DB_USERNAME=root
DB_PASSWORD=your_password

BKASH_APP_KEY=your_app_key
BKASH_APP_SECRET=your_app_secret
BKASH_USERNAME=your_username
BKASH_PASSWORD=your_password
BKASH_BASE_URL=https://tokenized.sandbox.bka.sh/v1.2.0-beta
BKASH_CALLBACK_URL=http://localhost:8000/callback

GOTENBERG_URL=http://localhost:3000

CACHE_STORE=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

### Step 3: Database Setup

```bash
# Create database
mysql -u root -p -e "CREATE DATABASE wallet_system;"

# Run migrations
php artisan migrate
```

### Step 4: Start Docker Services

```bash
# Start Redis and Gotenberg
docker-compose up -d
```

### Step 5: Build Frontend Assets

```bash
# Development
npm run dev

# Production
npm run build
```

### Step 6: Start Laravel Server

```bash
php artisan serve
```

The application will be available at `http://localhost:8000`

## API Endpoints

### Authentication
- `POST /api/register` - Register new user
- `POST /api/login` - Login user
- `POST /api/logout` - Logout user (requires auth)
- `GET /api/user` - Get authenticated user (requires auth)

### Language
- `POST /api/language/switch` - Switch language (requires auth)

### Wallet
- `GET /api/wallet` - Get wallet information (requires auth)
- `POST /api/wallet/agreement/create` - Create bKash agreement (requires auth)
- `POST /api/wallet/agreement/execute` - Execute agreement (requires auth)
- `POST /api/wallet/balance/add` - Add balance (requires auth)
- `POST /api/wallet/payment/execute` - Execute payment (requires auth)
- `POST /api/wallet/refund` - Process refund (requires auth)

### Transactions
- `GET /api/transactions` - Get transaction history (requires auth)
- `GET /api/transactions/statement/download` - Download PDF statement (requires auth)

## Usage Flow

### 1. User Registration/Login
- Register a new account or login with existing credentials
- Language preference is stored and persisted

### 2. Create Agreement
- Enter phone number (must be whitelisted for sandbox)
- System creates bKash agreement
- User completes OTP/PIN verification on bKash
- Agreement ID is encrypted and stored

### 3. Add Balance
- Enter amount to add
- System creates payment with agreement (no OTP needed)
- Redis lock prevents double-submissions
- Balance is updated atomically on success

### 4. View Transactions
- Paginated transaction history
- Filter by type (credit/debit/refund) and status
- View transaction details

### 5. Download Statement
- Click "Download Statement" button
- Gotenberg generates PDF from transaction data
- PDF is downloaded to user's device

### 6. Process Refund
- Select a successful credit transaction
- Enter refund amount (partial refunds supported)
- Provide refund reason
- System processes refund and updates balance

## Docker Services

### Redis
- **Port**: 6379
- **Purpose**: Cache and distributed locks
- **Volume**: Persistent data storage

### Gotenberg
- **Port**: 3000
- **Purpose**: PDF generation from HTML
- **Endpoint**: `/forms/chromium/convert/html`

## Testing with bKash Sandbox

### Whitelisted Numbers
- 01929918378
- 01619777283
- 01619777282
- 01823074817
- 01770618575

### Test Credentials
- **OTP**: 123456
- **PIN**: 12121

## Project Structure

```
invtask/
├── app/
│   ├── Http/
│   │   └── Controllers/
│   │       ├── AuthController.php
│   │       ├── LanguageController.php
│   │       ├── TransactionController.php
│   │       └── WalletController.php
│   ├── Models/
│   │   ├── Transaction.php
│   │   ├── User.php
│   │   └── Wallet.php
│   └── Services/
│       ├── BkashService.php
│       └── GotenbergService.php
├── config/
│   ├── services.php
│   └── ...
├── database/
│   └── migrations/
├── resources/
│   ├── js/
│   │   ├── components/
│   │   ├── views/
│   │   └── stores/
│   ├── lang/
│   │   ├── en/
│   │   └── bn/
│   └── views/
├── routes/
│   ├── api.php
│   └── web.php
└── docker-compose.yml
```

## Security Considerations

1. **Encryption**: Agreement tokens are encrypted at rest using Laravel's encryption
2. **Atomic Locks**: Redis locks prevent race conditions in payment processing
3. **User Scoping**: All wallet operations are scoped to authenticated user
4. **Input Validation**: All API endpoints validate input data
5. **CSRF Protection**: Laravel's built-in CSRF protection for web routes

## Error Handling

- API errors return JSON responses with appropriate HTTP status codes
- Frontend displays user-friendly error messages
- Server-side logging for debugging (Laravel logs)

## Future Enhancements

- Webhook support for bKash callbacks
- Automated reconciliation jobs
- Transaction export (CSV/Excel)
- Multi-currency support
- Admin dashboard

## License

MIT License

## Author

TestAg Systems - Laravel Test Project
