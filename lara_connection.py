import sys, os, json, time, signal, logging, traceback

libdir = "/home/stepson/e-Paper/RaspberryPi_JetsonNano/python/lib"
if os.path.exists(libdir):
    sys.path.append(libdir)

import requests
from PIL import Image
from io import BytesIO
from waveshare_epd import epd4in2_V2

logging.basicConfig(level=logging.INFO, stream=sys.stdout, force=True)
log = logging.getLogger(__name__)

LARA_URL = "http://192.168.4.89:4567"
API_KEY = "1234"
MAC = "74:da:38:41:27:d8"
REFRESH_MINUTES = 1

def cleanup(s, f):
    log.info("Exiting")
    epd4in2_V2.epdconfig.module_exit(cleanup=True)
    sys.exit(0)

signal.signal(signal.SIGINT, cleanup)
signal.signal(signal.SIGTERM, cleanup)

log.info("Starting")

while True:
    try:
        h = {"access-token": API_KEY, "id": MAC}
        r = requests.get(LARA_URL + "/api/display", headers=h, timeout=10)
        d = r.json()
        u = d.get("image_url") or d.get("url")
        log.info(f"URL: {u}")

        if not u:
            log.error(f"No URL: {d}")
            time.sleep(30)
            continue

        log.info("Downloading...")
        img = Image.open(BytesIO(requests.get(u, timeout=30).content))
        img = img.convert("1")

        log.info("Init display...")
        epd = epd4in2_V2.EPD()
        epd.init()
        epd.Clear()

        img = img.resize((epd.width, epd.height), Image.LANCZOS)
        log.info(f"Displaying {img.size}...")
        epd.display(epd.getbuffer(img))
        epd.sleep()
        log.info("Done")

    except Exception as e:
        log.error(f"Error: {e}")
        traceback.print_exc()

    log.info(f"Sleep {REFRESH_MINUTES} min")
    time.sleep(REFRESH_MINUTES * 60)
