# IRSS — Interpretable Risk Scoring System
## Comprehensive Project Overview for Interview Preparation

---

## Table of Contents

1. [What Is This Project?](#1-what-is-this-project)
2. [Project Structure](#2-project-structure)
3. [Database Schema — Deep Dive](#3-database-schema--deep-dive)
4. [Database Relationships & Design Rationale](#4-database-relationships--design-rationale)
5. [SQL Files — create.sql and load.sql](#5-sql-files--createsql-and-loadsql)
6. [PHP Database Connection — db.php](#6-php-database-connection--dbphp)
7. [API Endpoints — Every Endpoint Explained](#7-api-endpoints--every-endpoint-explained)
8. [Frontend Pages — What Each Does](#8-frontend-pages--what-each-does)
9. [CSS & JavaScript Architecture](#9-css--javascript-architecture)
10. [Dummy Data — Structure and Rationale](#10-dummy-data--structure-and-rationale)
11. [Key Analytical Insights in the Data](#11-key-analytical-insights-in-the-data)
12. [How to Run the Project](#12-how-to-run-the-project)
13. [Role-Based Access Design](#13-role-based-access-design)
14. [Practice Questions & Model Answers](#14-practice-questions--model-answers)

---

## 1. What Is This Project?

**IRSS** (Interpretable Risk Scoring System) is a full-stack web application built for a fictional SaaS platform. Its core purpose is to **predict and analyze user churn** — identifying which users are likely to stop using the platform within the next 30 days so that product and business teams can intervene.

The system combines:
- A **MySQL relational database** that stores users, their behavioral data, machine learning predictions, and A/B experiment assignments
- A **PHP backend API** that queries the database and returns JSON data
- A **multi-page HTML/CSS/JS frontend dashboard** that visualizes the data for different roles within a company

This is not a deployed ML system in production — it is a **data platform and analytics dashboard** that sits on top of pre-computed churn predictions. The "model" output (predicted churn probabilities) is already loaded into the database, and the frontend surfaces those predictions alongside supporting behavioral features.

The project was built as **Milestone 3 of DSCC 261 (Database Systems)**, Team 26.

---

## 2. Project Structure

```
milestone3 2/
├── taskA.pdf               ← Original assignment requirements
├── taskB/                  ← The web application (frontend + backend)
│   ├── index.html          ← Platform Overview (all roles)
│   ├── dashboard.html      ← Product & Growth Dashboard
│   ├── data_scientist.html ← Data Scientist Workspace
│   ├── admin.html          ← Admin Panel (CRUD operations)
│   ├── db.php              ← Central database connection (PDO)
│   ├── style.css           ← Global design system & styles
│   ├── validation.js       ← Client-side validation + static fallback data
│   └── api/                ← 10 PHP REST-style endpoints
│       ├── overview.php
│       ├── dashboard_stats.php
│       ├── user_lookup.php
│       ├── admin_users.php
│       ├── admin_sessions.php
│       ├── admin_events.php
│       ├── admin_snapshots.php
│       ├── admin_predictions.php
│       ├── admin_experiments.php
│       └── ds_stats.php
├── taskC/                  ← Database setup files
│   ├── create.sql          ← DDL: schema definition (tables, constraints)
│   ├── load.sql            ← DML: 60 users + 500+ rows of dummy data
│   └── readme.txt          ← Instructions for setting up the database
└── taskD.txt               ← Deployment notes and role descriptions
```

**The key separation:** `taskC/` defines and populates the database; `taskB/` is the web application that reads from and writes to it. They connect through `db.php`.

---

## 3. Database Schema — Deep Dive

The database is named **`irss_db`** and contains **7 tables**. Every table is explained below with full column definitions, data types, constraints, and the reasoning behind each design decision.

---

### TABLE 1: `USER`

**Purpose:** The central entity of the system. Every other table references this one. Stores the demographic and acquisition profile of each platform user.

| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| `user_id` | `INT` | `AUTO_INCREMENT PRIMARY KEY` | Surrogate key, auto-assigned |
| `signup_date` | `DATE` | `NOT NULL` | When the user created their account |
| `country` | `VARCHAR(50)` | `NOT NULL` | 10 countries in the dummy data |
| `device_type` | `VARCHAR(30)` | `NOT NULL`, `CHECK IN ('mobile','desktop','tablet')` | Enforced at DB level |
| `acquisition_channel` | `VARCHAR(50)` | `DEFAULT NULL` | How they found the platform |
| `subscription_type` | `VARCHAR(30)` | `NOT NULL DEFAULT 'free'`, `CHECK IN ('free','basic','premium')` | Tier enforced via CHECK constraint |

**Design rationale:**
- `CHECK` constraints on `device_type` and `subscription_type` enforce domain integrity at the database level, not just in the app. This means even a raw SQL `INSERT` cannot store an invalid value.
- `acquisition_channel` is nullable because not every user's origin is known.
- `signup_date` is a `DATE` (not `DATETIME`) because only day-level granularity matters for user cohort analysis.

**60 users in the dataset** across: USA, Canada, UK, Germany, France, Australia, India, Japan, Brazil, Mexico. Signup dates span 2023-01-05 to 2023-12-25.

---

### TABLE 2: `SESSION`

**Purpose:** Records each individual login session a user has. One user can have many sessions. This is the primary source of engagement behavioral data.

| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| `session_id` | `INT` | `AUTO_INCREMENT PRIMARY KEY` | Surrogate key |
| `user_id` | `INT` | `NOT NULL`, `FK → USER(user_id) ON DELETE CASCADE` | Links session to a user |
| `session_start` | `DATETIME` | `NOT NULL` | Millisecond-level precision not needed |
| `session_end` | `DATETIME` | `DEFAULT NULL` | Null if session is still active |
| `session_duration` | `FLOAT` | `DEFAULT NULL` | Duration in **minutes**, computed field |
| `device_os` | `VARCHAR(30)` | `NOT NULL` | OS used for that session |

**Design rationale:**
- `ON DELETE CASCADE` means if a user is deleted, all their sessions are automatically removed — no orphaned rows.
- `session_end` and `session_duration` are both nullable because a session in progress has no end time yet. `session_duration` is a redundant computed column stored for query performance (avoids recomputing `TIMESTAMPDIFF` every query).
- Device OS is captured per-session (not per-user) because users can switch devices between sessions.

**100+ sessions** in the dataset; sessions dated January–February 2024; durations range 5–105 minutes.

---

### TABLE 3: `EVENT_LOG`

**Purpose:** Granular tracking of every user action within a session. This is the raw behavioral event stream.

| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| `event_id` | `INT` | `AUTO_INCREMENT PRIMARY KEY` | Surrogate key |
| `session_id` | `INT` | `NOT NULL`, `FK → SESSION(session_id) ON DELETE CASCADE` | Links to specific session |
| `user_id` | `INT` | `NOT NULL`, `FK → USER(user_id) ON DELETE CASCADE` | Denormalized for query speed |
| `event_type` | `VARCHAR(50)` | `NOT NULL` | `page_view`, `click`, `like`, `share`, `purchase` |
| `event_timestamp` | `DATETIME` | `NOT NULL` | When the action occurred |
| `event_value` | `FLOAT` | `DEFAULT NULL` | Dollar amount for purchase events |

**Design rationale:**
- `user_id` is technically derivable through `session_id → SESSION → user_id`, but it is **denormalized** here intentionally. This allows direct queries like "all events for user X" without an extra JOIN, which is important for high-frequency analytics queries.
- `event_value` is NULL for non-monetary events and stores dollar values for purchases — a single column covers both cases rather than having a separate `purchases` table.
- Both `ON DELETE CASCADE` foreign keys (to session and to user) ensure complete cleanup when either parent is removed.

**520+ events** in the dataset; event type distribution: `page_view` most common, then `click`, `like`, `share`, `purchase` least frequent.

---

### TABLE 4: `ENGAGEMENT_SNAPSHOT`

**Purpose:** Pre-computed 30-day rolling window aggregate features per user. These are the **input features** fed into the churn prediction model.

| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| `snapshot_id` | `INT` | `AUTO_INCREMENT PRIMARY KEY` | Surrogate key |
| `user_id` | `INT` | `NOT NULL`, `FK → USER(user_id) ON DELETE CASCADE` | Links to user |
| `snapshot_date` | `DATE` | `NOT NULL` | The "as of" date of the 30-day window |
| `sessions_last_30d` | `INT` | `NOT NULL DEFAULT 0` | Session count in the window |
| `avg_session_duration` | `FLOAT` | `NOT NULL DEFAULT 0.0` | Avg minutes per session |
| `total_events_last_30d` | `INT` | `NOT NULL DEFAULT 0` | Total events fired |
| `purchases_last_30d` | `INT` | `NOT NULL DEFAULT 0` | Purchase event count |
| `engagement_score` | `FLOAT` | `NOT NULL DEFAULT 0.0` | Composite score, range 0–100 |
| *(unique constraint)* | | `UNIQUE(user_id, snapshot_date)` | One snapshot per user per date |

**Design rationale:**
- This is a **materialized aggregate** — instead of recomputing session/event counts on every dashboard load, a batch process computes them once and writes to this table. This is a common pattern in data platforms (similar to a "feature store").
- The `UNIQUE(user_id, snapshot_date)` constraint prevents duplicate computation and enables upsert via `ON DUPLICATE KEY UPDATE` — if you re-run the feature computation for the same date, it updates rather than inserting a duplicate.
- `DEFAULT 0` (not NULL) on all metrics because a user who had no sessions still has a valid snapshot with zero activity.
- `engagement_score` is a derived composite metric (not raw data) that combines multiple features into a single 0–100 score for quick dashboard display.

**60 snapshots** — one per user; snapshot dates are 2024-01-31 (34 users) and 2024-02-29 (26 users); scores range 4.0–92.1.

---

### TABLE 5: `CHURN_LABEL`

**Purpose:** The **ground truth target variable** for the ML model. Records whether a user actually churned within 30 days after an evaluation date.

| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| `label_id` | `INT` | `AUTO_INCREMENT PRIMARY KEY` | Surrogate key |
| `user_id` | `INT` | `NOT NULL`, `FK → USER(user_id) ON DELETE CASCADE` | Links to user |
| `evaluation_date` | `DATE` | `NOT NULL` | The date churn was assessed |
| `churned_within_30d` | `BOOLEAN` | `NOT NULL` | 1 = churned, 0 = retained |
| *(unique constraint)* | | `UNIQUE(user_id, evaluation_date)` | One label per user per eval date |

**Design rationale:**
- This is a binary classification label. `BOOLEAN` in MySQL is stored as `TINYINT(1)` — 1 for churned, 0 for retained.
- The `UNIQUE` constraint prevents labeling the same user twice for the same period.
- Separating labels into their own table (rather than putting a `churned` column on `USER`) supports multiple evaluation cohorts over time — you can label the same user in January and again in February without ambiguity.

**60 labels** total; overall churn rate **48.3%** (29 of 60 users churned).

---

### TABLE 6: `MODEL_PREDICTION`

**Purpose:** Stores the output of the churn prediction model — a probability (0–1) and binary label for each user, per model version and date.

| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| `prediction_id` | `INT` | `AUTO_INCREMENT PRIMARY KEY` | Surrogate key |
| `user_id` | `INT` | `NOT NULL`, `FK → USER(user_id) ON DELETE CASCADE` | Links to user |
| `prediction_date` | `DATE` | `NOT NULL` | Date the model was run |
| `predicted_probability` | `FLOAT` | `NOT NULL`, `CHECK BETWEEN 0.0 AND 1.0` | Model confidence score |
| `predicted_label` | `BOOLEAN` | `NOT NULL` | 1 = predicted to churn (threshold: ≥0.5) |
| `model_version` | `VARCHAR(20)` | `NOT NULL` | e.g., `v1.0`, `v2.0` |
| *(unique constraint)* | | `UNIQUE(user_id, prediction_date, model_version)` | One prediction per user per run |

**Design rationale:**
- Storing `model_version` allows side-by-side comparison of different model iterations without overwriting old predictions.
- The `CHECK BETWEEN 0.0 AND 1.0` constraint enforces valid probability range at the DB level.
- `predicted_label` is derived from `predicted_probability` (≥ 0.5 = True) but is stored redundantly for fast querying — avoids conditional logic in every query.
- The three-column unique key `(user_id, prediction_date, model_version)` allows a user to have predictions from different model versions on the same date, but prevents running the same model twice for the same user on the same day.

**57 predictions** across 2 versions: v1.0 (34 users, Feb 1 2024), v2.0 (23 users, Mar 1 2024). Probabilities range 0.03–0.94.

---

### TABLE 7: `EXPERIMENT_ASSIGNMENT`

**Purpose:** Tracks which users are enrolled in which A/B experiments and which group they belong to.

| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| `experiment_id` | `INT` | `NOT NULL`, part of composite PK | Which experiment |
| `user_id` | `INT` | `NOT NULL`, `FK → USER(user_id) ON DELETE CASCADE`, part of composite PK | Which user |
| `experiment_group` | `VARCHAR(30)` | `NOT NULL` | `control`, `treatment_A`, `treatment_B` |
| `assignment_date` | `DATE` | `NOT NULL` | When user was enrolled |
| *(primary key)* | | `PRIMARY KEY(experiment_id, user_id)` | Composite PK — no surrogate key |

**Design rationale:**
- The composite `PRIMARY KEY(experiment_id, user_id)` is the most important design choice here. It enforces that **a user can be assigned to an experiment exactly once** — no accidental double-enrollment. Using a composite PK means you don't need a surrogate key, because the natural key (experiment + user) is already unique.
- No separate `EXPERIMENT` table was created (you could add one), but the experiment metadata (name, description) is instead embedded in the frontend for simplicity.
- `ON DELETE CASCADE` ensures experiment assignments are cleaned up if a user is deleted.

**30 assignments** across 2 experiments:
- Experiment 1 (Retention Notification Test, 2024-01-15): 15 users in 3 groups
- Experiment 2 (Discount Coupon for At-Risk Users, 2024-02-01): 15 users in 2 groups

---

## 4. Database Relationships & Design Rationale

### Entity-Relationship Summary

```
USER (1) ─────────────────── (M) SESSION
USER (1) ─────────────────── (M) EVENT_LOG       ← also FK to SESSION
USER (1) ─────────────────── (M) ENGAGEMENT_SNAPSHOT
USER (1) ─────────────────── (M) CHURN_LABEL
USER (1) ─────────────────── (M) MODEL_PREDICTION
USER (1) ─────────────────── (M) EXPERIMENT_ASSIGNMENT
SESSION (1) ──────────────── (M) EVENT_LOG
```

**USER is the hub.** Every other table has a foreign key back to `USER`. This is a **star-schema-like design** centered on the user entity, which makes it easy to answer questions like "give me everything about user X" with a series of simple joins.

### Why CASCADE DELETE Everywhere?

`ON DELETE CASCADE` is set on all foreign keys pointing to `USER`. The reasoning: if a user account is deleted (by request, GDPR, admin action), all their associated data — sessions, events, snapshots, predictions, labels, experiments — should be removed automatically. This prevents orphaned rows (e.g., an `EVENT_LOG` row with a `user_id` that no longer exists in `USER`), which would violate referential integrity.

Similarly, `EVENT_LOG` cascades on `SESSION`. If a session is deleted, its events go with it.

### Why UNIQUE Constraints on ENGAGEMENT_SNAPSHOT and CHURN_LABEL?

`UNIQUE(user_id, snapshot_date)` on snapshots and `UNIQUE(user_id, evaluation_date)` on labels ensure idempotent writes — if you re-run a batch job, it updates existing rows rather than inserting duplicates. This is enabled by MySQL's `ON DUPLICATE KEY UPDATE` syntax in `admin_snapshots.php`.

### Normalization Level

The schema is roughly **3NF (Third Normal Form)** with one intentional denormalization: `user_id` in `EVENT_LOG`. Strictly normalized, you'd derive it from `session_id → SESSION.user_id`. But for analytics (e.g., "how many events did user X fire today?"), the extra join is unnecessary overhead on a read-heavy system, so `user_id` is stored directly on `EVENT_LOG`.

---

## 5. SQL Files — create.sql and load.sql

### `create.sql` (DDL)

- Drops and recreates the `irss_db` database to ensure a clean slate
- Creates all 7 tables in the correct foreign key dependency order:
  - `USER` first (no dependencies)
  - `SESSION` second (depends on `USER`)
  - `EVENT_LOG` third (depends on both `USER` and `SESSION`)
  - `ENGAGEMENT_SNAPSHOT`, `CHURN_LABEL`, `MODEL_PREDICTION`, `EXPERIMENT_ASSIGNMENT` last (all depend only on `USER`)
- All `CHECK` constraints, `UNIQUE` constraints, and `DEFAULT` values are defined here

**Why the order matters:** You cannot create a table with a foreign key to a table that doesn't exist yet. If you tried to create `SESSION` before `USER`, MySQL would reject it.

### `load.sql` (DML)

- Inserts data in the same dependency order:
  - 60 `USER` rows
  - 100+ `SESSION` rows (linked to user_ids 1–60)
  - 520+ `EVENT_LOG` rows (linked to session_ids)
  - 60 `ENGAGEMENT_SNAPSHOT` rows
  - 60 `CHURN_LABEL` rows
  - 57 `MODEL_PREDICTION` rows
  - 30 `EXPERIMENT_ASSIGNMENT` rows

- Data is designed to be **internally consistent and analytically meaningful**:
  - Users with low engagement scores (< 20) almost always have `churned_within_30d = 1`
  - Predicted probabilities (v2.0 > v1.0 for calibration quality) align with actual churn labels
  - Free-tier users overwhelmingly churn vs. premium users
  - Session timestamps fall after signup dates (no temporal inconsistencies)

---

## 6. PHP Database Connection — db.php

```php
$host   = 'localhost';
$dbname = 'irss_db';
$user   = 'root';
$pass   = '';

$pdo = new PDO(
    "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
    $user,
    $pass
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
```

### What This Does

- Creates a single **PDO (PHP Data Objects)** connection to the MySQL database
- `charset=utf8mb4` ensures Unicode support (handles emoji, non-ASCII characters)
- `PDO::ERRMODE_EXCEPTION` means any SQL error throws a PHP `PDOException` — errors are catchable, not silently swallowed
- `PDO::FETCH_ASSOC` means query results come back as associative arrays (column name as key) rather than numeric arrays — cleaner code in API files

### Why PDO?

PDO is the standard PHP database abstraction layer. The main advantage is **prepared statements**, which prevent SQL injection. Every API endpoint uses `$pdo->prepare()` followed by `$stmt->execute()` with bound parameters — user input is never directly concatenated into SQL strings (with one exception in `admin_users.php` which uses a cast-to-int for the delete check).

### How Each API File Uses It

Every PHP file in `api/` starts with `require_once '../db.php';`. This gives them access to the `$pdo` connection object. The connection is created fresh per HTTP request (PHP doesn't maintain persistent connections between requests by default in this setup).

---

## 7. API Endpoints — Every Endpoint Explained

All endpoints live in `taskB/api/`. They all:
- Set `Content-Type: application/json` header
- Return JSON responses
- Use the shared `$pdo` connection from `db.php`
- Handle errors by returning JSON with an `error` key and an appropriate HTTP status code

---

### `overview.php` — Platform Summary

**Method:** GET  
**Called by:** `index.html` on page load  
**Returns:**

```json
{
  "total_users": 60,
  "churned_count": 29,
  "churn_rate": 48.33,
  "avg_engagement": 42.7,
  "high_risk_count": 14,
  "top_high_risk_users": [...],
  "churn_trend": [...]
}
```

**Key queries:**
- `COUNT(*)` from `USER` → total users
- `SUM(churned_within_30d) / COUNT(*) * 100` from `CHURN_LABEL` → churn rate
- `AVG(engagement_score)` from `ENGAGEMENT_SNAPSHOT`
- Multi-table JOIN: `MODEL_PREDICTION` → `USER` → `ENGAGEMENT_SNAPSHOT` → `CHURN_LABEL`, filtered for `predicted_probability > 0.70`, ordered by probability DESC, LIMIT 10

---

### `dashboard_stats.php` — Growth Analytics

**Method:** GET  
**Called by:** `dashboard.html` on page load  
**Returns:** Segmented churn breakdowns + all predicted probabilities  
**Key queries:**
- Churn rate by **country**: `GROUP BY u.country` joining `USER` and `CHURN_LABEL`
- Churn rate by **subscription**: `GROUP BY u.subscription_type`
- Churn rate by **acquisition channel**: `GROUP BY u.acquisition_channel`
- Full array of predicted probabilities for the threshold slider
- January cohort 30-day retention rate

This endpoint does the most complex SQL — multiple GROUP BY aggregations, each requiring a JOIN across `USER` and `CHURN_LABEL`.

---

### `user_lookup.php` — Individual User Profile

**Method:** GET  
**Query parameter:** `?id=<user_id>`  
**Called by:** User lookup form on `index.html`  
**Returns:** Complete profile for one user:

```json
{
  "user_id": 5,
  "country": "USA",
  "subscription_type": "premium",
  "device_type": "mobile",
  "signup_date": "2023-03-15",
  "acquisition_channel": "organic",
  "snapshot": { "engagement_score": 72.4, "sessions_last_30d": 4, ... },
  "prediction": { "predicted_probability": 0.12, "predicted_label": false, "model_version": "v2.0" },
  "label": { "churned_within_30d": false, "evaluation_date": "2024-02-29" }
}
```

**Error handling:**
- Missing or non-numeric `id` → HTTP 400 + `{"error": "Invalid user ID"}`
- User not found → HTTP 404 + `{"error": "User not found"}`

**Queries:** Four separate queries with `WHERE user_id = ?` (prepared statement), each fetching the latest record using `ORDER BY ... DESC LIMIT 1`.

---

### `admin_users.php` — User CRUD

**Method:** GET + POST (with CORS headers)  
**Called by:** Admin panel forms  

**GET:** Returns first 10 users from `USER` table  
**POST (action=insert):** Inserts a new user record  
**POST (action=update_subscription):** Updates `subscription_type` for a given user_id  
**POST (action=delete):** Deletes a user (cascades to all dependent tables)

**Input parsing:** Reads raw POST body as JSON (`json_decode(file_get_contents('php://input'))`), then validates required fields before executing.

---

### `admin_sessions.php` — Session Browser

**Method:** GET only (read-only)  
**Called by:** Session Browser section of `admin.html`  
**Returns:** First 10 sessions + total count  
**No write operations** — sessions are created by user activity, not manually.

---

### `admin_events.php` — Event Log Management

**Method:** GET + POST  
**Called by:** Event Log Entry section of `admin.html`  

**GET:** Most recent 10 events + total count (ordered by `event_timestamp DESC`)  
**POST (insert):** Inserts a new event. Validates that both the `user_id` and `session_id` exist before inserting.

---

### `admin_snapshots.php` — Engagement Snapshot Upsert

**Method:** GET + POST  
**Called by:** Engagement Snapshot section of `admin.html`  

**Key feature — UPSERT:**
```sql
INSERT INTO ENGAGEMENT_SNAPSHOT (...) VALUES (...)
ON DUPLICATE KEY UPDATE
  sessions_last_30d = VALUES(sessions_last_30d),
  avg_session_duration = VALUES(avg_session_duration),
  ...
```
This means you can submit the same (user_id, snapshot_date) pair multiple times and it will update rather than error out. Critical for re-running feature computation.

---

### `admin_predictions.php` — Model Prediction Logging

**Method:** GET + POST  
**Called by:** Model Management section of `admin.html`  

**GET:** Returns model summary stats + first 10 predictions  
**POST (insert):** Logs a new model prediction  

**Auto-derives `predicted_label`:**
```php
$predicted_label = ($predicted_probability >= 0.5) ? 1 : 0;
```
The caller only needs to provide the probability — the label is computed server-side.

**Duplicate handling:** If the unique constraint fires (same user + date + model version already exists), returns HTTP 409 Conflict with a clear error message.

---

### `admin_experiments.php` — Experiment Assignment

**Method:** GET + POST  
**Called by:** Experiment Assignment section of `admin.html`  

**GET:** Returns experiment summary — experiment_id, enrolled count, start date, distinct groups  
**POST (assign):** Assigns a user to an experiment group  

**Duplicate handling:** The composite primary key `(experiment_id, user_id)` prevents double-enrollment. Duplicate insert attempts return HTTP 409 with `{"error": "User already assigned to this experiment"}`.

---

### `ds_stats.php` — Data Scientist Analytics

**Method:** GET  
**Called by:** `data_scientist.html` on page load  
**Returns:** Advanced statistics for model analysis:

```json
{
  "feature_stats": {
    "avg_sessions": 1.65, "std_sessions": 1.2, "max_sessions": 5,
    "avg_duration": 43.7, "avg_events": 5.7, "avg_purchases": 0.65
  },
  "engagement_histogram": [
    {"bin": "0-10", "count": 8},
    {"bin": "10-20", "count": 12},
    ...
  ],
  "churn_by_subscription": [...],
  "churn_by_country": [...],
  "churn_by_channel": [...]
}
```

**Most complex SQL:** Uses `STDDEV()`, `MAX()`, `AVG()`, multi-table JOINs with `GROUP BY`, and `CASE` expressions for histogram binning — all in a single endpoint.

---

## 8. Frontend Pages — What Each Does

### `index.html` — Platform Overview

**Who sees it:** All roles (read-only public-facing summary)  
**What it shows:**
- 4 stat cards: Active Users (60), Churn Rate (%), Avg Engagement Score, High-Risk User Count
- Churn Rate by Cohort — animated bar chart comparing Jan and Feb evaluation cohorts
- User Lookup form — enter a user ID (1–60) to pull up their full profile
- Top 10 High-Risk Users table — sorted by predicted churn probability

**Data flow:** On page load, JavaScript calls `fetch('../api/overview.php')`, receives JSON, and populates all elements dynamically. If the API is unavailable, `validation.js` provides a static fallback with all 60 users hardcoded.

---

### `dashboard.html` — Product & Growth Dashboard

**Who sees it:** Product Analyst, Data Scientist, Admin  
**What it shows:**
- 5 stat cards including "Revenue at Risk" (computed as high-risk users × avg revenue per user)
- Churn Risk by Segment: bar charts for country, subscription tier, and acquisition channel
- Threshold Configurator: a slider from 0.03 to 0.95 that dynamically updates the count of "high-risk" users based on chosen cutoff
- Retention Campaign Simulator: table showing 3 targeting scenarios (Top 5%, High-Risk >0.70, All Scored) with projected users retained and revenue saved

**Dynamic calculation (threshold slider):**
A hardcoded array of 43 predicted probabilities is sorted descending. As the slider moves, JavaScript counts how many values exceed the threshold and updates the UI in real-time without an API call.

**Data flow:** Calls `dashboard_stats.php` for segmented churn data. Some metrics (retention curve, revenue projections) are computed client-side from assumptions (28% intervention acceptance rate, $28 avg revenue per user).

---

### `data_scientist.html` — Data Scientist Workspace

**Who sees it:** Data Scientist, Admin  
**What it shows:**
- Dataset Extraction Filters: date range, country, subscription, experiment group (demonstrates what a data export form would look like)
- Feature Distribution stats: mean, std dev, max for all 4 engagement features
- Engagement Score Histogram: 6-bin bar chart (0–10, 10–20, 20–40, 40–60, 60–80, 80–100)
- Model Performance table: 7 metrics including ROC-AUC (0.842), PR-AUC (0.391), Recall@10%, Precision@10%, F1, Accuracy, Brier Score
- Feature Importance chart: 6 features ranked by importance
- Churn rate by subscription type table with avg engagement score and avg predicted probability
- Raw table views: first 10 rows of `ENGAGEMENT_SNAPSHOT`, `CHURN_LABEL`, `MODEL_PREDICTION`

**Data flow:** Calls `ds_stats.php` for live statistics. Model performance metrics are **hardcoded** in the HTML — they represent what a real model evaluation would produce, but since there's no actual ML model running, these numbers are static.

---

### `admin.html` — Admin Panel

**Who sees it:** Admin only  
**Full CRUD capabilities across 6 sections:**

1. **User Management** — Insert new user, update subscription tier for existing user
2. **Event Log Entry** — Manually add an event record (for data correction/testing)
3. **Engagement Snapshot** — Submit new/updated snapshots (upsert)
4. **Model Management** — View model status, log a new prediction
5. **Experiment Assignment** — Assign users to A/B experiment groups
6. **Session Browser** — Read-only view of session records
7. **Delete Zone** — Permanent user deletion with cascade warning

**All forms** use an `apiPost(url, data)` helper function that:
1. Sets `Content-Type: application/json`
2. Sends `JSON.stringify(data)` as the body
3. Parses the JSON response
4. Calls `showToast(message, type)` to display success/error notification

---

## 9. CSS & JavaScript Architecture

### `style.css` — Design System

The entire UI uses a **dark, data-dashboard aesthetic**:

- **Colors:** Deep navy base (`#0a0e1a`), surface panels (`#111827`), electric teal accent (`#00d4b4`), amber warning (`#f59e0b`), red danger (`#ef4444`), green success (`#10b981`)
- **Typography:** DM Sans for UI text, JetBrains Mono for all data/numbers
- **Layout:** Fixed 220px left sidebar + scrollable main content area, built with Flexbox
- **Components:** Stat cards, bar chart rows with animated fill, data tables, color-coded badges, form inputs with live validation styling, toast notifications

**Bar chart animation:** Chart fills start at `width: 0` and animate to target width over 300ms using CSS transitions. Values are set via JavaScript `el.style.width = value + '%'` after a short delay.

---

### `validation.js` — Client-Side Logic

**Toast Notifications:** `showToast(message, type)` creates a div in the top-right corner with color coding (green for success, red for error), auto-dismisses after 3.2 seconds.

**Validators object:**
```js
Validators = {
  required:      value => value.trim().length > 0,
  positiveInt:   value => Number.isInteger(+value) && +value > 0,
  nonNegativeInt: value => Number.isInteger(+value) && +value >= 0,
  probability:   value => +value >= 0.0 && +value <= 1.0,
  email:         value => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value),
  date:          value => /^\d{4}-\d{2}-\d{2}$/.test(value),
  float:         value => !isNaN(parseFloat(value)),
  score:         value => +value >= 0 && +value <= 100
}
```

**Live validation:** Inputs get `addEventListener('blur', ...)` and `addEventListener('input', ...)` handlers that call `showFieldError(input, message)` to visually mark invalid fields before form submission.

**Static Fallback Data (`STATIC_USERS`):** All 60 users with their `engagement_score`, `predicted_probability`, and `churned` flag are hardcoded in this file. If the PHP API is unreachable (e.g., running the HTML without a server), the frontend falls back to this data to still render the dashboard.

---

## 10. Dummy Data — Structure and Rationale

The dummy data is not random — it is designed to tell a **coherent analytical story** that demonstrates realistic churn dynamics.

### Users (60 total)

- **Subscription mix:** 26 free, 17 basic, 17 premium — reflects a freemium platform reality where most users are on the free tier
- **Geographic spread:** 10 countries, with USA and Canada having the most users
- **Acquisition channels:** organic (17), paid (16), referral (15), social (12)
- **Signup dates:** Spread across all of 2023, creating a realistic 6–12 month observation window

### Engagement Snapshots — Feature Distribution

| Feature | Mean | Range | Notes |
|---------|------|-------|-------|
| `sessions_last_30d` | 1.65 | 1–5 | Right-skewed — most users have 1–2 sessions |
| `avg_session_duration` | 43.7 min | 5–90 min | Fairly uniform |
| `total_events_last_30d` | 5.7 | 1–20 | Right-skewed |
| `purchases_last_30d` | 0.65 | 0–3 | Most users have 0 purchases |
| `engagement_score` | ~42 | 4.0–92.1 | Normally distributed, slight right skew |

### Churn Labels — The Story

- **Free tier:** 80.8% churn → free users are highly likely to leave without a paid commitment
- **Basic tier:** 41.2% churn → moderate retention
- **Premium tier:** 5.9% churn → nearly no churn (invested in the platform)
- **Low engagement (< 20 score):** Nearly 100% churn
- **High engagement (> 70 score):** Near 0% churn
- **Australia/Brazil:** 80% churn rate (highest)
- **UK:** 16.7% churn rate (lowest)
- **Organic acquisition:** 52.9% churn — users who found you organically are harder to retain than paid/referred

### Model Predictions — Calibration

The predicted probabilities in `MODEL_PREDICTION` are designed to be reasonably well-calibrated:
- Users predicted ≥ 0.70 mostly actually churned (`churned_within_30d = 1`)
- Users predicted ≤ 0.20 mostly did not churn
- This creates a realistic ROC-AUC of ~0.84 — good but not perfect

v2.0 improves on v1.0 slightly, which is shown in the Model Management section of the admin panel.

### Experiments — Realistic A/B Design

- **Experiment 1 (Retention Notification):** Tests 3 groups — control, treatment_A (email notification), treatment_B (push notification)
- **Experiment 2 (Discount Coupon):** Targets at-risk users with a discount offer — control vs. treatment_A

Both are realistic churn-intervention experiments a real product team would run.

---

## 11. Key Analytical Insights in the Data

These are the findings a TA might ask you to explain:

### 1. Subscription tier is the strongest churn predictor
Free: 80.8% → Basic: 41.2% → Premium: 5.9%. A 13.7× difference between free and premium. This makes business sense — premium users have financial skin in the game.

### 2. Engagement score is the most predictive feature
It subsumes sessions, events, and purchases into one score. The histogram shows most users cluster in the 10–40 range, with a small high-engagement tail — a classic "power user" distribution.

### 3. Model performance interpretation
- **ROC-AUC 0.842** — The model is significantly better than random (0.5). It correctly ranks a churner above a non-churner 84.2% of the time.
- **PR-AUC 0.391** — Lower because the churn rate is ~48% (near-balanced), making precision at high recall harder. PR-AUC is more meaningful than ROC-AUC when classes are imbalanced.
- **Recall@10% = 0.63** — Among the top 10% of users ranked by risk, 63% are true churners. This matters for prioritizing who to target in a campaign.

### 4. Revenue at Risk calculation
On the dashboard: High-risk users × $28 avg monthly revenue = projected revenue loss. The Campaign Simulator shows that targeting and converting 28% of at-risk users to stay creates measurable revenue recovery.

### 5. Acquisition channel insight
Organic users churn more than paid/referred users — possibly because organic discovery is more passive, while paid acquisition targets users with clear intent. This should inform where to invest marketing budget.

---

## 12. How to Run the Project

### Prerequisites
- MySQL server (local)
- PHP 7.4+ with PDO MySQL extension
- A web server (Apache via XAMPP/MAMP, or `php -S localhost:8000`)

### Step 1: Set Up the Database

```bash
# Create the schema and tables
mysql -u root < taskC/create.sql

# Load all dummy data
mysql -u root irss_db < taskC/load.sql

# Verify
mysql -u root -e "USE irss_db; SHOW TABLES; SELECT COUNT(*) FROM USER;"
```

### Step 2: Configure the Connection

Open `taskB/db.php` and verify:
```php
$host   = 'localhost';
$dbname = 'irss_db';
$user   = 'root';
$pass   = '';  // adjust if your MySQL has a password
```

### Step 3: Start the PHP Server

```bash
cd "taskB"
php -S localhost:8000
```

### Step 4: Open the Application

Navigate to:
- `http://localhost:8000/index.html` — Platform Overview
- `http://localhost:8000/dashboard.html` — Growth Dashboard
- `http://localhost:8000/data_scientist.html` — DS Workspace
- `http://localhost:8000/admin.html` — Admin Panel

### Live Deployment

The project is also deployed to the university web server:  
`http://betaweb.csug.rochester.edu/~lkoualao/irss/index.html`

---

## 13. Role-Based Access Design

The system defines 4 roles with different page access:

| Role | Pages | Access Level |
|------|-------|-------------|
| **All Users** | `index.html` | Read-only overview |
| **Product Analyst** | `index.html`, `dashboard.html` | Read-only analytics |
| **Data Scientist** | `index.html`, `dashboard.html`, `data_scientist.html` | Read-only deep analytics |
| **Admin** | All pages | Full read + write (CRUD) |

**Important:** There is **no authentication system** in this project. Role-based access is conceptual — the application does not enforce login or check credentials. The role boundaries exist as a design specification for who should be using each page, demonstrated through what functionality each page exposes. The admin panel is accessible to anyone who navigates to `admin.html` directly.

---

## 14. Practice Questions & Model Answers

---

**Q: Walk me through the database schema and explain why you designed it this way.**

> The database has 7 tables centered around a `USER` entity. Every other table — `SESSION`, `EVENT_LOG`, `ENGAGEMENT_SNAPSHOT`, `CHURN_LABEL`, `MODEL_PREDICTION`, and `EXPERIMENT_ASSIGNMENT` — has a foreign key back to `USER`. The design follows a star-schema pattern, which makes it efficient to answer user-centric analytical questions. I used `ON DELETE CASCADE` on all foreign keys so that deleting a user cleans up all associated data automatically, preventing orphaned rows. Tables like `ENGAGEMENT_SNAPSHOT` and `CHURN_LABEL` have `UNIQUE(user_id, snapshot_date)` constraints to support idempotent batch writes — you can re-run a computation job and it updates existing rows instead of erroring or duplicating.

---

**Q: Why does `EVENT_LOG` have both a `session_id` and a `user_id` foreign key? Isn't that redundant?**

> Technically yes — `user_id` is derivable through `session_id → SESSION → user_id`. But it's an intentional denormalization for performance. Analytics queries like "how many events did user X fire in January?" are extremely common on this kind of platform. Without the direct `user_id` on `EVENT_LOG`, every such query requires a JOIN through `SESSION`. Since event tables can grow to millions of rows in production, that extra JOIN has real cost. Storing `user_id` directly reduces that to a simple `WHERE user_id = ?` filter. The tradeoff is slight storage overhead and the need to keep both columns consistent on insert.

---

**Q: What is the `ENGAGEMENT_SNAPSHOT` table and why does it exist?**

> `ENGAGEMENT_SNAPSHOT` is a pre-computed feature store. Instead of calculating "how many sessions did this user have in the last 30 days" by scanning `SESSION` on every dashboard load, a batch process computes these aggregates once and writes them to this table. This is a common data engineering pattern called materialization. The `engagement_score` column is a composite metric combining sessions, duration, events, and purchases into a single 0–100 score. The `UNIQUE(user_id, snapshot_date)` constraint enables upsert behavior — if the batch job reruns, it updates existing snapshots via `ON DUPLICATE KEY UPDATE` rather than creating duplicates.

---

**Q: How does the PHP backend connect to the database, and how does it prevent SQL injection?**

> All PHP files use a shared `db.php` that establishes a PDO connection with `PDO::ERRMODE_EXCEPTION` for error handling and `PDO::FETCH_ASSOC` for result formatting. Every API endpoint that accepts user input uses prepared statements — `$pdo->prepare("SELECT ... WHERE user_id = ?")` followed by `$stmt->execute([$user_id])`. PDO automatically escapes the bound parameters, so user input is never concatenated directly into SQL strings. There is one minor exception in `admin_users.php` where a delete-check query uses string interpolation, but the `user_id` value is cast to an integer first, which neutralizes injection risk for that specific case.

---

**Q: Explain how the threshold slider on the dashboard works.**

> The dashboard hardcodes an array of 43 predicted churn probabilities sorted in descending order (from the database, loaded at page start). When the user moves the slider, a JavaScript event listener reads the slider value (a probability threshold between 0.03 and 0.95), then counts how many values in the array exceed that threshold. It updates the "high-risk count" stat card and recomputes the revenue-at-risk figure (count × $28 avg revenue) in real-time. No API call is made on slider change — it's all client-side JavaScript operating on data already loaded into memory. This gives instantaneous feedback without network latency.

---

**Q: What does the `EXPERIMENT_ASSIGNMENT` table's composite primary key accomplish?**

> The table uses `PRIMARY KEY(experiment_id, user_id)` — a composite key with no surrogate. This enforces that a user can be assigned to any given experiment exactly once. If an admin tries to add the same user to the same experiment twice (different group), the database rejects it at the constraint level. The PHP endpoint catches this as a duplicate key error and returns HTTP 409 Conflict with a clear message. This is more reliable than checking for duplicates in PHP first because it eliminates race conditions — two simultaneous requests can't both pass an application-layer check and both succeed.

---

**Q: What is the difference between v1.0 and v2.0 of the model?**

> Both are stored in the `MODEL_PREDICTION` table, differentiated by the `model_version` column. v1.0 produced 34 predictions on 2024-02-01, covering users 1–34. v2.0 produced 23 predictions on 2024-03-01, covering a different subset. In the admin panel, the Model Management section shows v2.0 as the "active" model. v2.0 represents an improved iteration — in a real system this might mean retraining with more data, better features, or different hyperparameters. Storing both versions allows retrospective comparison of prediction quality against actual churn labels.

---

**Q: Why is PR-AUC lower than ROC-AUC, and which one matters more here?**

> ROC-AUC measures the model's ability to rank a positive example (churner) above a negative one across all thresholds — it's 0.842 for this model. PR-AUC measures the precision-recall tradeoff, which is 0.391. PR-AUC is lower here because churn is a binary prediction where we care a lot about precision when targeting interventions — sending a retention offer to non-churners wastes money. However, because our dataset has roughly balanced classes (~48% churn), ROC-AUC is still meaningful here. In a highly imbalanced case (e.g., 2% churn), ROC-AUC would be misleadingly high and PR-AUC would be the more honest metric. For this project, both are reported to give a complete picture.

---

**Q: What happens when you delete a user from the admin panel?**

> The delete form sends a POST request to `admin_users.php` with `action=delete` and the user_id. The PHP endpoint first verifies the user exists, then executes `DELETE FROM USER WHERE user_id = ?`. Because all foreign keys to `USER` are defined with `ON DELETE CASCADE`, MySQL automatically deletes all related records across `SESSION`, `EVENT_LOG`, `ENGAGEMENT_SNAPSHOT`, `CHURN_LABEL`, `MODEL_PREDICTION`, and `EXPERIMENT_ASSIGNMENT`. This is why the admin panel labels it the "Delete Zone" and displays a warning — it is completely irreversible and removes all of a user's history from every table in the database.

---

**Q: How does the `ON DUPLICATE KEY UPDATE` in `admin_snapshots.php` work?**

> MySQL's `ON DUPLICATE KEY UPDATE` is an upsert — insert if the row doesn't exist, update if it does. The `ENGAGEMENT_SNAPSHOT` table has a `UNIQUE(user_id, snapshot_date)` constraint. When you try to insert a snapshot for a user/date combination that already exists, MySQL would normally throw a duplicate key error. With `ON DUPLICATE KEY UPDATE`, instead of erroring, it executes the specified UPDATE clause on the existing row. This is used in the admin panel so that re-submitting snapshot data for the same user and date updates the metrics rather than creating a duplicate or returning an error.

---

**Q: Is there any authentication or security in this application?**

> The application does not implement authentication. The role-based access model (All Users, Product Analyst, Data Scientist, Admin) is a design specification — it defines who conceptually should use each page, but there is no login system, session management, or access control enforcing those boundaries. Anyone with the URL for `admin.html` can perform CRUD operations. For a production system, you would add authentication (e.g., PHP sessions, JWT tokens) and server-side authorization checks on every API endpoint. For this academic project, the role model is demonstrated through UI design rather than technical enforcement.

---

**Q: Why are some model performance metrics hardcoded in the HTML rather than pulled from the database?**

> There is no actual machine learning model running in this system — the predictions in `MODEL_PREDICTION` were pre-computed and inserted as dummy data. The model performance metrics (ROC-AUC: 0.842, PR-AUC: 0.391, etc.) represent what a real model evaluation would produce, but since there is no backend ML computation happening, these values are hardcoded in `data_scientist.html`. In a production system, a model training pipeline would compute these metrics, store them in a `MODEL_METRICS` table, and the frontend would fetch them via API. For this project, the hardcoded values demonstrate the intended UI and data presentation without requiring an ML backend.

---

*End of overview. Good luck with your interview.*
