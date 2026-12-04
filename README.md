<div align="center">

# VinFast EV Store

**A full e-commerce website for VinFast electric cars and accessories, built on a hybrid PostgreSQL + MongoDB database.**
PostgreSQL keeps orders, payments and stock correct with ACID transactions, while MongoDB stores a flexible product catalog where every category can define its own attributes.

[![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16-4169E1?logo=postgresql&logoColor=white)](https://www.postgresql.org/)
[![MongoDB](https://img.shields.io/badge/MongoDB-7-47A248?logo=mongodb&logoColor=white)](https://www.mongodb.com/)
[![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)](https://docs.docker.com/compose/)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?logo=bootstrap&logoColor=white)](https://getbootstrap.com/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3-06B6D4?logo=tailwindcss&logoColor=white)](https://tailwindcss.com/)
[![k6](https://img.shields.io/badge/Benchmarks-k6-7D64FF?logo=k6&logoColor=white)](https://k6.io/)

![Home page](docs/screenshots/home.png)

</div>

---

## Screenshots

| Product catalog | Product detail |
|---|---|
| ![Product catalog with filters](docs/screenshots/products.png) | ![Product detail with color picker](docs/screenshots/product-detail.png) |
| **3-step deposit checkout** | **Customer order history** |
| ![Checkout step 1](docs/screenshots/checkout.png) | ![Order history](docs/screenshots/order-history.png) |
| **Admin dashboard** | **Admin order management** |
| ![Admin dashboard](docs/screenshots/admin-dashboard.png) | ![Admin order management](docs/screenshots/admin-orders.png) |

---

## Features

**For customers**
- Browse cars, motorbikes and accessories with search, category, price filters and sorting.
- Product pages with variants, exterior colors, specifications and reviews.
- Place a car deposit in 3 steps: configuration, contact details, payment.
- Shopping cart for accessories, with coupon codes.
- Wishlist, product reviews and test-drive booking.
- Order history and order detail. Customers can only open their own orders.
- News, FAQ, contact form and an About page.

**For administrators** (`/admin`)
- Dashboard: summary cards, 6-month order trend, top products, most searched keywords and most viewed products.
- Order management: search, filter by status and date, confirm payment, and move orders through *pending → confirmed → done* or *cancelled*.
- Product and category management. Categories define their own dynamic attributes, and stock is tracked per variant.
- Users, coupons, news, comments, contacts, FAQ, page content and site settings.

**Under the hood**
- **Polyglot persistence.** PostgreSQL holds users, orders, carts, stock, coupons and reviews. MongoDB holds categories, products (with embedded variants and colors) and user activity logs.
- **Cross-database consistency without 2PC.** PostgreSQL commits first, order lines keep a snapshot of name and price, and MongoDB is updated afterwards with a reconcile script.
- **Concurrency-safe stock.** Inventory rows carry `stock`, `reserved` and `version`, so two buyers cannot take the last unit.
- **Benchmarks.** Scripts in [`bench/`](bench/) measure storage, indexing, query plans, transactions and concurrency on 10k–100k generated records.

---

## Tech Stack

| Layer | Technology |
|---|---|
| Frontend | Server-rendered PHP views, Tailwind CSS, Bootstrap 5, vanilla JavaScript (Fetch API with CSRF tokens) |
| Backend | PHP 8.2 on Apache, MVC with a service layer, `pdo_pgsql` prepared statements |
| Databases | PostgreSQL 16 (transactional core, 23 tables) and MongoDB 7 replica set `rs0` (catalog and analytics) |
| Libraries | [`mongodb/mongodb`](https://github.com/mongodb/mongo-php-library) 2.1 via Composer |
| Admin UI | Srtdash template |
| DevOps | Docker, Docker Compose |
| Benchmarking | Grafana k6, PostgreSQL `EXPLAIN ANALYZE`, MongoDB `explain("executionStats")` |

---

## Getting Started

Everything runs in Docker. You do **not** need PHP, PostgreSQL or MongoDB installed on your machine.

### Prerequisites

- [Git](https://git-scm.com/downloads)
- [Docker Desktop](https://www.docker.com/products/docker-desktop/). On Windows, enable the WSL 2 backend. Start Docker Desktop and wait until it shows *Engine running*.
- About 3 GB of free disk space.

### 1. Clone the repository

```bash
git clone https://github.com/lamelihuynh/vinfast.git
cd vinfast
git checkout develop-hybrid
```

### 2. Configure the environment (optional)

The defaults work out of the box. Create a `.env` file only if a port is already taken on your machine:

```bash
cp .env.example .env
```

| Variable | Default | Purpose |
|---|---|---|
| `APP_PORT` | `8080` | Website port on your machine |
| `PG_HOST_PORT` | `5433` | PostgreSQL port on your machine |
| `MONGO_HOST_PORT` | `27018` | MongoDB port on your machine |
| `SEARCH_MODE` | `regex` | Product search on MongoDB: `regex` or `text` |

### 3. Build and start

```bash
docker compose up -d --build
```

The first run takes about 3–5 minutes. Compose starts the services in order:

1. `postgres` and `mongo` start, and `mongo` initialises the replica set `rs0` (needed for transactions).
2. `mongo-init` creates collections, validators and indexes from `database/mongo/`.
3. `seed` creates the PostgreSQL schema from `database/postgres/` and loads sample data. It only runs on an empty database, so later restarts keep your data.
4. `app` serves the website.

Check that everything is up with `docker compose ps`: `postgres`, `mongo` and `app` should be *running/healthy*, and `mongo-init` and `seed` should be *exited (0)*.

### 4. Open the app

| | URL |
|---|---|
| Website | http://localhost:8080 |
| Admin panel | http://localhost:8080/admin/dashboard |

Test accounts created by `database/seed/seed.php` (local use only):

| Email | Password | Role |
|---|---|---|
| `admin@vinfast.vn` | `Admin@123` | Admin |
| `member@vinfast.vn` | `Member@123` | Customer |

The seed includes 16 cars, 44 accessories, news, FAQ, page content and a few sample orders. For large benchmark datasets (10k / 100k products, orders, reviews and logs), see [`database/seed/README.md`](database/seed/README.md) and [`bench/README.md`](bench/README.md).

### Everyday commands

| Task | Command |
|---|---|
| Start / stop | `docker compose up -d` / `docker compose stop` |
| Follow PHP and Apache logs | `docker compose logs -f app` |
| Rebuild after changing `Dockerfile` or `composer.json` | `docker compose up -d --build` |
| Reset data to the initial seed | `docker compose run --rm seed php database/seed/seed.php --force` |
| Remove everything, including database volumes | `docker compose down -v` |
| Open `psql` | `docker compose exec postgres psql -U vinfast` |
| Open `mongosh` | `docker compose exec mongo mongosh vinfast` |

Code changes to PHP, views, JS and CSS show up on page reload, because the project folder is mounted into the container.

To connect with a desktop client (DBeaver, pgAdmin, Compass):

| Database | Connection |
|---|---|
| PostgreSQL | host `localhost`, port `5433`, database `vinfast`, user `vinfast`, password `vinfast` |
| MongoDB | `mongodb://localhost:27018/?directConnection=true`, database `vinfast` |

### Troubleshooting

| Problem | Fix |
|---|---|
| `port is already allocated` (8080, 5433 or 27018) | Create `.env` from `.env.example`, change the port, then run `docker compose up -d` |
| `seed` or `mongo-init` fails and `app` does not start | Run `docker compose logs seed mongo-init`, fix the error, then `docker compose up -d` again |
| `mongo` is not healthy | Wait about 30 seconds on first start. If it still fails, run `docker compose down -v` and start again |
| `bash\r: not found` | A `.sh` file was converted to CRLF. Run `git rm --cached -r . && git reset --hard` to check it out with LF again |
| Blank page or HTTP 500 | Run `docker compose logs app` |
| Schema changed after a pull | Run `docker compose run --rm mongo-init`, then reset data with the `seed ... --force` command |

---

## Project Structure

```
vinfast/
├── index.php, admin.php     Entry points for the storefront and the admin panel
├── app/
│   ├── controllers/         frontend/ and admin/ controllers
│   ├── services/            Transactions and cross-database aggregation
│   ├── models/              PostgreSQL and MongoDB models
│   ├── helpers/             Auth, validation, views, images, pagination
│   └── views/               Server-rendered templates
├── config/                  Bootstrap, database settings
├── database/
│   ├── postgres/            DDL and indexes
│   ├── mongo/               Collections, validators and indexes
│   └── seed/                Seed and data generator scripts
├── bench/                   Benchmarks per topic (t1–t5)
├── docs/                    Hybrid database plan, topic notes, screenshots
└── public/                  CSS, JS, images, admin template
```
