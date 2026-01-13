# Quick Setup Guide

## Prerequisites Check

```bash
# Check PHP version (should be 8.2+)
php -v

# Check Composer
composer --version

# Check Node.js
node -v
npm -v

# Check Docker
docker --version
docker-compose --version
```

## Step-by-Step Setup

### 1. Install Dependencies

```bash
# PHP dependencies
composer install

# Node dependencies
npm install
```

### 2. Environment Setup

```bash
# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate
```

Edit `.env` file with your configuration:

```env
APP_NAME="Wallet System"
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=wallet_system
DB_USERNAME=root
DB_PASSWORD=your_password

BKASH_APP_KEY=your_bkash_app_key
BKASH_APP_SECRET=your_bkash_app_secret
BKASH_USERNAME=your_bkash_username
BKASH_PASSWORD=your_bkash_password
BKASH_BASE_URL=https://tokenized.sandbox.bka.sh/v1.2.0-beta
BKASH_CALLBACK_URL=http://localhost:8000/callback

GOTENBERG_URL=http://localhost:3000

CACHE_STORE=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

### 3. Database Setup

```bash
# Create database
mysql -u root -p -e "CREATE DATABASE wallet_system;"

# Run migrations
php artisan migrate
```

### 4. Start Docker Services

```bash
# Start Redis and Gotenberg
docker-compose up -d

# Verify services are running
docker ps
```

### 5. Build Frontend Assets

```bash
# Development mode (with hot reload)
npm run dev

# OR Production build
npm run build
```

### 6. Start Laravel Server

```bash
php artisan serve
```

The application will be available at `http://localhost:8000`

## Testing the Application

### 1. Register/Login
- Navigate to `http://localhost:8000`
- Register a new account or login

### 2. Create Agreement
- Enter a whitelisted phone number (e.g., 01929918378)
- Complete bKash OTP/PIN verification
- Agreement will be stored encrypted

### 3. Add Balance
- Enter amount to add
- Complete payment (no OTP needed with agreement)
- Balance will be updated

### 4. View Transactions
- Click "View History" button
- See paginated transaction list

### 5. Download Statement
- Click "Download Statement"
- PDF will be generated using Gotenberg

### 6. Process Refund
- Select a successful credit transaction
- Enter refund amount and reason
- Refund will be processed

## Troubleshooting

### Redis Connection Error
```bash
# Check if Redis is running
docker ps | grep redis

# Check Redis logs
docker logs wallet_redis

# Restart Redis
docker-compose restart redis
```

### Gotenberg Connection Error
```bash
# Check if Gotenberg is running
docker ps | grep gotenberg

# Check Gotenberg logs
docker logs wallet_gotenberg

# Restart Gotenberg
docker-compose restart gotenberg
```

### Database Connection Error
- Verify MySQL is running
- Check database credentials in `.env`
- Ensure database exists: `mysql -u root -p -e "SHOW DATABASES;"`

### Frontend Not Loading
- Run `npm run build` or `npm run dev`
- Check browser console for errors
- Verify Vite is running if using `npm run dev`

## Production Deployment

1. Set `APP_ENV=production` and `APP_DEBUG=false` in `.env`
2. Run `php artisan config:cache`
3. Run `php artisan route:cache`
4. Run `npm run build` for production assets
5. Configure web server (Nginx/Apache) to serve the application
6. Ensure Redis and Gotenberg are accessible
7. Set up SSL certificate for HTTPS

## Notes

- For sandbox testing, use whitelisted phone numbers
- OTP is always `123456` in sandbox
- PIN is always `12121` in sandbox
- Agreement tokens are encrypted at rest
- Redis locks prevent double-submissions
- All transactions are logged for audit
