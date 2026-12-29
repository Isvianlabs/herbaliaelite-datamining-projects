"""Seed the Herbalia Elite demo data after importing database/herbalia_elite.sql."""

from __future__ import annotations

import os
import random
from datetime import datetime, timedelta
from decimal import Decimal

import bcrypt
import pymysql
from faker import Faker


random.seed(2026)
fake = Faker("id_ID")
Faker.seed(2026)

DB_CONFIG = {
    "host": os.getenv("DB_HOST", "127.0.0.1"),
    "port": int(os.getenv("DB_PORT", "3306")),
    "user": os.getenv("DB_USER", "root"),
    "password": os.getenv("DB_PASSWORD", ""),
    "database": os.getenv("DB_NAME", "herbalia_elite"),
    "charset": "utf8mb4",
    "cursorclass": pymysql.cursors.DictCursor,
    "autocommit": False,
}

PRODUCTS = [
    ("Herbalia ImunMax Gold", "imunmax-gold", 385000, 150, 1, "Ekstrak Habbatussauda & Vitamin D3 — 60 Kapsul"),
    ("Fiber Drink Berry", "fiber-drink-berry", 235000, 90, 1, "Minuman serat rasa berry — 15 Sachet"),
    ("CollaPure Marine Elite", "collapure-marine-elite", 540000, 210, 2, "Tri-Peptide Kolagen & Glutathione — 250g"),
    ("Herbalia Detox & Slim", "detox-slim", 295000, 120, 3, "Teh Matcha Organik & Ekstrak Jati Belanda — 30 Sachet"),
    ("VitaPro Cellular Boost", "vitapro-cellular-boost", 425000, 180, 1, "Multivitamin Kompleks & CoQ10 — 45 Softgel"),
    ("Slim Burner Capsules", "slim-burner-capsules", 320000, 130, 3, "Formula metabolisme aktif — 60 Kapsul"),
    ("Meal Replacement Vanilla", "meal-replacement-vanilla", 275000, 110, 3, "Nutrisi pengganti makan rasa vanilla — 10 Sachet"),
    ("Shaker Bottle Exclusive", "shaker-bottle-exclusive", 95000, 25, 2, "Botol shaker eksklusif Herbalia — 600ml"),
]

# Each persona has an intentionally different order volume and basket preference.
PROFILES = [
    {"members": 150, "orders": (1, 2), "basket": [(0, 1), (1, 7), (0,)]},
    {"members": 180, "orders": (3, 4), "basket": [(0, 1), (2, 3), (4, 0), (6, 7, 0)]},
    {"members": 130, "orders": (4, 5), "basket": [(0, 1), (2, 3), (0, 4), (4, 1, 7)]},
    {"members": 90, "orders": (6, 7), "basket": [(0, 1), (2, 3), (0, 4), (2, 3, 6)]},
    {"members": 50, "orders": (9, 10), "basket": [(0, 1), (2, 3, 5), (0, 4), (0, 2, 4)]},
]


def php_compatible_hash(password: str) -> str:
    """PHP password_verify accepts bcrypt's 2y marker; bcrypt emits 2b."""
    digest = bcrypt.hashpw(password.encode("utf-8"), bcrypt.gensalt(rounds=10)).decode("ascii")
    return "$2y$" + digest[4:] if digest.startswith("$2b$") else digest


