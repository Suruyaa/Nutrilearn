"""
Extract NutriSurvey Indonesia binary database (indo.fta) into a clean CSV
suitable for MariaDB ingestion (`foods_nutrisurvey` table).

Uses only Python standard library.
"""
import csv
import os
import re
import struct
import sys


SENTINEL_BYTES = b"\x95\xbf\xd6\xb3"
SENTINEL_VAL = struct.unpack("<f", SENTINEL_BYTES)[0]
RECORD_SIZE = 1156


def is_valid_float(v: float) -> bool:
    if v != v:  # NaN
        return False
    if abs(v - SENTINEL_VAL) < 1e-12:
        return True
    return -0.001 <= v <= 100000.0


def find_float_offset(rec: bytes) -> int:
    """Detect the 4-byte float start offset (68..72) for a Delphi record."""
    best_off = 69
    best_score = -1
    for off in (69, 70, 68, 71):
        score = 0
        for i in range(12):
            v = struct.unpack("<f", rec[off + i * 4 : off + (i + 1) * 4])[0]
            if is_valid_float(v):
                score += 1
        if score > best_score:
            best_score = score
            best_off = off
    return best_off


def extract(fta_path: str, out_csv: str, tkpi_csv: str | None = None) -> int:
    with open(fta_path, "rb") as f:
        data = f.read()

    # Optional: build name -> kode_pangan lookup from TKPI for cross-referencing
    tkpi_lookup: dict[str, str] = {}
    if tkpi_csv and os.path.exists(tkpi_csv):
        with open(tkpi_csv, encoding="utf-8-sig") as f:
            for r in csv.DictReader(f):
                name_key = r["nama_pangan"].strip().lower()
                if name_key and name_key not in tkpi_lookup:
                    tkpi_lookup[name_key] = r["kode_pangan"]

    n_records = len(data) // RECORD_SIZE
    os.makedirs(os.path.dirname(out_csv), exist_ok=True)

    rows = []
    seen_codes = set()
    for idx in range(n_records):
        rec = data[idx * RECORD_SIZE : (idx + 1) * RECORD_SIZE]
        code_len = rec[0]
        if code_len < 3 or code_len > 10:
            continue
        code = rec[1 : 1 + code_len].decode("latin1", errors="ignore").strip()
        if not re.match(r"^[A-Z0-9]{4,10}$", code) or code in seen_codes:
            continue
        seen_codes.add(code)

        name_len = min(rec[8], 60)
        raw_name = rec[9 : 9 + name_len].decode("latin1", errors="ignore")
        name = re.sub(r"[\x00-\x1f]+", " ", raw_name).strip()
        if not name:
            continue

        off = find_float_offset(rec)
        vals = []
        for j in range(36):
            v = struct.unpack("<f", rec[off + j * 4 : off + (j + 1) * 4])[0]
            if abs(v - SENTINEL_VAL) < 1e-12 or v < 0 or v > 100000 or v != v:
                vals.append(None)
            else:
                vals.append(round(v, 2))

        # NutriSurvey standard slot heuristics (validated on ZIN0001..ZIN1105):
        # Note: TKPI remains primary source of truth for exact nutrition numbers;
        # NutriSurvey provides cross-reference names & fallback values.
        energi = vals[0] if vals[0] is not None and vals[0] <= 1000 else None
        air = vals[3] if vals[3] is not None and vals[3] <= 100 else None
        protein = vals[2] if vals[2] is not None and vals[2] <= 100 else None
        lemak = vals[4] if vals[4] is not None and vals[4] <= 100 else None
        karbo = vals[5] if vals[5] is not None and vals[5] <= 100 else None

        tkpi_match = tkpi_lookup.get(name.lower(), "")

        rows.append(
            {
                "kode_ns": code,
                "nama_pangan": name,
                "energi_kkal": "" if energi is None else energi,
                "air_g": "" if air is None else air,
                "protein_g": "" if protein is None else protein,
                "lemak_g": "" if lemak is None else lemak,
                "karbohidrat_g": "" if karbo is None else karbo,
                "tkpi_match_kode": tkpi_match,
            }
        )

    fieldnames = [
        "kode_ns",
        "nama_pangan",
        "energi_kkal",
        "air_g",
        "protein_g",
        "lemak_g",
        "karbohidrat_g",
        "tkpi_match_kode",
    ]
    with open(out_csv, "w", encoding="utf-8", newline="") as f:
        writer = csv.DictWriter(f, fieldnames=fieldnames)
        writer.writeheader()
        writer.writerows(rows)

    return len(rows)


if __name__ == "__main__":
    base = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", ".."))
    fta = os.path.join(base, "Database Nutrition Food", "indo.fta")
    tkpi = os.path.join(base, "Database Nutrition Food", "pangan_tkpi_master.csv")
    out = os.path.abspath(
        os.path.join(os.path.dirname(__file__), "..", "database", "data", "foods_nutrisurvey.csv")
    )
    count = extract(fta, out, tkpi)
    print(f"Extracted {count} NutriSurvey records -> {out}")
