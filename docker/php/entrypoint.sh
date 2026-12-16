#!/bin/sh
set -e

# Wait for the database if requested (dev convenience).
if [ "${WAIT_FOR_DB:-0}" = "1" ]; then
    i=0
    until php -r '
        try {
            new PDO(
                "pgsql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"),
                getenv("DB_USERNAME"),
                getenv("DB_PASSWORD")
            );
        } catch (Throwable $e) {
            exit(1);
        }
    '; do
        i=$((i + 1))
        if [ "$i" -ge 60 ]; then
            echo "Database is not reachable, giving up." >&2
            exit 1
        fi
        sleep 1
    done
fi

if [ "${RUN_MIGRATIONS:-0}" = "1" ]; then
    php artisan migrate --force
fi

exec "$@"
