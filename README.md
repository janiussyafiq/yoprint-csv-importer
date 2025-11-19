# YoPrint CSV Importer

A Laravel application for importing and managing product data from CSV files with background processing and real-time updates.

![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?style=flat&logo=laravel)
![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=flat&logo=php)
![Redis](https://img.shields.io/badge/Redis-Queue-DC382D?style=flat&logo=redis)
![SQLite](https://img.shields.io/badge/SQLite-Database-003B57?style=flat&logo=sqlite)

---

## 🚀 Quick Start

### Prerequisites
- PHP 8.2 or higher
- Composer
- Redis
- Node.js & npm (for frontend assets)

### Install Redis (macOS)
```bash
brew install redis
brew services start redis
redis-cli ping  # Should return: PONG
```

### Setup Instructions

```bash
# 1. Clone the repository
git clone https://github.com/janiussyafiq/yoprint-csv-importer.git
cd yoprint-csv-importer

# 2. Install PHP dependencies
composer install

# 3. Install frontend dependencies
npm install

# 4. Setup environment
cp .env.example .env
php artisan key:generate

# 5. Create SQLite database
touch database/database.sqlite

# 6. Run migrations
php artisan migrate

# 7. Build frontend assets
npm run build
```

### Running the Application

**You need 2 terminal windows:**

#### Terminal 1: Start Queue Worker
```bash
php artisan horizon
```

#### Terminal 2: Start Web Server
```bash
php artisan serve
```

**Access the application:** http://localhost:8000

---

## 📖 About This Project

This application allows users to upload CSV files containing product data. Files are processed in the background using Laravel Queues with Redis, and the UI updates in real-time to show processing progress.

### Key Features

- ✅ **Background Processing** - CSV files processed asynchronously via Laravel Horizon
- ✅ **Real-Time Updates** - Status updates every 2 seconds via polling
- ✅ **Idempotent Uploads** - Duplicate prevention using `UNIQUE_KEY` with automatic UPSERT
- ✅ **Progress Tracking** - Visual progress bars and row counters
- ✅ **UTF-8 Encoding** - Automatic cleaning of non-UTF-8 characters
- ✅ **Large File Support** - Handles CSV files up to 50MB
- ✅ **Error Handling** - Detailed failure messages with retry capability
- ✅ **Malaysian Timezone** - All timestamps in MYT (Asia/Kuala_Lumpur)
- ✅ **API Resources** - Clean API responses with transformers

### Tech Stack

- **Framework:** Laravel 12
- **Database:** SQLite
- **Queue:** Redis + Laravel Horizon
- **Frontend:** Blade + Tailwind CSS + JavaScript

---

## 📋 CSV Format

Your CSV file should include these columns:

```csv
UNIQUE_KEY,PRODUCT_TITLE,PRODUCT_DESCRIPTION,STYLE#,SANMAR_MAINFRAME_COLOR,SIZE,COLOR_NAME,PIECE_PRICE
PROD001,Classic T-Shirt,Comfortable cotton tee,TS100,White,M,White,12.99
PROD002,Premium Polo,Premium quality polo shirt,PL200,Navy,L,Navy Blue,24.99
```

**Required:** `UNIQUE_KEY` (used for deduplication)
**Optional:** All other columns
**Extra Columns:** Additional columns are automatically stored in the `extra_data` JSON field

### How UPSERT Works

```csv
# First upload - creates new product
UNIQUE_KEY,PRODUCT_TITLE,PIECE_PRICE
PROD001,Classic T-Shirt,12.99

# Second upload - updates existing product (same UNIQUE_KEY)
UNIQUE_KEY,PRODUCT_TITLE,PIECE_PRICE
PROD001,Classic T-Shirt,15.99

# Result: PROD001 updated with new price, no duplicate created ✅
```

---

## 📁 Project Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   └── UploadController.php       # Handles uploads & API
│   ├── Requests/
│   │   └── UploadCsvRequest.php       # Upload validation
│   └── Resources/
│       └── FileUploadResource.php     # API transformer
├── Jobs/
│   └── ProcessCsvImport.php           # Background CSV processing
└── Models/
    ├── FileUpload.php                 # Upload tracking
    └── Product.php                    # Product data

database/migrations/
├── create_file_uploads_table.php      # Upload tracking schema
└── create_products_table.php          # Product data schema

resources/views/
└── uploads/
    ├── index.blade.php                # Main upload page
    └── partials/
        └── upload-item.blade.php      # Upload history item
```

---

## 🗄️ Database Schema

### `file_uploads` Table
Tracks each CSV upload with status and progress:
```
- id, file_name, file_path
- status: pending | processing | completed | failed
- total_rows, processed_rows, failed_rows
- error_message, timestamps
```

### `products` Table
Stores product data from CSV:
```
- id, unique_key (unique index)
- product_title, product_description
- style_number, sanmar_mainframe_color
- size, color_name, piece_price
- extra_data (JSON), timestamps
```

---

## 🎮 Usage Guide

### Upload a File
1. Navigate to http://localhost:8000
2. Click "Select File" and choose your CSV
3. Click "Upload and Process"
4. Watch real-time progress updates

### Upload Statuses
- **Pending** (🟡) - Queued, waiting to process
- **Processing** (🔵) - Currently importing rows
- **Completed** (🟢) - All rows processed successfully
- **Failed** (🔴) - Error occurred (click ⓘ for details)

### Monitor Queue
- Access Horizon dashboard: http://localhost:8000/horizon
- View active jobs, metrics, and failed jobs

---

## 🔧 Common Commands

```bash
# Clear everything and start fresh
php artisan migrate:fresh
rm -rf storage/app/uploads/*
redis-cli FLUSHALL

# Clear caches
php artisan optimize:clear
php artisan config:clear

# Database queries (Tinker)
php artisan tinker
>>> \App\Models\Product::count()
>>> \App\Models\FileUpload::latest()->first()
>>> exit

# Queue management
php artisan queue:retry all        # Retry failed jobs
php artisan queue:flush            # Clear failed jobs
php artisan horizon:clear          # Clear Horizon data
```

---

## 🐛 Troubleshooting

### Redis Not Running
```bash
brew services start redis
redis-cli ping  # Should return: PONG
```

### Jobs Stuck in "Pending"
```bash
# Make sure Horizon is running
php artisan horizon

# Retry stuck jobs
php artisan queue:retry all
```

### Database Not Found
```bash
touch database/database.sqlite
php artisan migrate
```

### Upload Size Limit
Edit `php.ini`:
```ini
upload_max_filesize = 50M
post_max_size = 50M
memory_limit = 256M
```

Find your php.ini location:
```bash
php --ini
```

---

## 📡 API Endpoints

### `GET /uploads`
Display upload page with history

### `POST /uploads`
Upload CSV file
- Accepts: `multipart/form-data`
- Field: `csv_file`
- Max size: 50MB
- Formats: `.csv`, `.txt`

### `GET /api/uploads`
Get upload history as JSON (for polling)

**Response:**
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
      "percentage": 100,
      "created_at": "2025-11-19T15:30:00+08:00",
      "created_at_formatted": "Nov 19, 2025 at 3:30 PM (MYT)",
      "created_at_human": "5 minutes ago",
      "is_processing": false
    }
  ]
}
```

---

## 🧪 Testing

Create a test CSV:
```bash
cat > test.csv << 'EOF'
UNIQUE_KEY,PRODUCT_TITLE,PRODUCT_DESCRIPTION,STYLE#,SANMAR_MAINFRAME_COLOR,SIZE,COLOR_NAME,PIECE_PRICE
TEST001,Test Shirt,A test product,TST001,White,M,White,19.99
TEST002,Test Hoodie,Another test,TST002,Black,L,Black,29.99
EOF
```

Upload via UI and verify in database:
```bash
php artisan tinker
>>> \App\Models\Product::count()  // Should return 2
>>> \App\Models\Product::all()
```

---

## 👨‍💻 Author

Developed by [Janius Syafiq](https://github.com/janiussyafiq)

## 📄 License

MIT License - Open source and free to use

---

**Need help?** Open an issue on [GitHub](https://github.com/janiussyafiq/yoprint-csv-importer/issues)
