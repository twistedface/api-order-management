# Order Management API (Laravel)

A simple Laravel API for managing categories, products, orders, and customers.  
This project is built as a beginner-friendly backend and is meant to be tested with Postman.

> Note: The repository is named `api-order-management` to match the API focus of the project.

## Features

- Authentication with Laravel Sanctum (register, login, logout, current user)
- Category CRUD (name, slug, active toggle, reorder positions)
- Country list endpoint (used by products)
- Product CRUD with:
  - search by name
  - filter by category, country, and price range
  - sorting by name, country, and price
  - bulk delete
  - export (CSV / XLSX as CSV / PDF as printable HTML by default)
- Order CRUD with:
  - customer (user) and order date
  - order lines (product + quantity)
  - server-side subtotal, taxes (21%), and total calculation
  - filters (date range, user, subtotal/taxes/total ranges)
  - sorting
  - bulk delete
- Dashboard revenue endpoint for the last 7 days

## Tech Stack

- PHP + Laravel
- SQLite (default)
- Laravel Sanctum for API token authentication

## Setup

1. Install dependencies:
   ```bash
   composer install
   ```
2. Copy the env file and generate the app key (if needed):
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
3. Run migrations and seeders:
   ```bash
   php artisan migrate --seed
   ```
4. Start the server:
   ```bash
   php artisan serve
   ```

The API will be available at `http://127.0.0.1:8000`.

## Authentication (Postman)

Use `Accept: application/json` for API requests.

### Register
`POST /api/register`

Body (JSON):
```json
{
  "name": "Colleen Logan",
  "email": "colleen@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

### Login
`POST /api/login`

Body (JSON):
```json
{
  "email": "admin@example.com",
  "password": "password"
}
```

The response includes a `token`. For protected routes, add this header in Postman:

```
Authorization: Bearer YOUR_TOKEN_HERE
```

### Logout
`POST /api/logout` (auth required)

### Current user
`GET /api/user` (auth required)

## Main Endpoints (auth required)

### Dashboard
- `GET /api/dashboard/revenue` - revenue for the last 7 days

### Categories
- `GET /api/categories`
- `POST /api/categories`
- `GET /api/categories/{id}`
- `PUT /api/categories/{id}`
- `DELETE /api/categories/{id}`
- `PATCH /api/categories/{id}/toggle-active`
- `POST /api/categories/reorder`

Create category example:
```json
{
  "name": "Electronics",
  "slug": "electronics",
  "is_active": true
}
```

Reorder example:
```json
{
  "categories": [
    { "id": 1, "position": 1 },
    { "id": 2, "position": 2 }
  ]
}
```

### Countries
- `GET /api/countries`

### Products
- `GET /api/products`
- `POST /api/products`
- `GET /api/products/{id}`
- `PUT /api/products/{id}`
- `DELETE /api/products/{id}`
- `POST /api/products/bulk-delete`
- `GET /api/products/export?format=csv` (also supports `xlsx`, `pdf`)

Product list filters/sorting (query params):
- `search`, `category_id`, `country_id`, `price_from`, `price_to`
- `sort_by` = `name|price|country`
- `sort_dir` = `asc|desc`

Create product example:
```json
{
  "name": "Laptop",
  "description": "<p>Simple laptop description</p>",
  "price": 999.99,
  "country_id": 1,
  "category_ids": [1, 2]
}
```

Bulk delete example:
```json
{
  "ids": [1, 2, 3]
}
```

### Orders
- `GET /api/orders`
- `POST /api/orders`
- `GET /api/orders/{id}`
- `PUT /api/orders/{id}`
- `DELETE /api/orders/{id}`
- `POST /api/orders/bulk-delete`

Order list filters/sorting (query params):
- `date_from`, `date_to`, `user`
- `subtotal_from`, `subtotal_to`, `taxes_from`, `taxes_to`, `total_from`, `total_to`
- `sort_by` = `order_date|subtotal|taxes|total`
- `sort_dir` = `asc|desc`

Create order example:
```json
{
  "user_id": 2,
  "order_date": "2025-01-04 00:00:00",
  "items": [
    { "product_id": 1, "quantity": 2 },
    { "product_id": 2, "quantity": 1 }
  ]
}
```

The API calculates `subtotal`, `taxes` (21%), and `total` automatically on the server.

## Seeded Data

After `php artisan migrate --seed` you get:
- Admin user: `admin@example.com` / `password`
- Sample customer: `colleen@example.com` / `password`
- Sample countries and categories

## Notes

- This is an API project (no Blade/Livewire UI). Use Postman to test the endpoints.
- Validation follows the project requirements (required fields, unique category slug, numeric price, order must have at least one item with quantity >= 1).
