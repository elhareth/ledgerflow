# LedgerFlow: Production-Grade Inventory & Invoicing System

LedgerFlow is a robust, bilingual (Arabic & English), strictly typed, and highly reliable Minimal Viable Product (MVP) tailored for inventory control, automated invoicing, and precise financial tracking. Built on a modern PHP architecture utilizing **Laravel 11**, **Filament v3**, and a fully versioned **REST API** secured by **Laravel Sanctum**, this platform is designed with an uncompromising focus on financial accuracy, concurrency safety, and data integrity.

---

## 📖 Table of Contents

1. [Project Status](#-project-status)
2. [Key Features](#-key-features)
3. [Why This Project](#-why-this-project)
4. [Architecture Overview](#-architecture-overview)
5. [Technology Stack](#-technology-stack)
6. [Core Components](#-core-components)
7. [Security & Concurrency](#-security--concurrency)
8. [Installation & Setup](#-installation--setup)
9. [Configuration & Environment](#-configuration--environment)
10. [Usage Guide](#-usage-guide)
11. [Developer Documentation (API)](#-developer-documentation-api)
12. [Testing & Quality Assurance](#-testing--quality-assurance)
13. [Engineering Highlights & Skills Demonstrated](#-engineering-highlights--skills-demonstrated)
14. [Project Structure](#-project-structure)
15. [License](#-license)

---

## 📌 Project Status

**Production-Ready MVP.** All core functionality is implemented, thoroughly tested, and fortified against concurrency and precision vulnerabilities. 

---

## ✨ Key Features

### Core Business Logic
* **Append-Only Inventory Ledger:** The `stock_movements` table acts as the absolute source of truth. Inventory totals are dynamically calculated from immutable inbound and outbound movement records, eliminating synchronization drift.
* **Strict Stateful Invoicing:** Invoices traverse a rigid lifecycle (Draft ➔ Confirmed ➔ Cancelled ➔ Returned). Only Drafts can be mutated. Confirmed invoices are locked, and modifications must be executed via cancellation or return workflows.
* **Defensive Financial Arithmetic:** Financial calculations (subtotals, discounts, taxes) strictly utilize the PHP `bcmath` extension internally to eliminate dangerous floating-point precision loss at scale.

### User Interface & Experience
* **Native Bilingual & Directional Support:** Seamless transition between Arabic (Right-to-Left) and English (Left-to-Right) interfaces.
* **Intelligent Theming:** Fully automated Light and Dark modes.
* **Responsive Layout:** A fluid, adaptive Filament panel that functions flawlessly on mobile, tablet, and desktop viewports.

### Developer & Integration
* **Protected REST API:** Every CRUD and transactional endpoint is shielded by token-based Sanctum authentication and explicit role-based authorization.
* **API Standardization:** Consistent API responses via dedicated Laravel `JsonResource` collections and standard HTTP 409 conflict aborts.
* **Auto-Generating Identifiers:** The API intelligently auto-generates sequential, format-compliant invoice numbers (e.g., `SINV-00001`) if omitted by the client.

---

## 🎯 Why This Project

Most SME inventory systems rely on inherently flawed floating-point math and static `current_stock` columns that fall out of sync during concurrent operations. LedgerFlow was engineered specifically to solve these fundamental architectural flaws by enforcing an append-only ledger pattern, pessimistic locking, and arbitrary-precision mathematics.

---

## 🏗 Architecture Overview

LedgerFlow adheres to strict separation of concerns, isolating presentation interfaces from domain business rules.

* **Presentation Layer (Web):** Powered by Filament PHP. Forms and Tables are extracted into dedicated schema classes (`App\Filament\Resources\*\Schemas\*`) to keep Resource classes lean.
* **Presentation Layer (API):** Versioned REST Controllers (`App\Http\Controllers\Api\*`) validate JSON payloads and format responses using API Resources.
* **Domain Layer:** Pure PHP Action classes (`App\Actions\*`) encapsulate critical business logic (e.g., `ConfirmSalesInvoice`, `CancelPurchaseInvoice`). These actions are executed safely inside database transactions and are shared by both the Filament UI and the API to guarantee invariant consistency.
* **Service Layer:** Shared utility engines (`App\Services\InvoiceCalculationService`) handle complex financial arithmetic.

---

## 🛠 Technology Stack

* **Language:** PHP 8.2+
* **Framework:** Laravel 11
* **Admin Panel / UI:** Filament v3 (Livewire 3, Alpine.js, Tailwind CSS)
* **API Authentication:** Laravel Sanctum
* **Database:** MySQL / PostgreSQL / SQLite
* **Testing:** PHPUnit
* **Permissions:** Spatie Laravel Permission
* **Audit Logging:** Spatie Activitylog

---

## 🧩 Core Components

* **Master Data:** Manage foundational entities including Products (with dynamic minimum stock alerts), Categories, Units, Customers, and Suppliers.
* **Sales Module:** Draft sales invoices, apply line-item taxes and discounts, and confirm them to automatically generate outbound stock movements.
* **Purchases Module:** Draft purchase invoices to replenish inventory securely via inbound stock movements.
* **Stock Ledger:** A unified interface providing real-time physical balances and a raw, unfiltered audit trail of all historical inventory changes.
* **Dashboard Insights:** Real-time pulse checks on daily financials and low-stock alerts, backed by automated caching to prevent database strain.

---

## 🛡 Security & Concurrency

Security and data integrity are deeply embedded into the application's design rather than treated as an afterthought.

### Application Security
* **Role-Based Access Control (RBAC):** Every UI Page, Action button, API endpoint, and Dashboard Widget explicitly verifies user roles using Laravel Policies and `Gate::authorize()`. "Hiding a button is not authorization."
* **Mass Assignment Protection:** Eloquent models explicitly define guarded attributes. API controllers strictly filter incoming payloads using `$request->validate()` and `$request->only()`.
* **Data Leak Prevention:** Dashboard aggregate widgets independently enforce `canView()` authorization methods, ensuring authenticated but unauthorized users cannot view financial metrics.

### Concurrency & Integrity Mechanisms
* **Pessimistic Row-Level Locking:** API endpoints and Domain Actions utilize `DB::table()->lockForUpdate()` during critical state transitions. This prevents race conditions where simultaneous requests (e.g., rapid double-clicks) could over-sell inventory or duplicate confirmations.
* **Database Transaction Boundaries:** Complete operational atomicity. Invoice line-item updates and stock deductions are wrapped entirely within `DB::transaction()` closures. If any validation fails (e.g., insufficient stock), the entire database state safely rolls back.
* **Precision Arithmetic:** Financial mutation hooks (e.g., `SalesInvoiceItem::booted()`) exclusively utilize the `bcmath` extension to guarantee absolute mathematical precision, neutralizing floating-point exploitation.

---

## 🚀 Installation & Setup

### Prerequisites
* PHP 8.2+ (with `bcmath` extension installed and enabled)
* Composer
* Node.js & NPM
* A relational database (MySQL, PostgreSQL, or SQLite)

### Step-by-Step Installation

1. **Clone the repository:**
   ```bash
   git clone https://github.com/elhareth/ledgerflow.git
   cd ledgerflow
   ```

2. **Install Dependencies:**
   ```bash
   composer install --optimize-autoloader --no-dev
   npm install && npm run build
   ```

3. **Environment Setup:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Configure Database:**
   Open `.env` and set your database credentials. (For quick evaluation, you can use SQLite).

5. **Run Migrations & Seeders:**
   This provisions the database schema, installs the roles, and sets up the initial Administrator account.
   ```bash
   php artisan migrate --seed
   ```

6. **Serve the Application:**
   ```bash
   php artisan serve
   ```
   Navigate to `http://localhost:8000/admin`. 
   *(Note: View the database seeder output or check the database to find the initial Administrator credentials).*

---

## ⚙️ Configuration & Environment

Important `.env` variables that dictate system behavior:

| Variable | Required | Description | Example |
| -------- | -------- | ----------- | ------- |
| `APP_ENV` | Yes | Defines the environment. | `production` |
| `APP_DEBUG` | Yes | Controls debug output. | `false` |
| `DB_CONNECTION` | Yes | Database driver. | `mysql` |
| `DB_HOST` | Yes | Database host IP/URL. | `127.0.0.1` |
| `DB_PASSWORD` | Yes | Database password. | `YOUR_SECURE_PASSWORD` |

---

## 📖 Usage Guide

### Generating a Sales Invoice
1. Navigate to **Sales Invoices** via the Filament sidebar.
2. Click **New Sales Invoice**.
3. Select a Customer (or type a Cash Customer name) and verify the Date.
4. Add line items in the **Items** section. Selecting a product dynamically populates its default sale price.
5. Click **Create**. The invoice is stored in a **Draft** state.
6. Review the invoice. Click the **Confirm** action to finalize it. 
   *(Note: This action locks the invoice structure and instantly executes an atomic transaction creating negative stock movements to deduct inventory).*

### Handling Insufficient Stock
By default, confirming an invoice for products lacking physical inventory triggers a strict `BUSINESS_CONFLICT` exception, aborting the transaction. To permit back-ordering, navigate to the **Settings** module and enable the `allow_negative_stock` flag.

---

## 🔌 Developer Documentation (API)

The RESTful API is strictly versioned under `/api/v1` and strictly returns standardized JSON resources.

### Authentication
Authenticate via Laravel Sanctum. Send the retrieved token in the `Authorization: Bearer <token>` header for all subsequent requests.
* `POST /api/v1/auth/login` (Expects `email` and `password`)
* `POST /api/v1/auth/logout`
* `GET /api/v1/me`

### API Endpoints
All Master Data objects support standard RESTful verbs (`GET`, `POST`, `PUT`, `DELETE`):
* `/api/v1/categories`
* `/api/v1/products`
* `/api/v1/customers`
* `/api/v1/suppliers`
* `/api/v1/sales-invoices`
* `/api/v1/purchase-invoices`

### Domain Action Endpoints
Execute complex business logic via specialized `POST` endpoints:
* `POST /api/v1/sales-invoices/{id}/confirm`
* `POST /api/v1/sales-invoices/{id}/cancel`
* `POST /api/v1/purchase-invoices/{id}/confirm`
* `POST /api/v1/purchase-invoices/{id}/cancel`

---

## 🧪 Testing & Quality Assurance

LedgerFlow includes a comprehensive automated test suite ensuring business invariants remain uncompromised.

### Running Tests
Execute the PHPUnit suite to verify application integrity:
```bash
php artisan test
```

### Testing Coverage
* **API Validation:** Ensures payload sanitization and rejection of negative quantities.
* **Authorization Checks:** Validates that unauthorized roles (e.g., `Inventory User`) receive HTTP 403 when attempting to access sales endpoints.
* **Concurrency & Integrity:** Verifies that insufficient stock accurately triggers an HTTP 409 Conflict, and that cancellations properly restore historical inventory totals.

---

## 💡 Engineering Highlights & Skills Demonstrated

This project serves as a demonstration of production-grade software engineering competencies:

* **Software Architecture:** Implements a strict separation of concerns, extracting complex mutation logic into reusable, pure-PHP `Action` classes independent of the HTTP request lifecycle.
* **Application Security (AppSec):** Demonstrates defense-in-depth principles through mass-assignment prevention, strict type casting, API endpoint authorization, and widget-level data leak prevention.
* **Reliability Engineering:** Eliminates database race conditions by deploying pessimistic database locking (`lockForUpdate()`) alongside explicit database transaction boundaries, ensuring atomic success or complete rollback.
* **Precision Mathematics:** Overcomes standard hardware floating-point limitations in financial software by mandating the `bcmath` arbitrary-precision extension for all monetary arithmetic.
* **API Design:** Standardizes output contracts utilizing Laravel `JsonResource` collections, guaranteeing predictable schema consumption for external integrators.

---

## 📂 Project Structure

```text
├── app/
│   ├── Actions/        # Shared Domain Logic (Confirm/Cancel Invoices)
│   ├── Filament/       # Admin UI Pages, Resources, and Widgets
│   ├── Http/           # API Controllers, Middleware, and API Resources
│   ├── Models/         # Eloquent ORM Models and booted precision hooks
│   ├── Policies/       # Strict Role-based Authorization checks
│   └── Services/       # Core Utilities (Invoice Calculation)
├── database/           # Migrations, Seeders, and Factories
├── routes/             # web.php, api.php
└── tests/              # Feature and Integration PHPUnit test suites
```

---

## 📜 License

This project is licensed under the [MIT License](LICENSE).

SPDX-License-Identifier: MIT

---
*Architected and engineered for absolute financial precision and concurrency safety.*
