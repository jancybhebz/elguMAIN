# FreePBX 17 (`elgumain`) Integration Module

Installable FreePBX **17.0.33.4** / Asterisk **22.7.0** module that pairs with `elguMAIN`.

## Features
- **Admin UI (`Admin → eLGU Integration`)**: Configure the `elguMAIN` Webhook URL, HMAC-SHA256 secret, SSL verification, local AMI credentials, and broadcast callback behavior, plus a **Test Webhook** button and delivery log.
- **AMI-to-Webhook Bridge (`bin/webhook-daemon.php`)**: Subscribes to Asterisk 22 AMI (`DialBegin`, `BridgeEnter`, `Hangup`, `VarSet`) and POSTs `X-PBX-Signature: sha256=...` signed JSON payloads to `elguMAIN`'s `/api/pbx/webhook`.
- **TTS Broadcast Dialplan (`[lgu-tts-broadcast]`)**: Generated into `/etc/asterisk/extensions_elgumain.conf` (included from `extensions_custom.conf`) for `BroadcastWorkerCommand` outbound calls.
- **TTS Sounds Directory**: Provisions `/var/lib/asterisk/sounds/en/custom/lgu` (`asterisk:asterisk`) for `PbxSoundDeployer` SFTP uploads.

## Installation on FreePBX 17 (`192.168.10.45`)

### Option A: Direct Install Script
Copy `integrations/freepbx/elgumain` to the FreePBX server and run as `root`:
```bash
bash /path/to/elgumain/scripts/install-on-freepbx.sh
```

### Option B: Module Tarball (`fwconsole ma installlocal`)
From `integrations/freepbx/`:
```bash
tar -czf elgumain-1.0.0.tar.gz elgumain/
```
Upload `elgumain-1.0.0.tar.gz` via **Admin → Module Admin → Upload Modules** in FreePBX 17, or install via CLI:
```bash
fwconsole ma installlocal /tmp/elgumain-1.0.0.tar.gz
fwconsole reload
cp /var/www/html/admin/modules/elgumain/systemd/elgumain-webhook.service /etc/systemd/system/
systemctl daemon-reload
systemctl enable --now elgumain-webhook.service
```
