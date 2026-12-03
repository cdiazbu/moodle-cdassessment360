"""Check the real Moodle workspace in Chrome using a phone-sized viewport."""
import os
import pathlib
import shutil
import sys
from urllib.parse import urlsplit

from selenium import webdriver
from selenium.webdriver.chrome.service import Service
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait

url = urlsplit(sys.argv[1])
if url.hostname not in {"localhost", "127.0.0.1", "::1"} or not url.path.endswith("/auth/tests/behat/login.php"):
    raise ValueError("Expected the local Moodle Behat site")
options = webdriver.ChromeOptions()
options.binary_location = shutil.which("google-chrome")
options.add_argument("--headless=new")
options.add_argument("--disable-dev-shm-usage")
options.add_experimental_option("mobileEmulation", {
    "deviceMetrics": {"width": 390, "height": 844, "pixelRatio": 1, "mobile": True, "touch": True},
})
with webdriver.Chrome(service=Service(shutil.which("chromedriver")), options=options) as browser:
    browser.get(sys.argv[1])
    panel = WebDriverWait(browser, 20).until(lambda d: d.find_element(By.CSS_SELECTOR, ".cd360-intro"))
    dimensions = browser.execute_script("""
        const panel = arguments[0];
        const hero = panel.querySelector('.cd360-hero').getBoundingClientRect();
        const plan = panel.querySelector('.cd360-plan').getBoundingClientRect();
        return [innerWidth, getComputedStyle(panel).display, plan.top - hero.bottom,
                panel.scrollWidth - panel.clientWidth, plan.right];
        """, panel)
    width, layout, gap, overflow, right = dimensions
    if width != 390 or layout != "grid" or gap < -1 or overflow > 1 or right > width + 1:
        raise AssertionError(f"Unexpected mobile layout: {dimensions}")
    browser.execute_script("arguments[0].scrollIntoView({block: 'center'})", panel)
    target = pathlib.Path(os.environ["CD360_EVIDENCE"]) / "workspace-mobile.png"
    if not browser.save_screenshot(str(target)):
        raise RuntimeError("Could not save mobile preview")
