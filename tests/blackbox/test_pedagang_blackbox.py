"""Blackbox modul pedagang Peukan Rumoh (Selenium + Chrome headless).

Jalankan: python tests/blackbox/run_blackbox.py
Prasyarat: server uji hidup di BLACKBOX_BASE_URL dan database uji sudah di-seed
(DatabaseSeeder + UatPedagangSeeder).
"""

import os
import sqlite3
import time
import unittest
from pathlib import Path

from selenium import webdriver
from selenium.common.exceptions import StaleElementReferenceException, TimeoutException, WebDriverException
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.ui import Select, WebDriverWait

ROOT = Path(__file__).resolve().parents[2]
BASE_URL = os.environ.get("BLACKBOX_BASE_URL", "http://127.0.0.1:8123")
DB_PATH = Path(os.environ.get("BLACKBOX_DB", ROOT / "database" / "testing.sqlite"))
ARTIFACTS = Path(__file__).parent / "artifacts"

PEDAGANG_EMAIL = "pedagang2@peukanrumoh.com"
PEDAGANG_PASSWORD = "password"


def db():
    return sqlite3.connect(DB_PATH)


def scalar(sql, params=()):
    with db() as conn:
        row = conn.execute(sql, params).fetchone()
        return row[0] if row else None


def rows(sql, params=()):
    with db() as conn:
        return conn.execute(sql, params).fetchall()


