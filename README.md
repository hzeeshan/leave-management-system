# Sistema di Gestione Ferie e Permessi Aziendali

A comprehensive leave and permissions management system built with Laravel 11, Vue.js 3, FastAPI, and Docker. This system enables employees to request leave, managers to approve requests, and administrators to view analytics and manage the system.

## Quick Setup

```bash
# 1. Clone and enter directory
git clone <repository-url>
cd leave-management-system

# 2. Start all services
docker-compose up -d

# 3. Install dependencies and setup database (wait for MySQL to be ready ~30 seconds)
docker-compose exec laravel composer install
docker-compose exec laravel php artisan key:generate
docker-compose exec laravel php artisan migrate --seed
docker-compose exec laravel npm install
docker-compose exec laravel npm run build

# 4. Access the application
# Visit: http://localhost:8000
```

**Test Accounts:**

- Admin: `admin@example.com` / `password`
- Manager: `moderator@example.com` / `password`
- Employee: `employee@example.com` / `password`
- Or use "Sign in with Google"

## Features

### 🔐 Authentication & Authorization

- Traditional email/password authentication with Laravel Sanctum
- Google OAuth integration with Laravel Socialite
- Role-based access control (Admin, Moderator/Manager, Employee)
- Welcome message display ("Buongiorno, [Nome Utente]")

### 📋 Leave Management

- Submit leave requests with multiple leave types (vacation, sick, personal, maternity)
- Moderator/Manager approval workflow for department employees
- View approved future leaves and permissions
- Leave balance tracking
- Request cancellation and modification (for pending requests)
- Email notifications for all status changes (approved/rejected)

### 📊 Analytics & Reporting

- Real-time analytics dashboard using FastAPI
- Department-wise leave statistics
- Leave type utilization reports
- Employee leave balance tracking
- Monthly and yearly trend analysis

### 🎨 Modern UI/UX

- Responsive design with Tailwind CSS
- Vue.js 3 with Composition API
- Clean and intuitive interface
- Mobile-friendly design

## Technology Stack

### Backend Services

- **Laravel 11**: Main application backend with API
- **FastAPI**: Analytics and reporting microservice (Python)
- **MySQL 8.0**: Database for data persistence

### Frontend

- **Vue.js 3**: Progressive JavaScript framework
- **Vite**: Fast build tool and development server
- **Tailwind CSS**: Utility-first CSS framework
- **Pinia**: State management for Vue.js
- **Vue Router**: Client-side routing

### Infrastructure

- **Docker & Docker Compose**: Complete containerization for easy deployment
- **Queue System**: For handling email notifications asynchronously

## Project Structure

```
leave-management-system/
├── laravel-app/                 # Laravel backend application
│   ├── app/
│   │   ├── Http/Controllers/   # API controllers
│   │   ├── Models/            # Eloquent models
│   │   ├── Services/          # Business logic services
│   │   └── Notifications/     # Email notifications
│   ├── database/
│   │   ├── migrations/        # Database schema
│   │   └── seeders/          # Sample data
│   ├── resources/
│   │   ├── js/               # Vue.js frontend application
│   │   │   ├── components/   # Vue components
│   │   │   ├── stores/      # Pinia stores
│   │   │   └── utils/       # Utility functions
│   │   └── views/           # Blade templates
│   ├── routes/              # API routes
│   └── .env.example         # Laravel environment template
├── fastapi-service/            # FastAPI analytics service
│   ├── main.py               # FastAPI application
│   ├── models.py             # SQLAlchemy models
│   ├── database.py           # Database connection
│   └── routers/              # API routes
├── docker-compose.yml          # Development environment
└── README.md                  # This documentation
```

## Architecture Overview

```
┌─────────────────────┐    ┌─────────────────────┐    ┌─────────────────────┐
│     Frontend        │    │    Laravel API      │    │   FastAPI Service   │
│   Vue.js 3 + Vite   │◄──►│   Authentication    │◄──►│    Analytics &      │
│   Tailwind CSS      │    │   Business Logic    │    │    Reporting        │
│   Pinia Store       │    │   Proxy Controller  │    │    SQLAlchemy       │
└─────────────────────┘    └─────────────────────┘    └─────────────────────┘
         │                           │                           │
         │                           │                           │
         └─────────────┬─────────────┴─────────────┬─────────────┘
                       │                           │
                       ▼                           ▼
                ┌─────────────────────────────────────┐
                │           MySQL 8.0                 │
                │      Shared Database                │
                │   - Users & Authentication          │
                │   - Leave Requests                  │
                │   - Departments & Types             │
                │   - Audit Logs                      │
                └─────────────────────────────────────┘
```

### Access the Application

- **Web Application**: http://localhost:8000
- **FastAPI Analytics**: http://localhost:8001
- **FastAPI Documentation**: http://localhost:8001/docs

