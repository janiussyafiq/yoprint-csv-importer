# YoPrint CSV Importer

A Laravel application for importing product data from CSV files with background processing, real-time status updates, and automatic deduplication.

![Laravel](https://img.shields.io/badge/Laravel-11-FF2D20?style=flat&logo=laravel)
![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?style=flat&logo=php)
![Redis](https://img.shields.io/badge/Redis-Queue-DC382D?style=flat&logo=redis)
![SQLite](https://img.shields.io/badge/SQLite-Database-003B57?style=flat&logo=sqlite)

## 🎯 Features

- **CSV File Upload**: Upload product CSV files through a clean, intuitive interface
- **Background Processing**: Files are processed asynchronously using Laravel Queues with Redis
- **Real-Time Updates**: Upload status updates automatically via polling (every 2 seconds)
- **Idempotent Operations**: Duplicate uploads are handled intelligently with UPSERT logic based on `UNIQUE_KEY`
- **Progress Tracking**: Visual progress bars and row counters for each upload
- **Error Handling**: Robust error handling with detailed failure messages
- **UTF-8 Encoding**: Automatic cleaning of non-UTF-8 characters (handles special characters like &#174;)
- **Large File Support**: Handles CSV files up to 50MB
- **Queue Monitoring**: Laravel Horizon dashboard for monitoring background jobs

## 🏗️ Tech Stack

- **Framework**: Laravel 11
- **Database**: SQLite (lightweight, no additional setup required)
- **Queue**: Redis with Laravel Horizon
- **Frontend**: Blade templates with Tailwind CSS
- **Server**: PHP 8.4+

## 📋 Prerequisites

Before you begin, ensure you have the following installed:

- PHP 8.4 or higher
- Composer
- Redis
- Git

### Installing Redis (macOS)

```bash
# Install Redis via Homebrew
brew install redis

# Start Redis service
brew services start redis

# Verify Redis is running
redis-cli ping  # Should return: PONG
```

## 🚀 Installation

### 1. Clone the Repository

```bash
git clone https://github.com/janiussyafiq/yoprint-csv-importer.git
cd yoprint-csv-importer
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Environment Configuration

```bash
# Copy the example environment file
cp .env.example .env

# Generate application key
php artisan key:generate
```

### 4. Configure Environment Variables

Edit `.env` file with the following settings:

```env
APP_NAME="YoPrint CSV Importer"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database - SQLite
DB_CONNECTION=sqlite

# Queue - Redis
QUEUE_CONNECTION=redis

# Redis Configuration
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

### 5. Create SQLite Database

```bash
# Create database directory (if it doesn't exist)
mkdir -p database

# Create SQLite database file
touch database/database.sqlite
```

### 6. Run Migrations

```bash
php artisan migrate
```

### 7. Install Laravel Horizon

```bash
# Horizon should already be installed, but if not:
composer require laravel/horizon

# Publish Horizon assets
php artisan horizon:install
```

### 8. Adjust PHP Upload Limits

For Laravel Herd users, edit your `php.ini`:

```bash
# Find your php.ini location
php --ini

# Edit the file and add these settings:
upload_max_filesize = 50M
post_max_size = 50M
memory_limit = 256M
max_execution_time = 300
```

After editing, restart your server.

## 🎮 Usage

### Starting the Application

You need to run two separate processes:

#### Terminal 1: Start Laravel Horizon (Queue Worker)

```bash
php artisan horizon
```

This will:
- Process queued CSV import jobs
- Provide a dashboard at `http://localhost:8000/horizon`

#### Terminal 2: Start the Web Server

```bash
php artisan serve
```

The application will be available at: `http://localhost:8000`

### Uploading CSV Files

1. Navigate to `http://localhost:8000/uploads`
2. Click **"Select File"** button
3. Choose a CSV file from your computer
4. Click **"Upload and Process"**
5. Watch the real-time status updates as your file is processed

### Expected CSV Format

Your CSV file should include these columns (at minimum):

```
UNIQUE_KEY, PRODUCT_TITLE, PRODUCT_DESCRIPTION, STYLE#, SANMAR_MAINFRAME_COLOR, SIZE, COLOR_NAME, PIECE_PRICE
```

**Example CSV:**

```csv
UNIQUE_KEY,PRODUCT_TITLE,PRODUCT_DESCRIPTION,STYLE#,SANMAR_MAINFRAME_COLOR,SIZE,COLOR_NAME,PIECE_PRICE
PROD001,Classic T-Shirt,Comfortable cotton tee,TS100,White,M,White,12.99
PROD002,Premium Polo,Premium quality polo shirt,PL200,Navy,L,Navy Blue,24.99
PROD003,Casual Hoodie,Cozy fleece hoodie,HD300,Gray,XL,Heather Gray,34.99
```

**Note**: Additional columns in your CSV will be automatically stored in the `extra_data` JSON field.

### Understanding Upload Statuses

- **Pending** (Yellow): Upload is queued and waiting to be processed
- **Processing** (Blue): CSV file is currently being imported
- **Completed** (Green): All rows have been successfully processed
- **Failed** (Red): An error occurred during processing (click the info icon for details)

## 🔄 How Products are Handled

### Idempotent Behavior (No Duplicates)

The system uses the `UNIQUE_KEY` column to prevent duplicates:

- **First Upload**: Creates a new product record
- **Subsequent Uploads**: Updates the existing product if `UNIQUE_KEY` matches
- **Changed Data**: Any changes in price, title, description, etc. will update the existing record

**Example:**

```csv
# First upload
UNIQUE_KEY,PRODUCT_TITLE,PIECE_PRICE
PROD001,Classic T-Shirt,12.99

# Second upload (same UNIQUE_KEY, different price)
UNIQUE_KEY,PRODUCT_TITLE,PIECE_PRICE
PROD001,Classic T-Shirt,15.99

# Result: Product PROD001 is updated with new price, no duplicate created
```

## 🧹 Resetting & Clearing Data

### Option 1: Clear Everything (Fresh Start)

```bash
# Stop Horizon (Ctrl+C in the Horizon terminal)

# Reset database (drops all tables and re-runs migrations)
php artisan migrate:fresh

# Clear uploaded files
rm -rf storage/app/uploads/*

# Clear Redis queue data
redis-cli FLUSHALL

# Restart Horizon
php artisan horizon
```

### Option 2: Clear Only Database Data

```bash
php artisan tinker
```

```php
// Delete all upload records
\App\Models\FileUpload::truncate();

// Delete all products
\App\Models\Product::truncate();

exit
```

### Option 3: Clear Only Uploaded Files

```bash
# Remove all uploaded CSV files from storage
rm -rf storage/app/uploads/*
```

### Option 4: Clear Failed Queue Jobs

```bash
# Clear all failed jobs
php artisan queue:flush

# Retry all failed jobs
php artisan queue:retry all

# Clear Horizon data
php artisan horizon:clear
```

### Option 5: Reset Everything (Nuclear Option)

```bash
# Stop all processes
# Ctrl+C in both terminal windows

# Complete reset
php artisan migrate:fresh
rm -rf storage/app/uploads/*
redis-cli FLUSHALL
php artisan config:clear
php artisan cache:clear

# Restart services
php artisan horizon  # Terminal 1
php artisan serve    # Terminal 2
```

## 🐛 Troubleshooting

### Redis Connection Error

**Error**: `The [Redis] queue connection has not been configured.`

**Solution**:
```bash
# Check if Redis is running
redis-cli ping

# If not running, start it
brew services start redis

# Clear Laravel config cache
php artisan config:clear

# Restart Horizon
php artisan horizon
```

### Upload Size Limit Exceeded

**Error**: `POST Content-Length exceeds the limit`

**Solution**: Increase PHP upload limits in your `php.ini`:
```ini
upload_max_filesize = 50M
post_max_size = 50M
```

Then restart your server.

### Jobs Stuck in "Pending"

**Problem**: Uploads show "Pending" but never process

**Solution**:
```bash
# Make sure Horizon is running
php artisan horizon

# If jobs are still stuck, retry them
php artisan queue:retry all
```

### Database Not Found

**Error**: `Database file not found`

**Solution**:
```bash
# Create the SQLite database file
touch database/database.sqlite

# Run migrations
php artisan migrate
```

### Permission Issues with Storage

**Error**: Cannot write to storage directory

**Solution**:
```bash
# Fix storage permissions
chmod -R 775 storage bootstrap/cache
```

## 📁 Project Structure

```
yoprint-csv-importer/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── UploadController.php      # Handles file uploads
│   │   └── Requests/
│   │       └── UploadCsvRequest.php      # Upload validation
│   ├── Jobs/
│   │   └── ProcessCsvImport.php          # Background CSV processing job
│   └── Models/
│       ├── FileUpload.php                # Upload tracking model
│       └── Product.php                   # Product data model
├── database/
│   ├── migrations/
│   │   ├── create_file_uploads_table.php
│   │   └── create_products_table.php
│   └── database.sqlite                   # SQLite database file
├── resources/
│   └── views/
│       ├── layouts/
│       │   └── app.blade.php             # Main layout
│       └── uploads/
│           ├── index.blade.php           # Upload page
│           └── partials/
│               └── upload-item.blade.php # Single upload item
├── routes/
│   └── web.php                           # Application routes
└── storage/
    └── app/
        └── uploads/                      # Uploaded CSV files
```

## 🔑 Key Files Explained

### Database Tables

#### `file_uploads`
Tracks each CSV file upload:
- `id`: Primary key
- `file_name`: Original filename
- `file_path`: Storage path
- `status`: pending | processing | completed | failed
- `total_rows`: Total rows in CSV
- `processed_rows`: Successfully processed rows
- `failed_rows`: Failed row count
- `error_message`: Error details (if failed)

#### `products`
Stores product data:
- `id`: Primary key
- `unique_key`: Unique product identifier (indexed)
- `product_title`: Product name
- `product_description`: Product description
- `style_number`: Style number (STYLE#)
- `sanmar_mainframe_color`: Color code
- `size`: Product size
- `color_name`: Color name
- `piece_price`: Price (decimal)
- `extra_data`: JSON field for additional CSV columns

### Key Components

- **UploadController**: Handles file uploads and displays upload history
- **ProcessCsvImport Job**: Background job that processes CSV files
- **FileUpload Model**: Manages upload records with helper methods
- **Product Model**: Manages product data with JSON casting

## 🎨 Frontend Features

- **Tailwind CSS**: Clean, modern styling via CDN
- **Real-time Polling**: JavaScript polls `/api/uploads` every 2 seconds
- **Progress Bars**: Visual feedback during processing
- **Status Badges**: Color-coded status indicators
- **Spinning Loaders**: Animated icons for active uploads

## 🚦 API Endpoints

### GET `/uploads`
Displays the upload page with history

### POST `/uploads`
Handles CSV file upload
- Accepts: multipart/form-data
- Field: `csv_file`
- Max size: 50MB
- Formats: .csv, .txt

### GET `/api/uploads`
Returns upload history as JSON (for polling)

**Response format:**
```json
{
  "data": [
    {
      "id": 1,
      "file_name": "products.csv",
      "status": "completed",
      "total_rows": 100,
      "processed_rows": 100,
      "failed_rows": 0,
      "created_at": "2024-01-01T12:00:00.000000Z",
      "updated_at": "2024-01-01T12:01:00.000000Z"
    }
  ]
}
```

## 🔧 Development Commands

```bash
# Clear all caches
php artisan optimize:clear

# Run migrations
php artisan migrate

# Reset database
php artisan migrate:fresh

# Access Tinker (Laravel REPL)
php artisan tinker

# View Horizon dashboard
# http://localhost:8000/horizon

# Check queue status
php artisan queue:work --once

# List all routes
php artisan route:list

# Check configuration
php artisan config:show queue
```

## 📊 Monitoring with Horizon

Laravel Horizon provides a beautiful dashboard for monitoring your queues:

1. Access at `http://localhost:8000/horizon`
2. View:
   - Active jobs
   - Recent jobs
   - Failed jobs
   - Job metrics and throughput
   - Queue wait times

## 🧪 Testing the Application

### Create a Test CSV

```bash
cat > test_products.csv << 'EOF'
UNIQUE_KEY,PRODUCT_TITLE,PRODUCT_DESCRIPTION,STYLE#,SANMAR_MAINFRAME_COLOR,SIZE,COLOR_NAME,PIECE_PRICE
TEST001,Test Shirt,A test product,TST001,White,M,White,19.99
TEST002,Test Hoodie,Another test product,TST002,Black,L,Black,29.99
TEST003,Test Polo,Third test product,TST003,Navy,XL,Navy,24.99
EOF
```

### Upload and Verify

1. Upload `test_products.csv` via the web interface
2. Watch the status change: Pending → Processing → Completed
3. Verify in database:
```bash
php artisan tinker
```
```php
\App\Models\Product::count()  // Should return 3
\App\Models\Product::all()     // View all products
```

## 📝 Git Workflow

```bash
# Check status
git status

# Add changes
git add .

# Commit
git commit -m "Your commit message"

# Push to GitHub
git push origin master
```

## 🤝 Contributing

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add some amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## 📄 License

This project is open-source and available under the MIT License.

## 👨‍💻 Author

Developed by [Janius Syafiq](https://github.com/janiussyafiq)

## 🙏 Acknowledgments

- Built with [Laravel](https://laravel.com)
- Queue monitoring with [Laravel Horizon](https://laravel.com/docs/horizon)
- Styled with [Tailwind CSS](https://tailwindcss.com)

---

**Need Help?** Open an issue on GitHub or contact the maintainer.

**Last Updated**: November 2024