def main() -> None:
    connection = pymysql.connect(**DB_CONFIG)
    password_hash = php_compatible_hash("password123")
    try:
        with connection.cursor() as cursor:
            cursor.execute("SET FOREIGN_KEY_CHECKS=0")
            for table in (
                "reward_claims", "fpgrowth_rules", "member_clusters", "kmeans_runs",
                "transaction_details", "transactions", "products", "categories", "users",
            ):
                cursor.execute(f"DELETE FROM `{table}`")
                cursor.execute(f"ALTER TABLE `{table}` AUTO_INCREMENT = 1")
            cursor.execute("SET FOREIGN_KEY_CHECKS=1")

            cursor.execute(
                "INSERT INTO users (name, email, password_hash, role) VALUES (%s, %s, %s, 'admin')",
                ("Dewi Anggraini", "admin@herbalia.id", password_hash),
            )
            admin_id = cursor.lastrowid

            categories = [
                ("Imunitas & Vitalitas", "Nutrisi untuk dukungan harian."),
                ("Kolagen & Perawatan", "Nutrisi kolagen dan perawatan tubuh."),
                ("Nutrisi & Manajemen Berat", "Produk nutrisi aktif dan pengelolaan berat."),
            ]
            cursor.executemany("INSERT INTO categories (name, description) VALUES (%s, %s)", categories)
            cursor.executemany(
                """INSERT INTO products
                   (category_id, name, description, price, bv, stock, is_active)
                   VALUES (%s, %s, %s, %s, %s, %s, 1)""",
                [
                    (category, name, description, price, bv, 500)
                    for name, slug, price, bv, category, description in PRODUCTS
                ],
            )

            members: list[dict] = []
            profile_index = 0
            for profile in PROFILES:
                for _ in range(profile["members"]):
                    number = len(members) + 1
                    members.append(
                        {
                            "number": number,
                            "name": fake.name(),
                            "email": f"member{number}@herbalia.id",
                            "gender": random.choice(["male", "female"]),
                            "profile": profile_index,
                            "orders": random.randint(*profile["orders"]),
                            "downlines": random.choice(
                                [0, 1, 2] if profile_index <= 1 else
                                [3, 5, 8] if profile_index == 2 else
                                [10, 16, 24] if profile_index == 3 else [30, 45, 70]
                            ),
                        }
                    )
                profile_index += 1

            # Sponsor links are arranged as a tree; profile downline metrics remain
            # deliberately tiered for meaningful K-Means input data.
            member_ids: dict[int, int] = {}
            for member in members:
                sponsor_id = admin_id if member["number"] <= 8 else random.choice(
                    [member_ids[n] for n in range(1, member["number"])]
                )
                cursor.execute(
                    """INSERT INTO users
                       (name, email, password_hash, role, sponsor_id, gender, current_cluster_id, active_downlines)
                       VALUES (%s, %s, %s, 'member', %s, %s, %s, %s)""",
                    (
                        member["name"], member["email"], password_hash, sponsor_id, member["gender"],
                        member["profile"] + 1, member["downlines"],
                    ),
                )
                member_ids[member["number"]] = cursor.lastrowid
                member["id"] = cursor.lastrowid

            order_id = 0
            for member in members:
                profile = PROFILES[member["profile"]]
                for _ in range(member["orders"]):
                    order_id += 1
                    basket = random.choice(profile["basket"])
                    product_indexes = list(dict.fromkeys(basket))
                    lines = []
                    total = Decimal("0")
                    bv_total = Decimal("0")
                    for index in product_indexes:
                        _, _, price, bv, _, _ = PRODUCTS[index]
                        quantity = 2 if random.random() < 0.12 else 1
                        subtotal = Decimal(price * quantity)
                        total += subtotal
                        bv_total += Decimal(bv * quantity)
                        lines.append((index + 1, quantity, price, subtotal))

                    date = datetime.now() - timedelta(days=random.randint(0, 360))
                    invoice = f"HE-{date:%y%m%d}-{order_id:06d}"
                    cursor.execute(
                        """INSERT INTO transactions
                               (user_id, order_number, subtotal, discount, total_amount, bv_earned, status, created_at)
                               VALUES (%s, %s, %s, 0, %s, %s, 'paid', %s)""",
                            (member["id"], invoice, total, total, bv_total, date),
                    )
                    transaction_id = cursor.lastrowid
                    cursor.executemany(
                        """INSERT INTO transaction_details
                               (transaction_id, product_id, quantity, unit_price, bv_earned, status)
                               VALUES (%s, %s, %s, %s, %s, 'paid')""",
                            [
                                (
                                    transaction_id, product_id, quantity, price,
                                    PRODUCTS[product_id - 1][3] * quantity,
                                )
                                for product_id, quantity, price, _ in lines
                            ],
                    )
                    cursor.execute(
                        """UPDATE users SET total_purchase = total_purchase + %s,
                           order_frequency = order_frequency + 1, bv_points = bv_points + %s
                           WHERE id = %s""",
                        (total, bv_total, member["id"]),
                    )

            # Demonstration claim queue: 3 pending (including the Villa) and 1 approved.
            claims = [
                (members[599]["id"], 5, "Grand Reward: 1 Unit Villa", "pending"),
                (members[499]["id"], 4, "Uang Tunai Rp 25.000.000", "pending"),
                (members[400]["id"], 3, "Uang Tunai Rp 2.500.000 + Voucher Produk Gratis", "pending"),
                (members[150]["id"], 2, "Diskon 25% + Cashback Rp 250.000", "approved"),
            ]
            cursor.executemany(
                """INSERT INTO reward_claims
                   (user_id, tier_id, reward_title, status, reviewed_by, reviewed_at)
                   VALUES (%s, %s, %s, %s, %s, %s)""",
                [
                    (
                        user_id, cluster, reward, status,
                        admin_id if status == "approved" else None,
                        datetime.now() if status == "approved" else None,
                    )
                 for user_id, cluster, reward, status in claims],
            )
        connection.commit()
        with connection.cursor() as cursor:
            cursor.execute("SELECT COUNT(*) AS n FROM transactions")
            transaction_count = cursor.fetchone()["n"]
            cursor.execute("SELECT COUNT(*) AS n FROM transaction_details")
            detail_count = cursor.fetchone()["n"]
        print(
            f"Seed berhasil: 1 admin, {len(members)} member, "
            f"{transaction_count} transaksi, {detail_count} detail."
        )
    except Exception:
        connection.rollback()
        raise
    finally:
        connection.close()


if __name__ == "__main__":
    main()
