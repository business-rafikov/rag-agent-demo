#!/bin/bash
# Runs once, when the storage volume is empty: schemas and accounts with limited rights.
quote() { printf "%s" "$1" | sed "s/'/''/g"; }

docker_process_sql <<SQL
INSTALL SONAME 'ha_mroonga';
CREATE DATABASE company;
CREATE DATABASE docs;
CREATE DATABASE app;
CREATE DATABASE agent;

-- worker: creates tables, loads the records, imports documents
CREATE USER 'worker'@'%' IDENTIFIED BY '$(quote "$DB_WORKER_PASSWORD")';
GRANT ALL ON company.* TO 'worker'@'%';
GRANT ALL ON docs.* TO 'worker'@'%';
GRANT ALL ON app.* TO 'worker'@'%';
GRANT ALL ON agent.* TO 'worker'@'%';

-- app: the web application. It cannot change documents or company records.
CREATE USER 'app'@'%' IDENTIFIED BY '$(quote "$DB_APP_PASSWORD")';
GRANT SELECT, INSERT, UPDATE, DELETE ON app.* TO 'app'@'%';
GRANT SELECT ON docs.* TO 'app'@'%';
GRANT SELECT ON company.* TO 'app'@'%';

-- agent: runs the SQL written by the AI model. It sees only the views in 'agent'.
CREATE USER 'agent'@'%' IDENTIFIED BY '$(quote "$DB_AGENT_PASSWORD")' WITH MAX_USER_CONNECTIONS 10;
GRANT SELECT ON agent.* TO 'agent'@'%';
SQL
