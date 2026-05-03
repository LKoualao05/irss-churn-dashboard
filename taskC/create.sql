-- IRSS: Interpretable Risk Scoring System
-- DSCC 261, Milestone 3, Lemuel Koualao
-- create.sql: Creates all tables for the IRSS database

CREATE DATABASE IF NOT EXISTS irss_db;
USE irss_db;

-- Drop tables in reverse dependency order for clean re-creation
DROP TABLE IF EXISTS EXPERIMENT_ASSIGNMENT;
DROP TABLE IF EXISTS MODEL_PREDICTION;
DROP TABLE IF EXISTS CHURN_LABEL;
DROP TABLE IF EXISTS ENGAGEMENT_SNAPSHOT;
DROP TABLE IF EXISTS EVENT_LOG;
DROP TABLE IF EXISTS SESSION;
DROP TABLE IF EXISTS USER;

-- Table: USER
-- Stores platform user profiles and registration metadata.
CREATE TABLE USER (
    user_id              INTEGER      AUTO_INCREMENT PRIMARY KEY,
    signup_date          DATE         NOT NULL,
    country              VARCHAR(50)  NOT NULL,
    device_type          VARCHAR(30)  NOT NULL,
    acquisition_channel  VARCHAR(50)  DEFAULT NULL,
    subscription_type    VARCHAR(30)  NOT NULL DEFAULT 'free',
    CONSTRAINT chk_device_type CHECK (device_type IN ('mobile', 'desktop', 'tablet')),
    CONSTRAINT chk_subscription CHECK (subscription_type IN ('free', 'basic', 'premium'))
);

-- Table: SESSION
-- Tracks individual user login sessions.
CREATE TABLE SESSION (
    session_id       INTEGER      AUTO_INCREMENT PRIMARY KEY,
    user_id          INTEGER      NOT NULL,
    session_start    DATETIME     NOT NULL,
    session_end      DATETIME     DEFAULT NULL,
    session_duration FLOAT        DEFAULT NULL COMMENT 'Duration in minutes',
    device_os        VARCHAR(30)  NOT NULL,
    CONSTRAINT fk_session_user
        FOREIGN KEY (user_id) REFERENCES USER(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- Table: EVENT_LOG
-- Records granular user actions within sessions.
CREATE TABLE EVENT_LOG (
    event_id         INTEGER      AUTO_INCREMENT PRIMARY KEY,
    session_id       INTEGER      NOT NULL,
    user_id          INTEGER      NOT NULL,
    event_type       VARCHAR(50)  NOT NULL,
    event_timestamp  DATETIME     NOT NULL,
    event_value      FLOAT        DEFAULT NULL COMMENT 'Monetary or numeric value; NULL for non-monetary events',
    CONSTRAINT fk_event_session
        FOREIGN KEY (session_id) REFERENCES SESSION(session_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_event_user
        FOREIGN KEY (user_id) REFERENCES USER(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- Table: ENGAGEMENT_SNAPSHOT
-- Holds pre-computed 30-day engagement features per user per date.
CREATE TABLE ENGAGEMENT_SNAPSHOT (
    snapshot_id            INTEGER  AUTO_INCREMENT PRIMARY KEY,
    user_id                INTEGER  NOT NULL,
    snapshot_date          DATE     NOT NULL,
    sessions_last_30d      INTEGER  NOT NULL DEFAULT 0,
    avg_session_duration   FLOAT    NOT NULL DEFAULT 0.0 COMMENT 'Minutes',
    total_events_last_30d  INTEGER  NOT NULL DEFAULT 0,
    purchases_last_30d     INTEGER  NOT NULL DEFAULT 0,
    engagement_score       FLOAT    NOT NULL DEFAULT 0.0,
    CONSTRAINT uq_snapshot_user_date UNIQUE (user_id, snapshot_date),
    CONSTRAINT fk_snapshot_user
        FOREIGN KEY (user_id) REFERENCES USER(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- Table: CHURN_LABEL
-- Supervised learning target variable for churn prediction.
CREATE TABLE CHURN_LABEL (
    label_id             INTEGER  AUTO_INCREMENT PRIMARY KEY,
    user_id              INTEGER  NOT NULL,
    evaluation_date      DATE     NOT NULL,
    churned_within_30d   BOOLEAN  NOT NULL,
    CONSTRAINT uq_churn_user_date UNIQUE (user_id, evaluation_date),
    CONSTRAINT fk_churn_user
        FOREIGN KEY (user_id) REFERENCES USER(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- Table: MODEL_PREDICTION
-- Stores churn model output per user per run.
CREATE TABLE MODEL_PREDICTION (
    prediction_id          INTEGER      AUTO_INCREMENT PRIMARY KEY,
    user_id                INTEGER      NOT NULL,
    prediction_date        DATE         NOT NULL,
    predicted_probability  FLOAT        NOT NULL,
    predicted_label        BOOLEAN      NOT NULL,
    model_version          VARCHAR(20)  NOT NULL,
    CONSTRAINT uq_prediction_user_date_version UNIQUE (user_id, prediction_date, model_version),
    CONSTRAINT chk_probability CHECK (predicted_probability >= 0.0 AND predicted_probability <= 1.0),
    CONSTRAINT fk_prediction_user
        FOREIGN KEY (user_id) REFERENCES USER(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- Table: EXPERIMENT_ASSIGNMENT
-- Tracks A/B test group assignments per user per experiment.
-- Composite PK ensures a user cannot be in the same experiment twice.
CREATE TABLE EXPERIMENT_ASSIGNMENT (
    experiment_id     INTEGER      NOT NULL,
    user_id           INTEGER      NOT NULL,
    experiment_group  VARCHAR(30)  NOT NULL,
    assignment_date   DATE         NOT NULL,
    PRIMARY KEY (experiment_id, user_id),
    CONSTRAINT fk_experiment_user
        FOREIGN KEY (user_id) REFERENCES USER(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE
);
