"""FastAPI endpoints for Herbalia Elite clustering and basket recommendations."""

from __future__ import annotations

import os
from datetime import datetime
from pathlib import Path
from typing import Any

import joblib
import pandas as pd
import pymysql
from fastapi import FastAPI, HTTPException
from mlxtend.frequent_patterns import association_rules, fpgrowth
from sklearn.metrics import silhouette_score

app = FastAPI(title="Herbalia Elite Data Mining API", version="1.0.0")

MODEL_PATH = Path(__file__).resolve().parent / "models" / "kmeans.joblib"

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

if os.getenv("DB_SSL"):
    import certifi
    DB_CONFIG.update(ssl_ca=certifi.where(), ssl_verify_cert=True, ssl_verify_identity=True)


def get_connection() -> pymysql.connections.Connection:
    return pymysql.connect(**DB_CONFIG)


def serialize_rule(rule: dict[str, Any]) -> dict[str, Any]:
    return {
        "antecedent_product_id": int(rule["antecedent_product_id"]),
        "consequent_product_id": int(rule["consequent_product_id"]),
        "antecedent": str(rule["antecedent"]),
        "consequent": str(rule["consequent"]),
        "support": round(float(rule["support"]), 6),
        "confidence": round(float(rule["confidence"]), 6),
        "lift_ratio": round(float(rule["lift_ratio"]), 4),
        "action_label": str(rule["action_label"]),
    }


def action_storage_value(action_label: str) -> str:
    return {
        "Aktif di Member Store": "member_store",
        "Paket Bundling Hemat": "bundle",
        "Cross-Sell Checkout": "cross_sell",
    }[action_label]


@app.get("/health")
def health() -> dict[str, str]:
    return {"status": "ok", "service": "herbalia-ml"}


@app.post("/api/run-kmeans")
def run_kmeans() -> dict[str, Any]:
    connection = get_connection()
    try:
        with connection.cursor() as cursor:
            cursor.execute(
                """SELECT id, name, total_purchase, order_frequency, active_downlines
                   FROM users WHERE role = 'member' ORDER BY id"""
            )
            members = cursor.fetchall()
            if len(members) < 5:
                raise HTTPException(status_code=422, detail="K-Means membutuhkan minimal 5 member.")

            frame = pd.DataFrame(members)
            saved = joblib.load(MODEL_PATH)
            pipeline = saved["pipeline"]
            features = frame[saved["features"]].astype("float32")
            raw_labels = pipeline.predict(features)
            score = (
                float(silhouette_score(pipeline[:-1].transform(features), raw_labels))
                if 1 < len(set(raw_labels)) < len(members)
                else 0.0
            )
            cluster_numbers = saved["cluster_numbers"]

            cursor.execute(
                """SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1"""
            )
            admin_row = cursor.fetchone()
            if not admin_row:
                raise HTTPException(status_code=422, detail="Akun admin belum tersedia.")
            cursor.execute(
                """INSERT INTO kmeans_runs
                   (cluster_count, silhouette_score, member_count, created_by)
                   VALUES (5, %s, %s, %s)""",
                (score, len(members), admin_row["id"]),
            )
            run_id = int(cursor.lastrowid)
            assignments = []
            counts = {cluster: 0 for cluster in range(1, 6)}
            for row, label in zip(members, raw_labels):
                cluster_number = cluster_numbers[int(label)]
                counts[cluster_number] += 1
                assignments.append(
                    (
                        run_id,
                        row["id"],
                        cluster_number,
                        row["total_purchase"],
                        row["order_frequency"],
                        row["active_downlines"],
                    )
                )
            cursor.executemany(
                """INSERT INTO member_clusters
                   (run_id, user_id, tier_id, total_purchase, order_frequency, active_downlines)
                   VALUES (%s, %s, %s, %s, %s, %s)""",
                assignments,
            )
            cursor.executemany(
                "UPDATE users SET current_cluster_id = %s WHERE id = %s",
                [(cluster_number, user_id) for _, user_id, cluster_number, *_ in assignments],
            )
        connection.commit()
        return {
            "run_id": run_id,
            "k": 5,
            "silhouette_score": round(score, 6),
            "member_count": len(members),
            "cluster_counts": counts,
            "clusters": [
                {
                    "id": int(row["id"]),
                    "name": str(row["name"]),
                    "total_purchase": float(row["total_purchase"]),
                    "active_downlines": int(row["active_downlines"]),
                    "cluster": cluster_numbers[int(label)],
                }
                for row, label in zip(members, raw_labels)
            ],
        }
    except HTTPException:
        connection.rollback()
        raise
    except Exception as error:
        connection.rollback()
        raise HTTPException(status_code=500, detail=f"Gagal menjalankan K-Means: {error}") from error
    finally:
        connection.close()