### Default Users

The system comes with three default users for testing:

| Role      | Email                 | Password | Description                                              |
| --------- | --------------------- | -------- | -------------------------------------------------------- |
| Admin     | admin@example.com     | password | System administrator with full access and analytics     |
| Moderator | moderator@example.com | password | Unit moderator with approval rights for their employees |
| Employee  | employee@example.com  | password | Regular employee for testing leave requests             |

**Note**: You can also use Google OAuth to sign in - it will automatically create an employee account.

## Configuration

### Environment Variables

Key environment variables to configure:

```env
# Application
APP_NAME="Leave Management System"
APP_URL=http://localhost:8000

# Database
DB_CONNECTION=mysql
DB_HOST=mysql
DB_DATABASE=leave_management
DB_USERNAME=root
DB_PASSWORD=rootpassword

# Google OAuth (optional)
GOOGLE_CLIENT_ID=your_google_client_id
GOOGLE_CLIENT_SECRET=your_google_client_secret

# Email (configure for production)
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password

# FastAPI Analytics
FASTAPI_URL=http://localhost:8001
```

### Google OAuth Setup

The application supports Google OAuth login. To enable this feature:

1. **Create Google Cloud Project**

   - Go to [Google Cloud Console](https://console.cloud.google.com/)
   - Create a new project or select existing one

2. **Enable Google APIs**

   - Enable Google+ API or Google Identity API
   - Go to "Credentials" section

3. **Create OAuth 2.0 Credentials**

   - Click "Create Credentials" → "OAuth 2.0 Client IDs"
   - Set Application type to "Web application"
   - Add authorized redirect URI: `http://localhost:8000/auth/google/callback`

4. **Configure Environment Variables**

   ```env
   GOOGLE_CLIENT_ID=your_google_client_id_here
   GOOGLE_CLIENT_SECRET=your_google_client_secret_here
   GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback
   ```

5. **Test Google Login**
   - Click "Sign in with Google" on login page
   - New users will be automatically registered as employees
   - Existing users will be linked to their Google account

## API Endpoints

### Authentication

- `POST /api/auth/login` - User login
- `POST /api/auth/register` - User registration
- `POST /api/auth/logout` - User logout
- `GET /api/auth/user` - Get current user

### Leave Requests

- `GET /api/leave-requests` - List user's leave requests
- `POST /api/leave-requests` - Create new leave request
- `GET /api/leave-requests/{id}` - Get specific leave request
- `PUT /api/leave-requests/{id}` - Update leave request
- `POST /api/leave-requests/{id}/approve` - Approve request (managers)
- `POST /api/leave-requests/{id}/reject` - Reject request (managers)
- `POST /api/leave-requests/{id}/cancel` - Cancel request

### Analytics (FastAPI)

- `GET /api/analytics/overview` - Leave statistics overview
- `GET /api/analytics/departments` - Department-wise analytics
- `GET /api/analytics/leave-types` - Leave type usage statistics
- `GET /api/analytics/monthly-trends` - Monthly leave trends

## Common Issues & Troubleshooting

### Port Already in Use

If you get an error about port 8000 or 3306 already being in use:

```bash
# Stop the services
docker-compose down

# Check for running containers
docker ps

# Change ports in docker-compose.yml if needed
```

### Database Connection Issues

If you encounter database connection errors:

```bash
# Wait for MySQL to be fully ready (can take 30-60 seconds on first run)
# Check MySQL health
docker-compose exec mysql mysqladmin ping -u root -prootpassword

# If still having issues, recreate the database
docker-compose down -v  # This will delete all data
docker-compose up -d
docker-compose exec laravel php artisan migrate --seed
```

### Frontend Not Loading

If the frontend shows a blank page or errors:

```bash
# Rebuild the frontend
docker-compose exec laravel npm install
docker-compose exec laravel npm run build

# Clear browser cache and reload
```

### Google OAuth Not Working

Make sure you have:

1. Created Google OAuth credentials
2. Added correct redirect URI: `http://localhost:8000/auth/google/callback`
3. Updated `.env` file with your credentials

## Development

### Running in Development Mode

1. **Start services**

   ```bash
   docker-compose up
   ```

2. **Run Vite dev server** (in separate terminal)

   ```bash
   docker-compose exec laravel npm run dev
   ```

3. **Run queue worker** (for email notifications)
   ```bash
   docker-compose exec laravel php artisan queue:work
   ```

### Database Operations

```bash
# Create new migration
docker-compose exec laravel php artisan make:migration create_table_name

# Run migrations
docker-compose exec laravel php artisan migrate

# Rollback migrations
docker-compose exec laravel php artisan migrate:rollback

# Seed database
docker-compose exec laravel php artisan db:seed
```
