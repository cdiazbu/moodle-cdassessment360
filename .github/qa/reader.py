"""Exercise the real Orca speech generator on a loopback Moodle Behat site."""
import os
import pathlib
import re
import shutil
import subprocess
import sys
import time
from urllib.parse import urlsplit

from selenium import webdriver
from selenium.webdriver.chrome.service import Service
from selenium.webdriver.common.by import By
from selenium.webdriver.common.keys import Keys
from selenium.webdriver.support.ui import WebDriverWait

url = urlsplit(sys.argv[1])
if url.hostname not in {"localhost", "127.0.0.1", "::1"} or not url.path.endswith("/auth/tests/behat/login.php"):
    raise ValueError("Expected the local Moodle Behat login")
log = pathlib.Path(os.environ["CD360_ORCA_LOG"])
output = pathlib.Path(os.environ["CD360_EVIDENCE"])
options = webdriver.ChromeOptions()
options.binary_location = shutil.which("google-chrome")
for flag in ("--force-renderer-accessibility=complete", "--no-first-run", "--disable-dev-shm-usage", "--window-size=1280,900"):
    options.add_argument(flag)
with webdriver.Chrome(service=Service(shutil.which("chromedriver")), options=options) as browser:
    wait = WebDriverWait(browser, 20)
    browser.get(sys.argv[1])
    link = wait.until(lambda d: d.find_element(By.LINK_TEXT, "Back to the activity"))
    summary = browser.find_element(By.CSS_SELECTOR, "table.generaltable summary")
    table = browser.find_element(By.CSS_SELECTOR, "table.generaltable")
    label = summary.text
    if label != "Level descriptors for Argument":
        raise RuntimeError("Unexpected comparison criterion")
    browser.execute_script("window.focus(); arguments[0].focus()", link)
    time.sleep(1)
    start = log.stat().st_size if log.exists() else 0
    link.send_keys(Keys.TAB)
    wait.until(lambda d: d.switch_to.active_element == summary)
    def utterances():
        with log.open("rb") as stream:
            stream.seek(start)
            return re.findall(r"SPEECH OUTPUT: '([^'\n]+)'", stream.read().decode(errors="replace"))
    try:
        wait.until(lambda d: any(label.lower() in text.lower() for text in utterances()))
    except Exception:
        print("Orca focus utterances:", utterances()[-12:], file=sys.stderr)
        raise
    before = len(utterances())
    summary.send_keys(Keys.ENTER)
    wait.until(lambda d: d.find_element(By.CSS_SELECTOR, "details[open] dd").is_displayed())
    wait.until(lambda d: any("expanded" in text.lower() for text in utterances()[before:]))
    table.screenshot(str(output / "comparison.png"))
    version = subprocess.check_output(["orca", "--version"], text=True).strip()
    lines = [text for text in utterances() if label.lower() in text.lower() or "expanded" in text.lower()]
    (output / "orca.txt").write_text(f"{version}; Chrome {browser.capabilities['browserVersion']}\n" + "\n".join(lines) + "\n")
    print("Verified Orca speech for the criterion and expanded state.")
