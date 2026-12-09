#!/usr/bin/env bash
set -euo pipefail

# Installs or upgrades the elgumain FreePBX 17 module on the FreePBX server (run as root).
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
MODULE_SRC="$(cd "${SCRIPT_DIR}/.." && pwd)"
MODULE_DST="/var/www/html/admin/modules/elgumain"
SOUNDS_DIR="/var/lib/asterisk/sounds/en/custom/lgu"

echo "[1/5] Copying module files to ${MODULE_DST}..."
mkdir -p "${MODULE_DST}"
rsync -a --delete "${MODULE_SRC}/" "${MODULE_DST}/"
chown -R asterisk:asterisk "${MODULE_DST}"
chmod +x "${MODULE_DST}/bin/webhook-daemon.php"

echo "[2/5] Preparing TTS sounds directory ${SOUNDS_DIR}..."
mkdir -p "${SOUNDS_DIR}"
chown -R asterisk:asterisk "${SOUNDS_DIR}"
chmod 775 "${SOUNDS_DIR}"

echo "[3/5] Installing and enabling module via fwconsole..."
fwconsole ma installlocal
fwconsole ma enable elgumain
fwconsole reload

echo "[4/5] Installing systemd service elgumain-webhook.service..."
cp "${MODULE_DST}/systemd/elgumain-webhook.service" /etc/systemd/system/elgumain-webhook.service
systemctl daemon-reload
systemctl enable --now elgumain-webhook.service

echo "[5/5] Done. Open FreePBX Admin -> Admin -> eLGU Integration to configure Webhook URL & secrets."
