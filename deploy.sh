#!/usr/bin/env bash
# One-command deploy behind your existing Caddy.
#
#   ./deploy.sh testcenter.ittqc.com
#
# Optional overrides:
#   CADDY_CONTAINER=stocky-caddy-1
#   CADDYFILE=/home/ubuntu/pos/stocky-docker/Caddyfile
set -euo pipefail
cd "$(dirname "$(readlink -f "$0")")"

DOMAIN="${1:-}"
CADDY="${CADDY_CONTAINER:-stocky-caddy-1}"
NETWORK="practice_default"

die() { echo "ERROR: $*" >&2; exit 1; }
[ -n "$DOMAIN" ] || die "usage: ./deploy.sh <domain>   e.g. ./deploy.sh testcenter.ittqc.com"
docker inspect "$CADDY" >/dev/null 2>&1 || die "Caddy container '$CADDY' not found (set CADDY_CONTAINER=...)"

# Find the Caddyfile on the host from the Caddy container's mount
CADDYFILE="${CADDYFILE:-$(docker inspect "$CADDY" --format '{{range .Mounts}}{{if eq .Destination "/etc/caddy/Caddyfile"}}{{.Source}}{{end}}{{end}}')}"
[ -f "$CADDYFILE" ] || die "Caddyfile not found (set CADDYFILE=/path/to/Caddyfile)"

echo "==> 1/5 Login for the site"
if [ ! -f .env ] || ! grep -q '^ACCESS_PASSWORD=.\{12,\}' .env; then
    command -v openssl >/dev/null || die "openssl is required"
    umask 077
    {
        echo "ACCESS_USER=tester"
        echo "ACCESS_PASSWORD=$(openssl rand -base64 18 | tr -d '/+=' | cut -c1-20)"
    } > .env
    echo "    created .env with a random password"
else
    echo "    .env already has a password - kept"
fi
ACCESS_USER="$(sed -n 's/^ACCESS_USER=//p' .env | tail -1)"
ACCESS_PASSWORD="$(sed -n 's/^ACCESS_PASSWORD=//p' .env | tail -1)"
[[ "$ACCESS_USER" =~ ^[A-Za-z0-9._-]+$ ]] || die "ACCESS_USER in .env must be letters/digits/._-"

echo "==> 2/5 Build and start containers"
docker compose up -d --build

echo "==> 3/5 Connect Caddy to the $NETWORK network"
if docker inspect "$CADDY" --format '{{range $k, $v := .NetworkSettings.Networks}}{{$k}} {{end}}' | grep -qw "$NETWORK"; then
    echo "    already connected"
else
    docker network connect "$NETWORK" "$CADDY"
    echo "    connected"
fi

echo "==> 4/5 Add $DOMAIN to $CADDYFILE"
if grep -qE "^${DOMAIN//./\\.}[[:space:]]*\{" "$CADDYFILE"; then
    echo "    already present - not touched"
else
    cp "$CADDYFILE" "$CADDYFILE.bak.$(date +%Y%m%d%H%M%S)"
    # Append (>>) keeps the file's inode, so Caddy's bind mount sees the change
    HASH="$(docker exec "$CADDY" caddy hash-password --plaintext "$ACCESS_PASSWORD")" \
        || die "could not hash the password with Caddy"
    sed -e "s|__DOMAIN__|$DOMAIN|" -e "s|__USER__|$ACCESS_USER|" -e "s|__HASH__|$HASH|" \
        caddy/practice.caddy >> "$CADDYFILE"
    echo "    added (backup saved next to it)"
fi

echo "==> 5/5 Validate and reload Caddy"
if ! docker exec "$CADDY" caddy validate --config /etc/caddy/Caddyfile --adapter caddyfile >/dev/null 2>&1; then
    docker exec "$CADDY" caddy validate --config /etc/caddy/Caddyfile --adapter caddyfile || true
    die "Caddyfile is invalid - restore the newest $CADDYFILE.bak.* and check the error above"
fi
docker exec "$CADDY" caddy reload --config /etc/caddy/Caddyfile --adapter caddyfile \
    || docker restart "$CADDY"

cat <<DONE

Done. In ~30 seconds open:  https://$DOMAIN
  (make sure the DNS A record for $DOMAIN points at this server)

  Login:     $ACCESS_USER
  Password:  $ACCESS_PASSWORD      (stored in .env - share it only with candidates)

Reset the exam between candidates:   docker compose restart terminal
Caddy certificate status:            docker logs --tail 20 $CADDY
DONE
