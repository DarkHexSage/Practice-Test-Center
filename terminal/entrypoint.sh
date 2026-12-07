#!/bin/bash
set -euo pipefail

/usr/local/bin/setup-challenges.sh

# ttyd: web terminal served under /terminal/ (Caddy routes that path here).
#  -W  allow typing          -O  reject WebSocket connections from other origins
#  -m  max simultaneous sessions (they all share the same /challenge files)
exec ttyd \
    --port 7681 \
    --base-path /terminal \
    --writable \
    --check-origin \
    --max-clients "${MAX_SESSIONS:-3}" \
    --ping-interval 30 \
    -t fontSize=15 \
    -t titleFixed="Linux Test Center" \
    -t 'theme={"background":"#000000","foreground":"#00ff00","cursor":"#00ff00","selectionBackground":"#00ff0055"}' \
    -t disableLeaveAlert=true \
    bash --login
