#!/bin/bash
#
# Update APP_URL in the package .env and in LARAVEL_APP_PATH/.env.
# Also sets ENABLE_SSL=false in the package .env, or ENABLE_SSL=null
# when the URL contains ".test".
#
# Usage: ./scripts-dev/update-app-url.sh <url>

set -e

if [ -z "$1" ]; then
    echo "Usage: $0 <url>"
    exit 1
fi

NEW_URL="$1"

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_DIR="$(dirname "$SCRIPT_DIR")"
ENV_FILE="$PROJECT_DIR/.env"

if [ ! -f "$ENV_FILE" ]; then
    echo "Error: .env file not found at $ENV_FILE"
    exit 1
fi

if [[ "$NEW_URL" == *".test"* ]]; then
    ENABLE_SSL_VALUE="null"
else
    ENABLE_SSL_VALUE="false"
fi

# Update or insert a KEY=VALUE pair in a .env file (macOS-compatible sed).
update_env_var() {
    local file="$1"
    local key="$2"
    local value="$3"

    if grep -qE "^${key}=" "$file"; then
        local escaped_value
        escaped_value=$(printf '%s' "$value" | sed -e 's/[\/&|]/\\&/g')
        sed -i '' -E "s|^${key}=.*|${key}=${escaped_value}|" "$file"
    else
        [ -n "$(tail -c1 "$file")" ] && echo "" >> "$file"
        echo "${key}=${value}" >> "$file"
    fi
}

echo "Updating package .env..."
echo "  APP_URL=$NEW_URL"
echo "  ENABLE_SSL=$ENABLE_SSL_VALUE"
update_env_var "$ENV_FILE" "APP_URL" "$NEW_URL"
update_env_var "$ENV_FILE" "ENABLE_SSL" "$ENABLE_SSL_VALUE"

LARAVEL_APP_PATH=$(grep -E '^LARAVEL_APP_PATH=' "$ENV_FILE" | cut -d '=' -f2- | tr -d '[:space:]')

if [ -z "$LARAVEL_APP_PATH" ]; then
    echo "LARAVEL_APP_PATH is not set in .env, skipping Laravel app update."
    exit 0
fi

LARAVEL_ENV_FILE="$LARAVEL_APP_PATH/.env"

if [ ! -f "$LARAVEL_ENV_FILE" ]; then
    echo "Warning: Laravel app .env not found at $LARAVEL_ENV_FILE"
    exit 1
fi

echo "Updating Laravel app .env ($LARAVEL_ENV_FILE)..."
echo "  APP_URL=$NEW_URL"
update_env_var "$LARAVEL_ENV_FILE" "APP_URL" "$NEW_URL"

echo "Done."