@app.post("/api/run-fpgrowth")
def run_fpgrowth() -> dict[str, Any]:
    connection = get_connection()
    try:
        with connection.cursor() as cursor:
            cursor.execute(
                """SELECT t.id AS transaction_id, d.product_id, p.name AS product_name
                   FROM transactions t
                   JOIN transaction_details d ON d.transaction_id = t.id
                   JOIN products p ON p.id = d.product_id
                   WHERE t.status = 'paid' AND d.status = 'paid'
                   ORDER BY t.id, d.product_id"""
            )
            rows = cursor.fetchall()
            if not rows:
                raise HTTPException(status_code=422, detail="Belum ada detail transaksi berstatus paid.")

            purchases = pd.DataFrame(rows)
            basket = (
                purchases.assign(value=True)
                .pivot_table(
                    index="transaction_id",
                    columns="product_id",
                    values="value",
                    aggfunc="max",
                    fill_value=False,
                )
                .astype(bool)
            )
            if basket.shape[1] < 2:
                raise HTTPException(status_code=422, detail="Diperlukan minimal 2 produk dalam keranjang.")

            itemsets = fpgrowth(basket, min_support=0.02, use_colnames=True)
            if itemsets.empty:
                rules = pd.DataFrame()
            else:
                rules = association_rules(itemsets, metric="confidence", min_threshold=0.25)
                rules = rules[
                    rules["antecedents"].map(len).eq(1)
                    & rules["consequents"].map(len).eq(1)
                    & rules["lift"].gt(1.0)
                ].sort_values(["confidence", "lift"], ascending=False)

            product_names = {
                int(row["product_id"]): str(row["product_name"])
                for row in rows
            }
            serialized = []
            for _, rule in rules.iterrows():
                antecedent_id = int(next(iter(rule["antecedents"])))
                consequent_id = int(next(iter(rule["consequents"])))
                confidence = float(rule["confidence"])
                lift = float(rule["lift"])
                action = (
                    "Aktif di Member Store"
                    if confidence >= 0.7
                    else "Paket Bundling Hemat"
                    if lift >= 1.5
                    else "Cross-Sell Checkout"
                )
                serialized.append(
                    serialize_rule(
                        {
                            "antecedent_product_id": antecedent_id,
                            "consequent_product_id": consequent_id,
                            "antecedent": product_names[antecedent_id],
                            "consequent": product_names[consequent_id],
                            "support": rule["support"],
                            "confidence": confidence,
                            "lift_ratio": lift,
                            "action_label": action,
                        }
                    )
                )

            with connection.cursor() as cursor:
                cursor.execute("DELETE FROM fpgrowth_rules")
                cursor.executemany(
                    """INSERT INTO fpgrowth_rules
                       (antecedent_product_id, consequent_product_id, support, confidence, lift_ratio, system_action)
                       VALUES (%s, %s, %s, %s, %s, %s)""",
                    [
                        (
                            rule["antecedent_product_id"],
                            rule["consequent_product_id"],
                            rule["support"],
                            rule["confidence"],
                            rule["lift_ratio"],
                            action_storage_value(rule["action_label"]),
                        )
                        for rule in serialized
                    ],
                )
        connection.commit()
        return {
            "rule_count": len(serialized),
            "transaction_count": int(basket.shape[0]),
            "rules": serialized,
            "run_at": datetime.now().isoformat(timespec="seconds"),
        }
    except HTTPException:
        connection.rollback()
        raise
    except Exception as error:
        connection.rollback()
        raise HTTPException(status_code=500, detail=f"Gagal menjalankan FP-Growth: {error}") from error
    finally:
        connection.close()