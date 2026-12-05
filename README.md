# Order Management

A beginner-friendly Laravel application for managing categories, products, and orders.
It includes both a **web interface** (Blade + Breeze) and a **JSON API** that you can test with Postman.

> The GitHub repository is named `api-order-management`, but the project itself is a Laravel web app with an API layer.

## Features

### Web interface
- Authentication pages (register, login, logout, profile)
- Dashboard with summary cards and a revenue chart for the last 7 days
- Categories page
  - create/edit in a modal
  - active on/off toggle
  - drag-and-drop reordering
  - delete
- Products page
  - search by name
  - filter by category, country, and price range
  - sort by name, country, and price
  - select rows and bulk delete
  - per-row edit and delete
  - export to CSV, XLSX, and PDF
- Product create/edit
  - rich-text description (Quill)
  - searchable country select and multi-select categories (Tom Select)
- Orders page
  - filter by date range, subtotal, taxes, and total ranges
  - sort by order date, subtotal, taxes, and total
  - select rows and bulk delete
  - per-row edit and delete
- Order create/edit
  - order date
  - dynamic order lines with product + quantity
  - live subtotal, taxes (21%), and total
  - totals are recalculated on the server when the order is saved

### API
- Token authentication with Laravel Sanctum
- CRUD endpoints for categories, products, and orders
- Countries list endpoint
- Product search/filter/sort, bulk delete, and exports
- Order filters/sorting, bulk delete, and server-side totals
- Dashboard revenue endpoint

## Tech stack

- PHP + Laravel
- Blade + Breeze (Tailwind CSS, Alpine.js)
- SQLite (default database)
- Laravel Sanctum (API tokens)
- Chart.js, SortableJS, Tom Select, Quill (loaded from CDN)
- DomPDF + SimpleXLSXGen (exports)

## Setup

1. Install PHP dependencies:
   ```bash
   composer install
   ```
2. Create the environment file and app key (only if `.env` does not exist):
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
3. Run migrations and seed the sample data:
   ```bash
   php artisan migrate --seed
   ```
4. Install and build the frontend assets:
   ```bash
   npm install
   npm run build
   ```
5. Start the app:
   ```bash
   php artisan serve
   ```
6. Open `http://127.0.0.1:8000` in your browser.

> If you change CSS/JS later, run `npm run dev` while developing or `npm run build` before serving.

## Sample login

After `php artisan migrate --seed`:

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@example.com` | `password` |

You can also register a new admin account from the register page.

## Using the API with Postman

Import the collection from `postman/order-management.postman_collection.json`.

1. Set the `base_url` collection variable (default `http://127.0.0.1:8000`).
2. Run **Auth → Login**. The collection automatically saves the returned token to the `token` variable.
3. Use the other folders (Dashboard, Categories, Products, Orders) to test the CRUD endpoints.

All protected requests use:

```
Authorization: Bearer {{token}}
Accept: application/json
```

### Main API endpoints

| Method | Endpoint | Description |
| --- | --- | --- |
| POST | `/api/register` | Register |
| POST | `/api/login` | Login and get token |
| POST | `/api/logout` | Logout (auth) |
| GET | `/api/user` | Current user (auth) |
| GET | `/api/dashboard/revenue` | Revenue for the last 7 days |
| GET | `/api/categories` | List categories |
| POST | `/api/categories` | Create category |
| PUT | `/api/categories/{id}` | Update category |
| DELETE | `/api/categories/{id}` | Delete category |
| PATCH | `/api/categories/{id}/toggle-active` | Toggle category active |
| POST | `/api/categories/reorder` | Reorder categories |
| GET | `/api/countries` | List countries |
| GET | `/api/products` | List products (filters/sorting) |
| POST | `/api/products` | Create product |
| GET | `/api/products/{id}` | Show product |
| PUT | `/api/products/{id}` | Update product |
| DELETE | `/api/products/{id}` | Delete product |
| POST | `/api/products/bulk-delete` | Bulk delete products |
| GET | `/api/products/export?format=csv` | Export products |
| GET | `/api/orders` | List orders (filters/sorting) |
| POST | `/api/orders` | Create order |
| GET | `/api/orders/{id}` | Show order |
| PUT | `/api/orders/{id}` | Update order |
| DELETE | `/api/orders/{id}` | Delete order |
| POST | `/api/orders/bulk-delete` | Bulk delete orders |

### Example: create an order

```json
{
  "order_date": "2025-01-04 00:00:00",
  "items": [
    { "product_id": 1, "quantity": 2 },
    { "product_id": 2, "quantity": 1 }
  ]
}
```

The API calculates `subtotal`, `taxes` (21%), and `total` automatically.

## Validation rules

- Category: name and slug are required; slug must be unique.
- Product: name, price, and country are required; price must be numeric.
- Order: order date and at least one line are required; quantity must be at least 1.
- Registration: `Password::defaults()` rules are used.

## Project structure (main files)

- `routes/web.php` - web routes
- `routes/api.php` - API routes
- `app/Http/Controllers` - web and API controllers
- `app/Models` - Eloquent models
- `resources/views` - Blade templates
- `database/migrations` - database schema
- `database/seeders` - sample data
- `postman/` - Postman collection

## Notes

- This is an admin-focused order management app: the logged-in admin manages categories, products, and orders.
- Totals are always recalculated on the server when an order is saved.
- Products and orders use soft deletes.
- The default database is SQLite, so there is no separate database server to install.
