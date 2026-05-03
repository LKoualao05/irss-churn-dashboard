IRSS Database - Task C File Descriptions
Interpretable Risk Scoring System (IRSS)
DSCC 261 Database Systems, Milestone 3
Lemuel Koualao (lkoualao@u.rochester.edu)


File Descriptions

1. create.sql
   Creates the IRSS database and all 7 tables:
   USER, SESSION, EVENT_LOG, ENGAGEMENT_SNAPSHOT,
   CHURN_LABEL, MODEL_PREDICTION, EXPERIMENT_ASSIGNMENT.
   Includes primary keys, foreign keys (ON DELETE CASCADE),
   unique constraints, check constraints, and column defaults
   exactly as designed in Milestone 2.

2. load.sql
   Bulk-inserts realistic dummy data into all tables:
     - 60 users across 10 countries, 3 device types,
       4 acquisition channels, 3 subscription tiers
     - 100 sessions (240+ individual session records)
     - 520+ event log entries (clicks, likes, shares,
       page views, purchases)
     - 60 engagement snapshots (one per user, 2024-01-31
       or 2024-02-29 depending on signup cohort)
     - 60 churn labels reflecting realistic ~40% churn rate
     - 57 model predictions from two model versions (v1.0, v2.0)
     - 30 experiment assignments across 2 A/B tests

Data Source

All data is synthetically generated dummy data created by
me specifically for this project. It does NOT
originate from any external public dataset. This is because
there is no existing specific dataset with such schema and fields
that i exactly need.

The data is designed to be internally consistent:
  - Users who churned tend to have low engagement scores
    (< 20.0) and few sessions (1 per 30 days).
  - Users who did not churn have higher engagement scores
    and more frequent session activity.
  - Model predictions (predicted_probability) correlate
    with actual churn labels, simulating a trained classifier
    with realistic error rates.
  - Purchases in EVENT_LOG correspond to purchases_last_30d
    counts in ENGAGEMENT_SNAPSHOT.

Usage Instructions

Step 1: Run create.sql to create the database and tables.
        mysql -u <user> -p < create.sql

Step 2: Run load.sql to populate the tables with data.
        mysql -u <user> -p irss_db < load.sql

Note: load.sql assumes irss_db already exists (created by
create.sql). Always run create.sql first.
