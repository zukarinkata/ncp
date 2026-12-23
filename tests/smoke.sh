#!/usr/bin/env bash
# NCP smoke test — checks the critical paths against a running PHP server.
#
# Usage:
#   ./tests/smoke.sh            # starts its own php -S on port 8123
#   BASE_URL=http://host/ ./tests/smoke.sh   # uses an existing server
#
# Requires: php CLI, curl. Exits non-zero on the first failure.

set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PORT="${PORT:-8123}"
BASE_URL="${BASE_URL:-http://127.0.0.1:${PORT}}"
USER_NAME="${NCP_USER:-ncp}"
PASS="${NCP_PASS:-}"
COOKIE_JAR="$(mktemp)"
SERVER_PID=""
FAILED=0

cleanup() {
    [ -n "$SERVER_PID" ] && kill "$SERVER_PID" 2>/dev/null
    rm -f "$COOKIE_JAR"
}
trap cleanup EXIT

say()  { printf '%s\n' "$*"; }

pass() { printf '  ok   %s\n' "$*"; }
fail() { printf '  FAIL %s\n' "$*"; FAILED=$((FAILED + 1)); }

if ! command -v php >/dev/null 2>&1; then
    say "php CLI not found; skipping smoke run."
    exit 77
fi

if ! command -v curl >/dev/null 2>&1; then
    say "curl not found; skipping smoke run."
    exit 77
fi

if [ "$BASE_URL" = "http://127.0.0.1:${PORT}" ]; then
    ( cd "$ROOT" && php -S "127.0.0.1:${PORT}" >/dev/null 2>&1 ) &
    SERVER_PID=$!
    for _ in $(seq 1 30); do
        curl -s -o /dev/null "$BASE_URL/login.php" && break
        sleep 0.3
    done
fi

say "NCP smoke test against $BASE_URL"

# --- 1. login page renders ---
code=$(curl -s -o /dev/null -w '%{http_code}' -c "$COOKIE_JAR" "$BASE_URL/login.php")
[ "$code" = "200" ] && pass "login.php returns 200" || fail "login.php returned $code"

# --- 2. unauthenticated access redirects ---
location=$(curl -s -o /dev/null -w '%{redirect_url}' "$BASE_URL/index.php")
case "$location" in
    *login.php*) pass "index.php redirects anonymous users to login" ;;
    *) fail "index.php did not redirect (got '${location}')" ;;
esac

# --- 3. authenticated requests ---
if [ -n "$PASS" ]; then
    token=$(curl -s -c "$COOKIE_JAR" -b "$COOKIE_JAR" "$BASE_URL/login.php" \
        | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')

    # -L لازم است: ورود موفق با 302 به index.php پاسخ می‌دهد و بدنه خالی دارد.
    login_code=$(curl -sL -o /dev/null -w '%{http_code}' -c "$COOKIE_JAR" -b "$COOKIE_JAR" \
        -d "username=${USER_NAME}" -d "password=${PASS}" -d "csrf_token=${token}" \
        "$BASE_URL/login.php")
    login_page=$(curl -s -b "$COOKIE_JAR" "$BASE_URL/index.php")
    if [ "$login_code" = "200" ] && printf '%s' "$login_page" | grep -q 'visitor-form'; then
        pass "login with ${USER_NAME} succeeded"
    else
        fail "login with ${USER_NAME} did not succeed (last status ${login_code})"
    fi

    fetch=$(curl -s -b "$COOKIE_JAR" "$BASE_URL/index.php?action=fetch_visitors&page=1&per_page=5")
    case "$fetch" in
        *'"today"'*) pass "fetch_visitors returns JSON" ;;
        *) fail "fetch_visitors did not return expected JSON" ;;
    esac

    cards=$(curl -s -b "$COOKIE_JAR" "$BASE_URL/index.php?action=fetch_occupied_cards")
    case "$cards" in
        *'"cards"'*) pass "fetch_occupied_cards returns JSON" ;;
        *) fail "fetch_occupied_cards did not return expected JSON" ;;
    esac

    # خروج قبل از ورود باید رد شود
    reject_raw=$(curl -s -b "$COOKIE_JAR" \
        -d 'action=save_visitor' -d 'name=smoke-test' \
        -d 'entry_time=2030-01-01T12:00' -d 'exit_time=2030-01-01T10:00' \
        -d "csrf_token=${token}" "$BASE_URL/index.php")
    reject="$reject_raw"
    case "$reject" in
        *"قبل از زمان ورود"*) pass "exit before entry is rejected" ;;
        *) fail "exit-before-entry was not rejected (got: ${reject:0:120})" ;;
    esac

    # مبلغ منفی باید رد شود
    negative_raw=$(curl -s -b "$COOKIE_JAR" \
        -d 'action=save_visitor' -d 'name=smoke-test' -d 'paid_amount=-500' \
        -d 'entry_time=2030-01-01T12:00' -d "csrf_token=${token}" "$BASE_URL/index.php")
    negative="$negative_raw"
    case "$negative" in
        *"منفی"*) pass "negative paid_amount is rejected" ;;
        *) fail "negative paid_amount was not rejected (got: ${negative:0:120})" ;;
    esac
else
    say "  skip authenticated checks (set NCP_PASS to enable)"
fi

if [ "$FAILED" -eq 0 ]; then
    say "all smoke checks passed"
    exit 0
fi
say "$FAILED smoke check(s) failed"
exit 1