class BlackboxPedagang(unittest.TestCase):
    driver = None
    pedagang_id = None

    @classmethod
    def setUpClass(cls):
        ARTIFACTS.mkdir(parents=True, exist_ok=True)
        options = Options()
        options.add_argument("--headless=new")
        options.add_argument("--window-size=1440,1080")
        options.add_argument("--disable-gpu")
        options.add_argument("--no-sandbox")
        options.add_argument("--log-level=3")
        cls.driver = webdriver.Chrome(options=options)
        cls.driver.set_page_load_timeout(30)
        cls.pedagang_id = scalar("select id from users where email = ?", (PEDAGANG_EMAIL,))
        if not cls.pedagang_id:
            raise RuntimeError("Akun pedagang uji tidak ada di database")

    @classmethod
    def tearDownClass(cls):
        if cls.driver:
            cls.driver.quit()

    # ---------- helpers ----------

    def wait(self, timeout=12):
        return WebDriverWait(self.driver, timeout)

    def open(self, path):
        self.driver.get(BASE_URL + path)
        return self.driver

    def body_text(self):
        return self.driver.find_element(By.TAG_NAME, "body").text

    def wait_text(self, text, timeout=12):
        batas = time.time() + timeout
        while time.time() < batas:
            try:
                if text in self.driver.find_element(By.TAG_NAME, "body").text:
                    return
            except (StaleElementReferenceException, WebDriverException):
                pass
            time.sleep(0.2)
        self.fail(f"Teks '{text}' tidak muncul pada {self.driver.current_url}")

    def wait_selector(self, css, timeout=12):
        batas = time.time() + timeout
        while time.time() < batas:
            try:
                elemen = self.driver.find_elements(By.CSS_SELECTOR, css)
                if elemen:
                    return elemen
            except (StaleElementReferenceException, WebDriverException):
                pass
            time.sleep(0.2)
        self.fail(f"Elemen '{css}' tidak muncul pada {self.driver.current_url}")

    def shot(self, slug):
        path = ARTIFACTS / f"{slug}.png"
        self.driver.save_screenshot(str(path))
        return path

    def login(self, email=PEDAGANG_EMAIL, password=PEDAGANG_PASSWORD):
        self.driver.delete_all_cookies()
        self.open("/login")
        self.driver.find_element(By.NAME, "email").clear()
        self.driver.find_element(By.NAME, "email").send_keys(email)
        self.driver.find_element(By.NAME, "password").clear()
        self.driver.find_element(By.NAME, "password").send_keys(password)
        self.driver.find_element(By.CSS_SELECTOR, "button[type=submit]").click()

    def login_pedagang(self):
        self.login()
        self.wait().until(EC.url_contains("/pedagang/dashboard"))
        return self.driver

    def submit_and_wait_flash(self, text, timeout=15):
        self.wait_text(text, timeout)

    def own_order_id(self, status):
        return scalar(
            """
            select o.id from orders o
            join order_items oi on oi.order_id = o.id
            join products p on p.id = oi.product_id
            where p.user_id = ? and o.status = ?
            group by o.id order by o.id limit 1
            """,
            (self.pedagang_id, status),
        )

    # ---------- BB-01 .. BB-24 ----------

    def test_01_login_pedagang_berhasil(self):
        self.login_pedagang()
        self.assertIn("/pedagang/dashboard", self.driver.current_url)
        self.assertIn("Dashboard", self.body_text())
        self.shot("BB-01-login-berhasil")

    def test_02_login_password_salah_ditolak(self):
        self.login(password="password-salah")
        alert = self.wait_selector(".alert-box")[0]
        self.assertIn("/login", self.driver.current_url)
        self.assertIn("Email atau password salah", alert.text)
        self.shot("BB-02-login-gagal")

    def test_03_area_pedagang_terkunci_tanpa_login(self):
        self.driver.delete_all_cookies()
        self.open("/pedagang/dashboard")
        self.wait().until(EC.url_contains("/login"))
        self.assertIn("/login", self.driver.current_url)
        self.shot("BB-03-guard-tanpa-login")

    def test_04_dashboard_menampilkan_ringkasan(self):
        self.login_pedagang()
        text = self.body_text()
        self.assertIn("Total Pendapatan", text)
        self.assertIn("Total Pesanan", text)
        self.assertIn("Pesanan Terbaru", text)
        self.shot("BB-04-dashboard")

    def test_05_daftar_produk_hanya_milik_sendiri(self):
        self.login_pedagang()
        self.open("/pedagang/products")
        text = self.body_text()
        self.assertIn("Tomat Merah (500g)", text)
        self.assertNotIn("Bayam Segar", text, "Produk pedagang lain ikut tampil")
        self.shot("BB-05-daftar-produk")

    def test_06_pencarian_produk(self):
        self.login_pedagang()
        self.open("/pedagang/products?search=Tomat")
        text = self.body_text()
        self.assertIn("Tomat Merah (500g)", text)
        self.assertNotIn("Wortel Organik (500g)", text)
        self.shot("BB-06-pencarian-produk")

    def test_07_tambah_produk_baru(self):
        self.login_pedagang()
        nama = f"Kangkung Blackbox {int(time.time())}"
        self.open("/pedagang/products/create")
        self.driver.find_element(By.NAME, "name").send_keys(nama)
        self.driver.find_element(By.NAME, "description").send_keys("Produk uji otomatis blackbox.")
        self.driver.find_element(By.NAME, "price").send_keys("7000")
        self.driver.find_element(By.NAME, "stock").send_keys("25")
        Select(self.driver.find_element(By.NAME, "category")).select_by_value("Sayuran")
        self.driver.find_element(By.CSS_SELECTOR, "form[action$='/pedagang/products'] button[type=submit]").click()
        self.wait_text("Produk berhasil ditambahkan")
        self.assertIn(nama, self.body_text())
        self.shot("BB-07-tambah-produk")

    def test_08_validasi_input_produk_kosong(self):
        self.login_pedagang()
        self.open("/pedagang/products/create")
        self.driver.execute_script("document.querySelector('form[action*=products]').noValidate = true;")
        self.driver.find_element(By.CSS_SELECTOR, "form[action$='/pedagang/products'] button[type=submit]").click()
        self.wait_selector(".form-error")
        self.assertIn("/pedagang/products/create", self.driver.current_url)
        self.shot("BB-08-validasi-produk")

    def test_09_ubah_produk(self):
        self.login_pedagang()
        self.open("/pedagang/products")
        baris = self.driver.find_element(
            By.XPATH, "//tr[contains(., 'Wortel Organik (500g)')]//a[contains(@href, '/edit')]"
        )
        baris.click()
        self.wait().until(EC.url_contains("/edit"))
        harga = self.driver.find_element(By.NAME, "price")
        harga.clear()
        harga.send_keys("13500")
        self.driver.find_element(By.CSS_SELECTOR, "form[action*='/pedagang/products/'] button[type=submit]").click()
        self.wait_text("Produk berhasil diupdate")
        self.shot("BB-09-ubah-produk")

    def test_10_detail_produk_menampilkan_statistik(self):
        self.login_pedagang()
        product_id = scalar(
            "select id from products where user_id = ? and name = 'Tomat Merah (500g)'",
            (self.pedagang_id,),
        )
        self.open(f"/pedagang/products/{product_id}")
        text = self.body_text()
        self.assertIn("Terjual", text)
        self.assertIn("Pendapatan", text)
        self.assertIn("Rating", text)
        self.shot("BB-10-detail-produk")

    def test_11_daftar_pesanan_hanya_milik_sendiri(self):
        self.login_pedagang()
        self.open("/pedagang/orders")
        text = self.body_text()
        self.assertIn("Pesanan", text)
        foreign = scalar(
            """
            select o.id from orders o
            where not exists (
                select 1 from order_items oi join products p on p.id = oi.product_id
                where oi.order_id = o.id and p.user_id = ?
            ) limit 1
            """,
            (self.pedagang_id,),
        )
        self.assertIsNotNone(foreign, "Order pedagang lain tidak ada di fixture")
        self.assertNotIn(f"/pedagang/orders/{foreign}\"", self.driver.page_source, "Pesanan pedagang lain ikut tampil")
        self.shot("BB-11-daftar-pesanan")

    def test_12_filter_pesanan_berdasarkan_status(self):
        self.login_pedagang()
        self.open("/pedagang/orders?status=paid")
        body = self.driver.find_element(By.CSS_SELECTOR, "tbody").text
        self.assertIn("Sudah Dibayar", body)
        self.assertNotIn("Diproses", body)
        self.shot("BB-12-filter-pesanan")

    def test_13_detail_pesanan(self):
        order_id = self.own_order_id("paid")
        self.assertIsNotNone(order_id, "Order berstatus paid tidak ada")
        self.login_pedagang()
        self.open(f"/pedagang/orders/{order_id}")
        text = self.body_text()
        self.assertIn("Detail Pesanan", text)
        self.assertIn("ALAMAT PENGIRIMAN", text)
        self.shot("BB-13-detail-pesanan")

    def test_14_proses_pesanan(self):
        order_id = self.own_order_id("paid")
        self.login_pedagang()
        self.open(f"/pedagang/orders/{order_id}")
        self.driver.find_element(By.CSS_SELECTOR, "form[action*='process'] button[type=submit]").click()
        self.wait_text("Pesanan sedang diproses")
        self.assertEqual("processing", scalar("select status from orders where id = ?", (order_id,)))
        self.shot("BB-14-proses-pesanan")

    def test_15_pesanan_siap_diambil_kurir(self):
        order_id = self.own_order_id("processing")
        self.assertIsNotNone(order_id, "Order berstatus processing tidak ada")
        self.login_pedagang()
        self.open(f"/pedagang/orders/{order_id}")
        self.driver.find_element(By.CSS_SELECTOR, "form[action*='ready-pickup'] button[type=submit]").click()
        self.wait_text("Pesanan siap diambil kurir")
        self.assertEqual("ready_pickup", scalar("select status from orders where id = ?", (order_id,)))
        self.shot("BB-15-siap-diambil")

    def test_16_tolak_akses_pesanan_pedagang_lain(self):
        foreign = scalar(
            """
            select o.id from orders o
            where not exists (
                select 1 from order_items oi join products p on p.id = oi.product_id
                where oi.order_id = o.id and p.user_id = ?
            ) limit 1
            """,
            (self.pedagang_id,),
        )
        self.login_pedagang()
        self.open(f"/pedagang/orders/{foreign}")
        self.assertIn("403", self.body_text())
        self.shot("BB-16-akses-ditolak")

    def test_17_daftar_return_dan_filter(self):
        self.login_pedagang()
        self.open("/pedagang/returns")
        semua = len(self.driver.find_elements(By.CSS_SELECTOR, "tbody tr"))
        self.assertEqual(3, semua)
        self.open("/pedagang/returns?status=pending")
        pending = len(self.driver.find_elements(By.CSS_SELECTOR, "tbody tr"))
        self.assertEqual(2, pending)
        self.shot("BB-17-daftar-return")

    def test_18_setujui_return(self):
        return_id = rows(
            "select id from returns where status = 'pending' order by id limit 1"
        )[0][0]
        self.login_pedagang()
        self.open(f"/pedagang/returns/{return_id}")
        self.driver.find_element(By.CSS_SELECTOR, "form[action*='approve'] button[type=submit]").click()
        self.wait_text("Return disetujui")
        self.assertEqual("pickup", scalar("select status from returns where id = ?", (return_id,)))
        self.shot("BB-18-setujui-return")

    def test_19_tolak_return(self):
        return_id = rows(
            "select id from returns where status = 'pending' order by id limit 1"
        )[0][0]
        self.login_pedagang()
        self.open(f"/pedagang/returns/{return_id}")
        self.driver.find_element(By.NAME, "admin_notes").send_keys("Barang sudah sesuai, klaim ditolak.")
        self.driver.find_element(By.CSS_SELECTOR, "form[action*='reject'] button[type=submit]").click()
        self.wait_text("Permintaan return ditolak")
        self.assertEqual("rejected", scalar("select status from returns where id = ?", (return_id,)))
        self.shot("BB-19-tolak-return")

    def test_20_ulasan_terisolasi_per_pedagang(self):
        self.login_pedagang()
        self.open("/pedagang/reviews")
        text = self.body_text()
        self.assertIn("Total Ulasan", text)
        self.assertIn("Tomat segar, pengiriman cepat.", text)
        self.assertNotIn("Ulasan milik pedagang lain.", text, "Ulasan pedagang lain ikut tampil")
        self.shot("BB-20-ulasan")

    def test_21_filter_ulasan_rating(self):
        self.login_pedagang()
        self.open("/pedagang/reviews?rating=3")
        text = self.driver.find_element(By.CSS_SELECTOR, "body").text
        self.assertIn("Barang kurang sesuai jumlah.", text)
        self.assertNotIn("Tomat segar, pengiriman cepat.", text)
        self.shot("BB-21-filter-ulasan")

    def test_22_ubah_profil_toko(self):
        self.login_pedagang()
        self.open("/profile")
        field = self.driver.find_element(By.NAME, "store_name")
        field.clear()
        field.send_keys("Toko Segar Dua Blackbox")
        self.driver.find_element(By.CSS_SELECTOR, "form[action$='/profile/update'] button[type=submit]").click()
        self.wait_text("Profil berhasil diperbarui")
        self.assertEqual(
            "Toko Segar Dua Blackbox",
            scalar("select store_name from users where id = ?", (self.pedagang_id,)),
        )
        self.shot("BB-22-profil-toko")

    def test_23_ekspor_laporan_pdf(self):
        self.login_pedagang()
        hasil = self.driver.execute_async_script(
            """
            const done = arguments[0];
            fetch('/pedagang/report/export', { credentials: 'same-origin' })
              .then(async (r) => done({ status: r.status, type: r.headers.get('content-type'), size: (await r.blob()).size }))
              .catch((e) => done({ status: 0, type: String(e), size: 0 }));
            """
        )
        self.assertEqual(200, hasil["status"])
        self.assertIn("application/pdf", hasil["type"])
        self.assertGreater(hasil["size"], 1000)
        self.shot("BB-23-ekspor-pdf")

    def test_24_logout(self):
        self.login_pedagang()
        self.driver.find_element(By.CSS_SELECTOR, "form[action$='/logout'] button[type=submit]").click()
        self.wait().until(EC.url_contains("/login"))
        self.assertIn("/login", self.driver.current_url)
        self.open("/pedagang/dashboard")
        self.wait().until(EC.url_contains("/login"))
        self.shot("BB-24-logout")

    def test_25_hapus_produk(self):
        self.login_pedagang()
        product_id = scalar(
            "select id from products where user_id = ? and name = 'Wortel Organik (500g)'",
            (self.pedagang_id,),
        )
        self.assertIsNotNone(product_id, "Produk uji untuk dihapus tidak ada")
        self.open("/pedagang/products?search=Wortel")
        baris = self.driver.find_element(By.XPATH, "//tr[contains(., 'Wortel Organik (500g)')]")
        baris.find_element(By.XPATH, ".//button[normalize-space()='Hapus']").click()
        self.driver.switch_to.alert.accept()
        self.wait_text("Produk berhasil dihapus")
        self.assertIsNone(scalar("select id from products where id = ?", (product_id,)))
        self.shot("BB-25-hapus-produk")
