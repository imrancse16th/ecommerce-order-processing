# E-commerce Order Processing System

A Laravel-based REST API for e-commerce order processing with asynchronous queue processing, Redis caching, and rate limiting.

## Features

- **Product Management API** — Full CRUD operations for products
- **Asynchronous Order Processing** — Orders are placed instantly and processed in the background via Laravel Queues
- **Redis Caching** — Order statuses are cached with a 5-minute TTL to reduce database queries
- **Rate Limiting** — Maximum 10 orders per user per minute to prevent spam
- **Token Authentication** — Laravel Sanctum for secure API access
- **Comprehensive Tests** — 30 test cases covering all functionality

## Tech Stack

- **Framework:** Laravel 12
- **Authentication:** Laravel Sanctum
- **Queue:** Laravel Queue (database driver)
- **Cache:** Database/Redis (configurable)
- **Testing:** PHPUnit
- **Database:** SQLite (default) / MySQL

## Quick Start

### 1. Clone & Install

```bash
git clone <repository-url>
cd Op
composer install
```

### 2. Environment Setup

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` to configure your database and cache:

```env
# Database
DB_CONNECTION=sqlite

# Queue
QUEUE_CONNECTION=database

# Cache (use 'redis' if Redis is installed)
CACHE_STORE=database

# Rate Limiting
ORDER_RATE_LIMIT=10
```

### 3. Database Migration & Seeding

```bash
php artisan migrate --seed
```

This creates tables and seeds 5 sample products.

### 4. Start the Server

```bash
php artisan serve
```

### 5. Start Queue Worker (for order processing)

```bash
php artisan queue:work
```

### 6. Run Tests

```bash
php artisan test
```

## API Endpoints

### Authentication

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/register` | Register a new user |
| POST | `/api/login` | Login and get token |
| POST | `/api/logout` | Logout (revoke token) |

### Products (Public: GET, Protected: POST/PUT/DELETE)

| Method | Endpoint | Description | Auth |
|--------|----------|-------------|------|
| GET | `/api/products` | List all products (paginated) | No |
| GET | `/api/products/{id}` | Get product details | No |
| POST | `/api/products` | Create a product | Yes |
| PUT | `/api/products/{id}` | Update a product | Yes |
| DELETE | `/api/products/{id}` | Delete a product | Yes |

### Orders (All Protected)

| Method | Endpoint | Description | Auth | Rate Limited |
|--------|----------|-------------|------|-------------|
| POST | `/api/orders` | Place a new order | Yes | Yes (10/min) |
| GET | `/api/orders` | List user's orders | Yes | No |
| GET | `/api/orders/{id}` | Get order status (cached) | Yes | No |

## API Usage Examples

### Register

```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'
```

### Login

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123"
  }'
```

### Create Product

```bash
curl -X POST http://localhost:8000/api/products \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Wireless Mouse",
    "description": "High quality wireless mouse",
    "price": 599.00,
    "stock": 100
  }'
```

### Place Order

```bash
curl -X POST http://localhost:8000/api/orders \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "items": [
      {"product_id": 1, "quantity": 2},
      {"product_id": 3, "quantity": 1}
    ]
  }'
```

### Check Order Status

```bash
curl http://localhost:8000/api/orders/1 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

## Architecture

```
Request Flow:
  User Request -> Rate Limiter -> Controller -> Service -> Database
                                             -> Queue Job (async) -> Stock Deduction
                                             -> Cache (Redis/DB) -> Fast Status Lookup
```

### Key Design Decisions

1. **Service Layer Pattern** — Business logic separated into `OrderService` for testability
2. **Queue-based Processing** — Orders are accepted instantly, processed asynchronously
3. **Cache-aside Pattern** — Order statuses cached on read, invalidated on write
4. **Database Transactions** — Stock operations wrapped in transactions for consistency
5. **Form Request Validation** — Input validated before reaching controllers

## Project Structure

```
app/
  Http/
    Controllers/Api/
      AuthController.php         # Auth endpoints
      ProductController.php      # Product CRUD
      OrderController.php        # Order placement and status
    Requests/
      StoreProductRequest.php    # Product validation
      UpdateProductRequest.php   # Product update validation
      StoreOrderRequest.php      # Order validation
    Resources/
      ProductResource.php        # Product JSON format
      OrderResource.php          # Order JSON format
  Models/
    User.php
    Product.php
    Order.php
    OrderItem.php
  Jobs/
    ProcessOrder.php             # Background order processing
  Services/
    OrderService.php             # Order business logic

tests/Feature/
  ProductApiTest.php             # 14 tests
  OrderApiTest.php               # 13 tests
  RateLimitTest.php              # 3 tests
```

## Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `DB_CONNECTION` | `sqlite` | Database driver |
| `QUEUE_CONNECTION` | `database` | Queue driver |
| `CACHE_STORE` | `database` | Cache driver |
| `ORDER_RATE_LIMIT` | `10` | Max orders per user per minute |

## License

MIT
