# e-Display — Larapaper Transit & Device Setup

Custom 400×300 e-paper display ("ss") setup for Larapaper with a Seattle Transit plugin.

## Files

| File | Purpose |
|------|---------|
| `create-device-model.php` | Creates the **ss** device model (400×300, 1-bit, black & white) and assigns it to the device |
| `create-transit-plugin.php` | Creates the **Seattle Transit** polling plugin with OneBusAway |
| `templates/seattle-transit.blade.php` | The Blade template used by the plugin |
| `setup.sh` | One-shot: runs both PHP scripts inside the Docker container |

## Setup

Run everything:

```bash
chmod +x setup.sh
./setup.sh
```

Or step by step:

```bash
docker cp create-device-model.php larapaper-app-1:/tmp/
docker cp create-transit-plugin.php larapaper-app-1:/tmp/
docker exec larapaper-app-1 php /tmp/create-device-model.php
docker exec larapaper-app-1 php /tmp/create-transit-plugin.php
```

## Plugins Created

### Seattle Transit

Polls OneBusAway for real-time arrivals:

| Stop | ID | Agency |
|------|----|--------|
| Judkins Park westbound | `40_E01-T1` | Sound Transit (2 Line → Lynnwood) |
| Judkins Park eastbound | `40_E01-T2` | Sound Transit (2 Line → Downtown Redmond) |
| 23rd & Jackson southbound | `1_12640` | Metro Transit (Bus 8 → Mt Baker) |

**Requires**: a OneBusAway API key. Set it in the plugin config UI or via `configuration` column.

### OneBusAway API Key

Request one from Sound Transit's Open Transit Data program:
- Email `oba_api_key@soundtransit.org` with your name and email
- Or use the contact form at https://www.soundtransit.org/help-contacts/business-information/open-transit-data-otd
- You'll receive a key within 2 business days

Once you have the key, set it in the plugin's configuration (replace the TEST placeholder).

## Device Model (ss)

| Property | Value |
|----------|-------|
| Resolution | 400×300 |
| Colors | 2 (black & white) |
| Bit depth | 1 |
| Palette | `bw` (id=1) |
| CSS vars | `--screen-w: 400px`, `--screen-h: 300px`, `--ui-scale: 0.5`, `--gap-scale: 0.5` |
