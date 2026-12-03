"""
One-time optional script (run locally on laptop) to stream `junwatu/indonesian-recipes`
from HuggingFace and import ONLY `title` + `ingredients` (no steps, per Plan A low-spec)
into MariaDB `indonesian_recipes` table.

Requirements:
    pip install datasets pymysql
Usage:
    python scripts/ingest_recipes_hf.py --host 127.0.0.1 --port 3306 --user nutrilearn --password nutrilearn_secret --db nutrilearn --limit 10000
"""
import argparse
import json
import pymysql
from datasets import load_dataset


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--host", default="127.0.0.1")
    parser.add_argument("--port", type=int, default=3306)
    parser.add_argument("--user", default="nutrilearn")
    parser.add_argument("--password", default="nutrilearn_secret")
    parser.add_argument("--db", default="nutrilearn")
    parser.add_argument("--limit", type=int, default=0, help="0 = import all (~69,900 rows)")
    args = parser.parse_args()

    conn = pymysql.connect(
        host=args.host,
        port=args.port,
        user=args.user,
        password=args.password,
        database=args.db,
        charset="utf8mb4",
    )
    cur = conn.cursor()

    ds = load_dataset("junwatu/indonesian-recipes", split="train", streaming=True)
    batch = []
    total = 0

    for row in ds:
        title = (row.get("title") or "").strip()[:255]
        ingredients = row.get("ingredients") or []
        if not title or not ingredients:
            continue
        ing_json = json.dumps(ingredients, ensure_ascii=False)
        batch.append((title, ing_json, len(ingredients)))
        total += 1

        if len(batch) >= 500:
            cur.executemany(
                "INSERT INTO indonesian_recipes (title, ingredients, num_ingredients) VALUES (%s, %s, %s)",
                batch,
            )
            conn.commit()
            batch.clear()
            print(f"Imported {total} recipes...")

        if args.limit > 0 and total >= args.limit:
            break

    if batch:
        cur.executemany(
            "INSERT INTO indonesian_recipes (title, ingredients, num_ingredients) VALUES (%s, %s, %s)",
            batch,
        )
        conn.commit()

    cur.close()
    conn.close()
    print(f"Done! Total imported recipes: {total}")


if __name__ == "__main__":
    main()
