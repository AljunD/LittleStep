#!/usr/bin/env bash
# Builds a clean Wasmer Edge package from the committed backend and (with --deploy) deploys it.
#   bash deploy/wasmer/build.sh            # build only, into deploy/wasmer/build
#   bash deploy/wasmer/build.sh --deploy   # build, `wasmer deploy`, then finish the deploy on the live app
# Only committed files are packaged: .env, node_modules and local storage never leave this computer.
set -euo pipefail

BACKEND="$(cd "$(dirname "$0")/../.." && pwd)"
REPO="$(git -C "$BACKEND" rev-parse --show-toplevel)"
OUT="$BACKEND/deploy/wasmer/build"
WASMER="${WASMER:-wasmer}"
command -v "$WASMER" >/dev/null || WASMER="$HOME/.wasmer/bin/wasmer"

if [ -n "$(git -C "$REPO" status --porcelain -- backend)" ]; then
    echo "Note: uncommitted changes in backend/ are NOT included (the package is built from the last commit)."
fi

rm -rf "$OUT"
mkdir -p "$OUT"
git -C "$REPO" archive --format=tar HEAD:backend | tar -x -C "$OUT"

cd "$OUT"
composer install --no-dev --optimize-autoloader --no-interaction --no-progress
npm ci --no-audit --no-fund
npm run build

# Guardian web app (for iPhone users: Safari → Add to Home Screen), served at <APP_URL>/app.
APP_URL="$(sed -n 's/^ *APP_URL: *//p' "$BACKEND/deploy/wasmer/app.yaml")"
WEB="$(mktemp -d)"
trap 'rm -rf "$WEB"' EXIT
git -C "$REPO" archive --format=tar HEAD:mobile | tar -x -C "$WEB"
(cd "$WEB" && npm ci --no-audit --no-fund && EXPO_PUBLIC_API_URL="$APP_URL" npx expo export --platform web --output-dir "$OUT/public/app")

rm -rf node_modules tests deploy

cp "$BACKEND/deploy/wasmer/wasmer.toml" "$BACKEND/deploy/wasmer/app.yaml" .
cp -r "$BACKEND/deploy/wasmer/php-config" .

echo "Package ready in $OUT ($(du -sh . | cut -f1))."

if [ "${1:-}" = "--deploy" ]; then
    # Wasmer's free plan has no SSH (and Wasmer jobs don't see the app's database, see app.yaml), so the live app
    # finishes the deploy itself: POST /api/post-deploy runs migrate, db:seed and view:cache (PostDeployController).
    # It only answers to POST_DEPLOY_TOKEN, a new random value saved as an app secret before each deploy, so the new
    # version gets it. Each token works once.
    POST_DEPLOY_TOKEN="$(openssl rand -hex 32)"
    if [ -n "${GITHUB_ACTIONS:-}" ]; then
        echo "::add-mask::$POST_DEPLOY_TOKEN"
    fi
    "$WASMER" app secrets update --app aljund/littlestep --non-interactive --quiet POST_DEPLOY_TOKEN "$POST_DEPLOY_TOKEN" \
        || "$WASMER" app secrets create --app aljund/littlestep --non-interactive --quiet POST_DEPLOY_TOKEN "$POST_DEPLOY_TOKEN"

    "$WASMER" deploy --non-interactive --publish-package --bump

    # Tried again every 10 seconds, for about 5 minutes, while the old version still answers (404: it doesn't have
    # this token), while an earlier try is still running the steps (409, e.g. after a proxy timeout) or while the app
    # can't be reached. A failed step (500) is not tried again.
    echo "Finishing the deploy on the live app (migrate, db:seed, view:cache)..."
    RESPONSE="$(mktemp)"
    trap 'rm -rf "$WEB" "$RESPONSE"' EXIT
    for try in $(seq 30); do
        [ "$try" = 1 ] || sleep 10
        rm -f "$RESPONSE"
        STATUS="$(curl --silent --show-error --max-time 300 --output "$RESPONSE" --write-out '%{http_code}' \
            -X POST -H "Accept: application/json" -H "Authorization: Bearer $POST_DEPLOY_TOKEN" \
            "$APP_URL/api/post-deploy" || true)"
        case "$STATUS" in
            000 | 404 | 409 | 429 | 502 | 503 | 504) echo "HTTP $STATUS (try $try of 30)." ;;
            *) break ;;
        esac
    done
    if [ -f "$RESPONSE" ]; then
        cat "$RESPONSE"
        echo
    fi
    if [ "$STATUS" != 200 ]; then
        echo "::error::The new version is live, but finishing the deploy (migrate, db:seed, view:cache) failed (HTTP $STATUS). See the response above; the full error is in the app's logs on wasmer.io."
        exit 1
    fi
    echo "Deployed: $APP_URL"
fi
