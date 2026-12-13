#!/usr/bin/env bash
# Start or stop the local PostgreSQL used by DB_PROFILE=auto.
# Usage: ./scripts/local-db.sh start|stop|status|restart

set -uo pipefail

PG_BIN="${PG_BIN:-$HOME/scoop/apps/postgresql/current/bin}"
PG_DATA="${PG_DATA:-$HOME/scoop/persist/postgresql/data}"
PG_LOG="${PG_LOG:-$HOME/scoop/persist/postgresql/pg.log}"

export PATH="$PG_BIN:$PATH"

to_win() {
    # pg_ctl is a native Windows binary and cannot read MSYS paths.
    printf '%s' "$1" | sed -E 's#^/([a-zA-Z])/#\1:/#'
}

DATA_WIN="$(to_win "$PG_DATA")"
LOG_WIN="$(to_win "$PG_LOG")"

is_up() {
    pg_ctl -D "$DATA_WIN" status >/dev/null 2>&1
}

case "${1:-status}" in
    start)
        if is_up; then
            echo "already running"
            exit 0
        fi
        pg_ctl -D "$DATA_WIN" -l "$LOG_WIN" -w start >/dev/null 2>&1
        if is_up; then
            echo "local postgres started"
        else
            echo "failed to start, see $PG_LOG" >&2
            exit 1
        fi
        ;;
    stop)
        if ! is_up; then
            echo "not running"
            exit 0
        fi
        pg_ctl -D "$DATA_WIN" -m fast stop >/dev/null 2>&1
        echo "local postgres stopped"
        ;;
    restart)
        "$0" stop
        "$0" start
        ;;
    status)
        if is_up; then
            echo "running on 127.0.0.1:5432"
            psql -h 127.0.0.1 -U postgres -d sigap -tAc "select 'sigap db ok, users='||count(*) from users;" 2>/dev/null \
                || echo "server up but 'sigap' is missing"
        else
            echo "stopped (the app will use Supabase)"
        fi
        ;;
    *)
        echo "usage: $0 start|stop|restart|status" >&2
        exit 2
        ;;
esac
