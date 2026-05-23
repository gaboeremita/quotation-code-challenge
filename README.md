# AIRO Coding Challenge

A travel insurance quotation API built with Laravel 13, featuring JWT-based authentication, a service-oriented calculation layer, and a minimal Blade + Alpine.js frontend.

## Stack

- PHP 8+
- Laravel 13
- MySQL
- [tymon/jwt-auth](https://github.com/tymondesigns/jwt-auth) for JWT authentication
- Pest for testing
- Larastan, Pint and prettier for static analysis and code style
- Tailwind CSS v4 + Alpine.js for the frontend

## Requirements

- PHP 8.3 or higher
- Composer
- Node.js 20+
- MySQL 8+ (or compatible)
- A local web server (Herd, Valet, Sail, or built-in `php artisan serve`)

## Installation

```bash
git clone <repo-url>
cd airo-coding-challenge

composer install
npm install

cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

Configure your database in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=airo_coding_challenge
DB_USERNAME=db_user
DB_PASSWORD=password
```

Run migrations and seed a test user:

```bash
php artisan migrate
php artisan db:seed
```

## Running the application

Start the dev server and Vite:

```bash
php artisan serve
npm run dev
```

Visit `http://localhost:8000/login` to authenticate, then `http://localhost:8000/` for the quotation form.

A seeded user is available with credentials defined in `database/seeders/DatabaseSeeder.php`.

## API

All endpoints expect and return JSON. Authenticated endpoints require an `Authorization: Bearer <token>` header.

### POST /api/login

Authenticates a user and returns a JWT.

**Request:**

```json
{
    "email": "test@example.com",
    "password": "password"
}
```

**Response (200):**

```json
{
    "data": {
        "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
    },
    "message": "User authenticated",
    "status": 200
}
```

### POST /api/quotation

Creates and returns a quotation. Requires authentication.

**Request:**

```json
{
    "age": "28,35",
    "currency_id": "EUR",
    "start_date": "2020-10-01",
    "end_date": "2020-10-30"
}
```

**Response (200):**

```json
{
    "data": {
        "total": "117.00",
        "currency_id": "EUR",
        "quotation_id": 1
    },
    "message": "Quotation created",
    "status": 200
}
```

### GET /api/quotation/{id}

Retrieves an existing quotation by ID. Requires authentication.

**Response (200):**

```json
{
    "data": {
        "total": "117.00",
        "currency_id": "EUR",
        "quotation_id": 1
    },
    "message": "Quotation retrieved",
    "status": 200
}
```

## Frontend architecture

The frontend is built with **Blade templates**, **Alpine.js**, and **Tailwind CSS**.

### Authentication flow

The login page (`resources/views/auth/login.blade.php`) is a simple form with an Alpine component that:

1. Accepts email and password
2. Calls `POST /api/login` via `fetch()`
3. On success, stores the JWT in `sessionStorage` under the key `token`
4. Redirects to the home page

The home page checks `sessionStorage` on load via `x-init`. If no token exists, the user is bounced back to login.

### Quotation form

The quotation form lives in `resources/views/home.blade.php` and is powered by a single Alpine component with two separate UI blocks:

**Create quotation block:**
- Age input uses a **tag-based pattern**
- Users type a single age, press Enter or click "Add", and each age appears as a removable tag/chip
- Internally stored as an array; on submit, joined into a comma-separated string
- Currency is a dropdown enforcing the three valid options (EUR, GBP, USD)
- Start/end dates use native `<input type="date">` for browser-native date pickers and ISO 8601 format
- On success, the form clears for immediate reuse

**Lookup quotation block:**
- A separate form to retrieve a previously created quotation by ID
- Accepts a numeric ID and calls `GET /api/quotation/{id}`
- Displays the retrieved quotation alongside a formatted currency total using `Intl.NumberFormat`

### State management

The Alpine component holds the following state:

```javascript
// Create quotation form
ages: [],              // Array of ages
newAge: '',           // Current input while typing
currency_id: 'EUR',   // Selected currency
start_date: '',       // ISO 8601 date string
end_date: '',         // ISO 8601 date string
error: null,          // Form-level error message
loading: false,       // Request in flight
result: null,         // Successful quotation result

// Lookup quotation form
lookupId: '',         // ID to fetch
lookupError: null,    // Lookup-specific error
lookupLoading: false, // Lookup request in flight
lookupResult: null,   // Retrieved quotation
```

### Fetch integration

All API calls use the native `fetch()` API with explicit headers:

```javascript
fetch('/api/quotation', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'Authorization': `Bearer ${sessionStorage.getItem('token')}`,
    },
    body: JSON.stringify(data),
})
```

The `Authorization` header carries the JWT on each request. On 401 responses, the token is cleared and the user is bounced to login.

### Currency formatting

The `formatCurrency()` helper uses `Intl.NumberFormat` to display totals with proper currency symbols:

```javascript
formatCurrency(amount, currency) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: currency,
    }).format(amount);
}
```

This handles symbol placement and decimal precision automatically.

## Calculation logic

Total premium is calculated as:

```
Total = Σ (Fixed Rate × Age Load × Trip Length)
```

For each age in the request. Fixed rate is 3 per day. Trip length is inclusive of both start and end dates. Age loads:

| Age range | Load |
|-----------|------|
| 18–30     | 0.6  |
| 31–40     | 0.7  |
| 41–50     | 0.8  |
| 51–60     | 0.9  |
| 61–70     | 1.0  |

Calculation logic lives in `app/Services/QuotationCalculator.php`, injected into the controller via Laravel's service container.

(Age cannot be lower than 18 or higher than 70)

## Testing

Run the full test suite:

```bash
./vendor/bin/pest
```

Run a specific file:

```bash
./vendor/bin/pest tests/Feature/QuotationTest.php
```

## Code quality

Format code with Pint:

```bash
./vendor/bin/pint
```

Static analysis with Larastan:

```bash
./vendor/bin/phpstan analyse
```

## Architecture notes

- **Validation** lives in dedicated `FormRequest` classes (`LoginRequest`, `QuotationRequest`, `ShowQuotationRequest`). Controllers receive already-validated data.
- **Calculation logic** is isolated in a service class (`QuotationCalculator`) to keep controllers thin and the math unit-testable in isolation.
- **Custom validation rule** `AgeRange` enforces the 18–70 range on each comma-separated age.
- **Currency** is modeled as a PHP `enum` (`App\Enums\Currency`) and validated via `Rule::enum()`.
- **API responses** use a shared `ApiResponses` trait for consistent structure.
- **Frontend** uses plain Blade + Alpine.js. 
- The JWT is stored in `sessionStorage` and sent on `fetch()` calls. It is acknowledged that in a production environment this would be moved to httpOnly cookies with a refresh token rotation strategy or another more secure strategy.

## Decisions worth flagging

A few requirements were left open to interpretation. Decisions taken:

- **Currency conversion**: not implemented. The `currency_id` is treated as a label since the spec does not define exchange rates. A real implementation would either store fixed per-currency rates or integrate with a live FX API.
- **Age validation**: enforced strictly at 18–70 to match the load table. Ages outside this range return a 422 rather than a fallback calculation.

- **Fetch quotation by ID**: Not included in original requirements. I wanted to take a step further and added quotation retrieval by ID, so users can look up past quotations without re-entering data