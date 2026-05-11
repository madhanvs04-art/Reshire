# RESHIRE - AI-Powered Resume Search Platform

Complete frontend + PHP backend for startup hiring.

## Tech Stack

**Frontend:**
- HTML5, CSS3, JavaScript (ES6+)
- Tailwind CSS (CDN)
- Font Awesome icons
- Responsive design

**Backend:**
- PHP 7.4+ with PDO
- MySQL Database
- JWT Authentication
- Razorpay Payment Gateway
- REST API

## Quick Start

### 1. Import Database
```bash
mysql -u root -p < database/schema.sql
```

### 2. Configure
Copy `.env.example` to `.env` and update:
- DB_HOST, DB_NAME, DB_USER, DB_PASS
- JWT_SECRET (generate random string)
- RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET

### 3. Start Server
```bash
php -S localhost:8000
```
Visit: http://localhost:8000

### 4. Test API
Open: http://localhost:8000/api/test.html

## Project Structure

```
Reshire/
├── index.html                 # Landing page
├── auth/                      # Login, register, forgot password
├── dashboard/                 # Main app pages
│   ├── dashboard.html        # AI search, stats, history
│   ├── candidates.html       # Search results
│   ├── pricing.html          # Subscription plans
│   └── admin.html            # Admin panel
├── api/                       # PHP API endpoints
│   ├── index.php (router)
│   ├── auth.php
│   ├── resumes.php
│   ├── subscriptions.php
│   ├── admin.php
│   └── health.php
├── includes/                  # PHP utilities
│   ├── utils.php
│   ├── JWT.php
│   └── Razorpay.php
├── config/
│   ├── config.php           # App configuration
│   └── database.php         # PDO connection
├── uploads/                  # Resume storage
├── assets/
│   ├── css/style.css
│   └── js/ (main.js, auth.js, dashboard.js)
├── database/schema.sql       # MySQL schema
├── .env.example
├── composer.json
└── README.md
```

## API Endpoints

### Authentication
- POST `/api/auth/register`
- POST `/api/auth/login`
- POST `/api/auth/forgot-password`
- POST `/api/auth/reset-password`

### Resumes
- GET `/api/resumes` (list with filters)
- POST `/api/resumes/upload` (multipart)
- GET `/api/resumes/{id}`
- POST `/api/resumes/search?q=...`

### Subscriptions
- GET `/api/subscriptions/current`
- POST `/api/subscriptions/create-order`
- POST `/api/subscriptions/verify`
- POST `/api/subscriptions/cancel`

### Admin (requires admin JWT)
- GET `/api/admin/users`
- PUT `/api/admin/users/{id}`
- DELETE `/api/admin/users/{id}`
- GET `/api/admin/stats`

## Default Admin
Email: admin@reshire.ai
Password: admin123 (CHANGE THIS!)

## Security Features
- JWT authentication
- Password hashing (bcrypt)
- File upload validation
- CORS headers
- SQL injection prevention
- XSS protection

## Next Steps
1. Install composer dependencies for PDF/DOCX parsing
2. Set up email (PHPMailer)
3. Implement AI matching (OpenAI embeddings)
4. Add dark mode toggle
5. Deploy with HTTPS

For detailed documentation, see PROJECT_SUMMARY.md
