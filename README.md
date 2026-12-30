# Merch Online Shop System

PHP online merchandise store (`vloggers_merch`) configured to run on **Render** (Docker + Apache + PHP 8.2) with **Cloudflare D1** (SQLite) as the database backend.

## Architecture

- **Application**: `Merch online shop system/vloggers_merch/`
- **Database Adapter**: `classes/DBConnection.php` implements a `mysqli`-compatible Cloudflare D1 REST API client (`D1Connection` / `D1Result`) with automatic SQL translation for SQLite/D1.
- **Database Schema & Seed**: `Merch online shop system/vloggers_merch/database/vloggers_merch_d1.sql`
- **Container / Render Config**: `Dockerfile`, `docker-entrypoint.sh`, `render.yaml`

## Deploy on Render

1. Connect this GitHub repository to Render (`New` -> `Blueprint` or `Web Service` using Docker).
2. Set the following **Environment Variables** in Render:
   - `DB_DRIVER` = `d1`
   - `CF_ACCOUNT_ID` = your Cloudflare Account ID
   - `CF_D1_DATABASE_ID` = your Cloudflare D1 Database UUID
   - `CF_D1_DATABASE_NAME` = `Merch-online-shop-system`
   - `CF_API_TOKEN` = your Cloudflare API Token (with D1 Edit permission)
3. Deploy! Render automatically builds the `Dockerfile` and routes traffic to `$PORT`.

## Local Development

1. Copy `.env.example` to `.env` and fill in your Cloudflare D1 credentials.
2. Run with Docker:
   ```bash
   docker build -t merch-shop .
   docker run -p 8080:10000 --env-file .env merch-shop
   ```
   Open `http://localhost:8080`.
