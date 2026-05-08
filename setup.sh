#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
CONTAINER="larapaper-app-1"

echo "==> Copying scripts to container..."
docker cp "$SCRIPT_DIR/create-device-model.php" "$CONTAINER:/tmp/"
docker cp "$SCRIPT_DIR/create-transit-plugin.php" "$CONTAINER:/tmp/"

echo "==> Creating device model 'ss' (400x300)..."
docker exec "$CONTAINER" php /tmp/create-device-model.php

echo "==> Creating Seattle Transit plugin..."
docker exec "$CONTAINER" php /tmp/create-transit-plugin.php

echo "==> Cleaning up..."
docker exec "$CONTAINER" rm /tmp/create-device-model.php /tmp/create-transit-plugin.php

echo "Done."
