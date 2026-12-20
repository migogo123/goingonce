# GoingOnce – Online Auction Platform

GoingOnce is a full-stack web application for online auctions. Users can put items up for auction, bid on them, follow auctions and get notified, and pay with internal credits through an escrow system: when an auction ends, the winning amount is held and is only released to the seller once the buyer confirms receipt.

It was built by a team of four students for the Database and Web Applications Laboratory course (LBAW) at FEUP, University of Porto, in 2026/27.

## Features

- Registration and login, plus password recovery by email and optional Google sign-in
- Auctions with categories, search and filters
- Bidding with server-side validation and anti-sniping time extensions
- Escrow with internal credits, receipt confirmation and disputes
- User profiles, notifications and account deletion with anonymisation
- Administration area for moderating users and auctions
- Responsive UI

## Tech stack

- **Backend:** PHP 8.3, Laravel 12 (MVC, policies for authorisation)
- **Database:** PostgreSQL 16 (schema in BCNF, indexes, triggers and transactions that enforce the business rules)
- **Frontend:** Blade templates, HTML, CSS and JavaScript
- **Tooling:** Docker, OpenAPI (see [`a7_openapi.yaml`](a7_openapi.yaml))

## Repository layout

```
.
├── database/            # create.sql (schema) and populate.sql (sample data)
├── media/               # Diagrams and wireframes (actors, sitemap, UML)
├── a7_openapi.yaml      # REST API specification
├── docker-compose.yaml  # PostgreSQL + pgAdmin for local development
└── template-laravel/    # The Laravel application
```

## Running locally

Requirements: PHP 8.3 with the `pgsql` and `pdo_pgsql` extensions, Composer and Docker.

```bash
cd template-laravel

# Start PostgreSQL (port 5432) and pgAdmin (http://localhost:4321)
docker compose up -d

# Configure the app
cp .env.thingy .env
composer install
php artisan key:generate

# Create the schema and load the sample data
php artisan db:seed

# Start the app on http://localhost:8000
php artisan serve
```

All sample accounts use the password `password123`. More details on the development setup are in [`template-laravel/README_lbaw.md`](template-laravel/README_lbaw.md).

### Running as a Docker image

The app can also be built into a single image (Nginx + PHP-FPM). Create `template-laravel/.env.production` with your database settings and an app key, then:

```bash
cd template-laravel
docker build -t goingonce .
docker run -d -p 8001:80 goingonce
```

## Team

- Diogo Coelho
- Francisco Torres
- Miguel Ribeiro
- Sara de Mare

Developed as group lbaw2663 for LBAW 2026/27 at FEUP (Faculdade de Engenharia da Universidade do Porto). The Laravel skeleton comes from the course's project template.
