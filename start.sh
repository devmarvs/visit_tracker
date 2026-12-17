#!/bin/sh
set -eu
cd "$(dirname "$0")"
if [ ! -f .env ]; then
    cp .env.example .env
fi
docker compose up --build -d --wait
printf '\nDashboard: %s\n' "$(grep '^APP_URL=' .env | cut -d= -f2-)"
printf 'Demo: http://localhost:%s/demo/\n' "$(grep '^DEMO_PORT=' .env | cut -d= -f2-)"
