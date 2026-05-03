# IRSS — Interpretable Risk Scoring System

A full-stack web application that predicts and analyzes user churn for a fictional SaaS platform. Built as **Milestone 3 of DSCC 261 (Database Systems)**, Team 26 at the University of Rochester.

---

## Overview

IRSS combines a relational database, a PHP REST API, and a multi-page analytics dashboard to surface pre-computed churn predictions alongside supporting behavioral data. The system is designed for four distinct roles: All Users, Product Analyst, Data Scientist, and Admin.

---

## Tech Stack

| Layer | Technology |
|-------|------------|
| Database | MySQL (7 tables, ~900 rows of dummy data) |
| Backend | PHP 7.4+ with PDO, 10 REST-style endpoints |
| Frontend | HTML5, CSS3, Vanilla JavaScript |

---

## Project Structure

```
├── taskB/                  ← Web application (frontend + backend)
│   ├── index.html          ← Platform Overview (all roles)
│   ├── dashboard.html      ← Product & Growth Dashboard
│   ├── data_scientist.html ← Data Scientist Workspace
│   ├── admin.html          ← Admin Panel (full CRUD)
│   ├── db.php              ← PDO database connection
│   ├── style.css           ← Global design system
│   ├── validation.js       ← Client-side validation + static fallback
│   └── api/                ← 10 PHP REST endpoints
├── taskC/                  ← Database setup
│   ├── create.sql          ← DDL: schema definition
│   ├── load.sql            ← DML: dummy data (60 users, 500+ rows)
│   └── readme.txt
├── PROJECT_OVERVIEW.md     ← Full technical deep-dive
└── taskD.txt               ← Deployment notes
```

---

## Features

- **Platform Overview** — Live stat cards (active users, churn rate, avg engagement), top 10 high-risk users table, and per-user profile lookup
- **Growth Dashboard** — Churn segmented by country, subscription tier, and acquisition channel; interactive threshold slider; retention campaign simulator
- **Data Scientist Workspace** — Feature distribution stats, engagement score histogram, model performance metrics (ROC-AUC, PR-AUC, F1), feature importance chart
- **Admin Panel** — Full CRUD for users, events, engagement snapshots, model predictions, and experiment assignments; cascade-delete with warnings

---

## Database Schema

Seven tables centered on a `USER` hub in a star-schema pattern:

`USER` → `SESSION` → `EVENT_LOG`  
`USER` → `ENGAGEMENT_SNAPSHOT`  
`USER` → `CHURN_LABEL`  
`USER` → `MODEL_PREDICTION`  
`USER` → `EXPERIMENT_ASSIGNMENT`

All foreign keys use `ON DELETE CASCADE`. See [PROJECT_OVERVIEW.md](PROJECT_OVERVIEW.md) for full schema documentation.

---

## Running Locally

**Prerequisites:** MySQL, PHP 7.4+

```bash
# 1. Set up the database
mysql -u root < taskC/create.sql
mysql -u root irss_db < taskC/load.sql

# 2. Start the PHP dev server
cd taskB
php -S localhost:8000
```

Then open:
- `http://localhost:8000/index.html` — Platform Overview
- `http://localhost:8000/dashboard.html` — Growth Dashboard
- `http://localhost:8000/data_scientist.html` — DS Workspace
- `http://localhost:8000/admin.html` — Admin Panel

> If running without a server, the frontend falls back to static data embedded in `validation.js`.

---

## Live Demo

[http://betaweb.csug.rochester.edu/~lkoualao/irss/index.html](http://betaweb.csug.rochester.edu/~lkoualao/irss/index.html)
