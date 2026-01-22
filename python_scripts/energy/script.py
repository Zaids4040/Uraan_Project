# ==========================================================
# STEP 2 + STEP 3 (Corrected): Renewable Optimizer + Emissions
# ----------------------------------------------------------
# PURPOSE:
# - Convert Hourly Demand → Daily MWh → Monthly TWh
# - (Optional) Calibrate Daily Demand to Official Monthly Energy Totals (if provided)
# - Read NEPRA "Monthly Peak Demand" wide format; use only FY 2023-24
# - Convert Daily Renewables (NASA) → Daily MWh → Monthly TWh
#     * Solar: Equivalent Sun Hours × Performance Ratio (NO ×24h)
#     * Wind : Physics-based CF from wind speed (cubic vs rated) × availability
# - Compute coverage (min(RE, demand)), net demand, renewable share
# - Compute Optimizer Accuracy (vs 7-day moving baseline)
# - Save clean CSVs and plot four charts
# - Compute CO₂ (gross, net, avoided) and save KPIs & plots
# - CLEAN OUTPUT DIR each run
# ==========================================================

# -----------------------------
# SECTION 0 — IMPORTS & CONFIG
# -----------------------------
import os, shutil
import pandas as pd
import numpy as np
import matplotlib as mpl
import matplotlib.pyplot as plt
from contextlib import contextmanager
from pathlib import Path
import sys
from dataclasses import dataclass

# === INPUT FILES (EDIT THESE IF PATHS DIFFER) ===
# These match your existing layout; update if needed.
HOURLY_DEMAND_FILE     = r"/home/ostores/public_html/hackathon/uploads/energy/upload1.csv"  # columns: datetime, demand_mw
MONTHLY_DEMAND_FILE    = r"/home/ostores/public_html/hackathon/uploads/energy/upload2.csv"  # wide: Month, 2019-20,...,2023-24 OR tidy: year_month,demand_TWh
RENEWABLES_DAILY_FILE  = r"/home/ostores/public_html/hackathon/uploads/energy/upload3.csv"  # columns: date, solar_kwh_m2_day, wind_m_s

# === MONTHLY FILE INTERPRETATION ===
# If your monthly file contains ENERGY totals, set to "energy_TWh".
# If it is NEPRA monthly *peak* demand (MW), leave as "peak_MW" (calibration will be peak-based).
MONTHLY_INPUT_KIND   = "peak_MW"        # "peak_MW" | "energy_TWh"
FISCAL_YEAR_TARGET   = "2023-24"        # use only this fiscal year from the wide sheet

# === OUTPUT FOLDER ===
OUTPUT_DIR = Path(r"/home/ostores/public_html/hackathon/output/energy")

# === OUTPUT FILENAMES ===
OUT_DAILY_DEMAND_FROM_HOURLY = "Demand_DAILY_from_Hourly.csv"
OUT_DAILY_RE_GENERATION      = "Renewables_DAILY_Generation.csv"
OUT_DAILY_OPTIMIZER          = "Optimizer_DAILY.csv"
OUT_MONTHLY_OPTIMIZER        = "Optimizer_MONTHLY.csv"
OUT_MONTHLY_DEMAND_CALIB     = "Demand_MONTHLY_after_Calibration.csv"   # only if energy_TWh provided
OUT_MONTHLY_NEAT_FROM_WIDE   = "Monthly_NEAT_FY2023_24.csv"              # tidy version of your wide NEPRA table

# === SCENARIO SETTINGS (EDIT CAPACITIES) ===
# Default capacities (can be overridden by CLI args)
EMISSION_FACTOR_KG_PER_KWH = 0.45
SOLAR_CAPACITY_MW = 5000.0   # 5.0 GW default
WIND_CAPACITY_MW  = 1800.0   # 1.8 GW default

# Optional CLI overrides: python script.py <emission_factor> <solar_MW> <wind_MW>
try:
    if len(sys.argv) > 1:
        EMISSION_FACTOR_KG_PER_KWH = float(sys.argv[1])
    if len(sys.argv) > 2:
        SOLAR_CAPACITY_MW = float(sys.argv[2])
    if len(sys.argv) > 3:
        WIND_CAPACITY_MW = float(sys.argv[3])
except ValueError:
    pass

# === MODEL PARAMETERS (renewables conversion) ===
# Solar:
#   Energy(MWh/day) = Installed_MW × (solar_kwh_m2_day) × PR
#   NOTE: DO NOT multiply by 24 for solar. Equivalent Sun Hours are already baked into kWh/m²/day.
SOLAR_PERFORMANCE_RATIO = 0.80  # utility-scale typical range ~0.75–0.85

# Wind:
#   CF ≈ min( (v / rated_speed)^3 , 1.0 )
#   Energy(MWh/day) = Installed_MW × 24 × CF × availability
WIND_RATED_SPEED_MS = 12.0
WIND_AVAILABILITY   = 0.95      # downtime allowance (5%)

# === ACCURACY SETTINGS ===
BASELINE_WINDOW_D = 7          # moving average window for baseline
TOLERANCE_PCT     = 0.20       # ±20% band for hit-rate metric

# === PLOT FILENAMES ===
PLOT1_DAILY_DCN_365  = "daily_demand_vs_covered_vs_net_365d.png"
PLOT2_MONTHLY_DCN    = "monthly_demand_vs_covered_vs_net.png"
PLOT3_DAILY_RE_SHARE = "daily_re_generation_and_share.png"
PLOT4_MONTHLY_RE_SH  = "monthly_re_generation_and_share.png"

# ----------------------------------------------
# SECTION 0A — PREP OUTPUT FOLDER (CLEAN & MAKE)
# ----------------------------------------------
def clean_and_make_output(dirpath: Path):
    if dirpath.exists():
        for p in dirpath.iterdir():
            if p.is_file():
                try: p.unlink()
                except Exception: pass
            elif p.is_dir():
                shutil.rmtree(p, ignore_errors=True)
    dirpath.mkdir(parents=True, exist_ok=True)

clean_and_make_output(OUTPUT_DIR)

def out_path(name: str) -> Path:
    return OUTPUT_DIR / name

# ------------------------------------------------------
# SECTION 0B — CONSISTENT PLOT THEMES
# ------------------------------------------------------
THEME_A = {
    "figure.figsize": (12, 5),
    "figure.dpi": 140,
    "axes.titlesize": 14,
    "axes.labelsize": 12,
    "axes.grid": True,
    "grid.linestyle": "--",
    "grid.linewidth": 0.6,
    "grid.alpha": 0.5,
    "axes.facecolor": "#FFFFFF",
    "figure.facecolor": "#FFFFFF",
    "axes.edgecolor": "#222222",
    "axes.linewidth": 1.0,
    "lines.linewidth": 2.0,
    "lines.markersize": 4.5,
    "font.size": 11,
    "xtick.labelsize": 10,
    "ytick.labelsize": 10,
    "legend.frameon": False,
    "legend.fontsize": 10,
    "legend.loc": "best",
    "axes.prop_cycle": mpl.cycler(color=["#1f77b4", "#2ca02c", "#ff7f0e", "#9467bd", "#17becf"])
}
THEME_B = {
    "figure.figsize": (12, 5),
    "figure.dpi": 140,
    "axes.titlesize": 14,
    "axes.labelsize": 12,
    "axes.grid": True,
    "grid.linestyle": ":",
    "grid.linewidth": 0.7,
    "grid.alpha": 0.55,
    "axes.facecolor": "#FAFAFA",
    "figure.facecolor": "#FAFAFA",
    "axes.edgecolor": "#222222",
    "axes.linewidth": 1.0,
    "lines.linewidth": 2.2,
    "lines.markersize": 4.0,
    "font.size": 11,
    "xtick.labelsize": 10,
    "ytick.labelsize": 10,
    "legend.frameon": False,
    "legend.fontsize": 10,
    "legend.loc": "best",
    "axes.prop_cycle": mpl.cycler(color=["#d62728", "#8c564b", "#e377c2", "#7f7f7f", "#bcbd22"])
}
@contextmanager
def themed(rcdict):
    with plt.rc_context(rc=rcdict):
        yield

def tidy_ax(ax, title=None, xlabel=None, ylabel=None):
    if title:  ax.set_title(title, pad=10)
    if xlabel: ax.set_xlabel(xlabel)
    if ylabel: ax.set_ylabel(ylabel)
    ax.tick_params(length=4, width=1)
    ax.margins(x=0.02)

# ------------------------------------------------------
# SECTION 1 — LOAD HOURLY DEMAND & AGGREGATE TO DAILY
# ------------------------------------------------------
print("Loading hourly demand…")
h = pd.read_csv(HOURLY_DEMAND_FILE, parse_dates=["datetime"])
if "demand_mw" not in h.columns:
    raise ValueError("Hourly demand file must include column: demand_mw")

h["date"] = h["datetime"].dt.date
daily_demand = (
    h.groupby("date")["demand_mw"]
     .sum()
     .reset_index()
     .rename(columns={"demand_mw": "demand_MWh_day"})
)
daily_demand["date"] = pd.to_datetime(daily_demand["date"])
daily_demand = daily_demand.sort_values("date").reset_index(drop=True)

daily_demand.to_csv(out_path(OUT_DAILY_DEMAND_FROM_HOURLY), index=False)
print(f"✅ Saved: {out_path(OUT_DAILY_DEMAND_FROM_HOURLY)} ({len(daily_demand)} rows)")

# Build monthly demand (from aggregated daily) — BEFORE calibration
daily_demand["year_month"] = daily_demand["date"].dt.to_period("M")
monthly_from_hourly = (
    daily_demand.groupby("year_month", as_index=False)
                .agg(demand_TWh=("demand_MWh_day", lambda x: x.sum()/1e6))
)
monthly_from_hourly["year_month"] = monthly_from_hourly["year_month"].astype(str)

# -------------------------------------------------------------------
# SECTION 2 — READ NEPRA MONTHLY (WIDE) AND PREP FY 2023-24 ONLY
# -------------------------------------------------------------------
def tidy_monthly_from_wide(csv_path: str, fy_col: str) -> pd.DataFrame:
    """Read a wide 'Month + FY columns' CSV and return tidy DF for the target FY:
       Columns -> 'year_month' (YYYY-MM) and 'value' (float)."""
    m_raw = pd.read_csv(csv_path)
    if "Month" in m_raw.columns and fy_col in m_raw.columns:
        m = m_raw[["Month", fy_col]].copy()
        m.columns = ["Month", "value"]
        m["Month"] = m["Month"].astype(str).str.strip().str.title()
        order = ["July","August","September","October","November","December",
                 "January","February","March","April","May","June"]
        m = m.set_index("Month").reindex(order).reset_index()

        month_to_num = {
            "July":7, "August":8, "September":9, "October":10, "November":11, "December":12,
            "January":1, "February":2, "March":3, "April":4, "May":5, "June":6
        }
        start_year = int(fy_col.split("-")[0])        # "2023-24" -> 2023
        rows = []
        for _, r in m.iterrows():
            mon_name = r["Month"]
            val = r["value"]
            mon = month_to_num[mon_name]
            year = start_year if mon >= 7 else start_year + 1
            ym = f"{year:04d}-{mon:02d}"
            rows.append((ym, float(val) if pd.notna(val) else np.nan))
        return pd.DataFrame(rows, columns=["year_month", "value"])
    elif {"year_month","demand_TWh"}.issubset(m_raw.columns):
        return m_raw.rename(columns={"demand_TWh":"value"})[["year_month","value"]].copy()
    else:
        raise ValueError("Monthly file must be either wide (Month + FY columns) or tidy (year_month,demand_TWh).")

monthly_neat = tidy_monthly_from_wide(MONTHLY_DEMAND_FILE, FISCAL_YEAR_TARGET)
monthly_neat.to_csv(out_path(OUT_MONTHLY_NEAT_FROM_WIDE), index=False)
print(f"✅ Saved: {out_path(OUT_MONTHLY_NEAT_FROM_WIDE)} (FY {FISCAL_YEAR_TARGET})")

# ---------------------------------------------------------------
# SECTION 2A — OPTIONAL CALIBRATION (ENERGY_TWh or PEAK_MW)
# ---------------------------------------------------------------
def ensure_year_month_str(df: pd.DataFrame, ym_col="year_month", date_col=None):
    """Ensure df[ym_col] exists and is 'YYYY-MM' string."""
    from pandas.api.types import is_period_dtype, is_datetime64_any_dtype
    if date_col and date_col in df.columns and ym_col not in df.columns:
        df[date_col] = pd.to_datetime(df[date_col], errors="coerce")
        df[ym_col] = df[date_col].dt.to_period("M").astype(str)
        return df

    if ym_col not in df.columns:
        if date_col and date_col in df.columns:
            df[date_col] = pd.to_datetime(df[date_col], errors="coerce")
            df[ym_col] = df[date_col].dt.to_period("M").astype(str)
            return df
        raise ValueError(f"'{ym_col}' not found and no usable '{date_col}' to derive it from.")

    s = df[ym_col]
    if is_period_dtype(s):
        df[ym_col] = s.astype(str); return df
    if is_datetime64_any_dtype(s):
        df[ym_col] = pd.to_datetime(s, errors="coerce").dt.to_period("M").astype(str); return df

    try_parse = pd.to_datetime(s, errors="coerce")
    if try_parse.notna().any():
        df[ym_col] = try_parse.dt.to_period("M").astype(str)
    else:
        df[ym_col] = s.astype(str).str.slice(0, 7)
    return df

monthly_from_hourly = ensure_year_month_str(monthly_from_hourly, "year_month")
daily_demand = ensure_year_month_str(daily_demand, "year_month", date_col="date")
monthly_neat = ensure_year_month_str(monthly_neat, "year_month")
if "datetime" in h.columns:
    h["datetime"] = pd.to_datetime(h["datetime"], errors="coerce")
    h["year_month"] = h["datetime"].dt.to_period("M").astype(str)

if MONTHLY_INPUT_KIND == "energy_TWh":
    print("Calibrating daily demand to official MONTHLY ENERGY totals (TWh)…")
    m_off = monthly_neat.rename(columns={"value": "demand_TWh"}).copy()
    m_off = ensure_year_month_str(m_off, "year_month")
    m_merged = monthly_from_hourly.merge(
        m_off, on="year_month", how="inner", suffixes=("_calc", "_official")
    )

    if m_merged.empty:
        print("⚠️ No overlapping months found for energy calibration. Skipping.")
        monthly_after_calib = monthly_from_hourly.copy()
    else:
        m_merged["scale"] = np.where(
            m_merged["demand_TWh_calc"] > 0,
            m_merged["demand_TWh_official"] / m_merged["demand_TWh_calc"],
            1.0
        )
        daily_demand = daily_demand.merge(
            m_merged[["year_month", "scale"]], on="year_month", how="left"
        )
        daily_demand["scale"] = daily_demand["scale"].fillna(1.0)
        daily_demand["demand_MWh_day"] = daily_demand["demand_MWh_day"] * daily_demand["scale"]
        daily_demand.drop(columns=["scale"], inplace=True)

        monthly_after_calib = (
            daily_demand.groupby("year_month", as_index=False)
                        .agg(demand_TWh=("demand_MWh_day", lambda x: x.sum() / 1e6))
        )
        monthly_after_calib["year_month"] = monthly_after_calib["year_month"].astype(str)
        monthly_after_calib.to_csv(out_path(OUT_MONTHLY_DEMAND_CALIB), index=False)
        print(f"✅ Saved: {out_path(OUT_MONTHLY_DEMAND_CALIB)}")

elif MONTHLY_INPUT_KIND == "peak_MW":
    print("Calibrating by MONTHLY PEAK (MW): matching hourly monthly max to official peak…")
    peaks_calc = (
        h.groupby("year_month", as_index=False)
         .agg(peak_MW_calc=("demand_mw", "max"))
    )
    m_peaks = monthly_neat.rename(columns={"value": "peak_MW_official"}).copy()
    m_peaks = ensure_year_month_str(m_peaks, "year_month")
    pm = peaks_calc.merge(m_peaks, on="year_month", how="inner")

    if pm.empty:
        print("⚠️ No overlapping months found for peak calibration. Skipping.")
        monthly_after_calib = monthly_from_hourly.copy()
    else:
        pm["scale"] = np.where(
            pm["peak_MW_calc"] > 0,
            pm["peak_MW_official"] / pm["peak_MW_calc"],
            1.0
        )
        daily_demand = daily_demand.merge(
            pm[["year_month", "scale"]], on="year_month", how="left"
        )
        daily_demand["scale"] = daily_demand["scale"].fillna(1.0)
        daily_demand["demand_MWh_day"] = daily_demand["demand_MWh_day"] * daily_demand["scale"]
        daily_demand.drop(columns=["scale"], inplace=True)

        monthly_after_calib = (
            daily_demand.groupby("year_month", as_index=False)
                        .agg(demand_TWh=("demand_MWh_day", lambda x: x.sum() / 1e6))
        )
        monthly_after_calib["year_month"] = monthly_after_calib["year_month"].astype(str)
        monthly_after_calib.to_csv(out_path(OUT_MONTHLY_DEMAND_CALIB), index=False)
        print(f"✅ Saved (peak-based scaling): {out_path(OUT_MONTHLY_DEMAND_CALIB)}")
else:
    print("ℹ️ Unknown MONTHLY_INPUT_KIND. Skipping calibration.")
    monthly_after_calib = monthly_from_hourly.copy()

# ------------------------------------------------------
# SECTION 3 — LOAD DAILY RENEWABLES & MAKE DAILY MWh
# ------------------------------------------------------
print("Loading daily renewables (NASA)…")
r = pd.read_csv(RENEWABLES_DAILY_FILE, parse_dates=["date"])
req_cols = {"date", "solar_kwh_m2_day", "wind_m_s"}
missing = req_cols - set(r.columns)
if missing:
    raise ValueError(f"Renewables daily file missing columns: {missing}")
r = r.sort_values("date").reset_index(drop=True)

# Align common dates between demand & renewables
common = daily_demand[["date"]].merge(r[["date"]], on="date", how="inner")
daily_demand = common.merge(daily_demand, on="date", how="left")
r            = common.merge(r,            on="date", how="left")

# --------- CORRECT CONVERSIONS (FIXES) ---------
# SOLAR — Equivalent Sun Hours × PR  (NO ×24)
solar_es = r["solar_kwh_m2_day"].clip(lower=0)                 # kWh/m²/day ~ ES
r["solar_MWh_day"] = SOLAR_CAPACITY_MW * solar_es * SOLAR_PERFORMANCE_RATIO

# WIND — Physics-based CF from wind speed (cubic vs rated) × availability
v = r["wind_m_s"].clip(lower=0)
wind_cf = np.minimum((v / WIND_RATED_SPEED_MS) ** 3, 1.0)
r["wind_MWh_day"]  = WIND_CAPACITY_MW * 24.0 * wind_cf * WIND_AVAILABILITY

# Total RE
r["re_MWh_day"] = r["solar_MWh_day"] + r["wind_MWh_day"]

# Save daily renewables generation
r_out = r[["date","solar_MWh_day","wind_MWh_day","re_MWh_day"]].copy()
r_out.to_csv(out_path(OUT_DAILY_RE_GENERATION), index=False)
print(f"✅ Saved: {out_path(OUT_DAILY_RE_GENERATION)}")

# ------------------------------------------------------
# SECTION 4 — DAILY OPTIMIZER: COVERAGE & NET DEMAND
# ------------------------------------------------------
daily = daily_demand.merge(
    r[["date","solar_MWh_day","wind_MWh_day","re_MWh_day"]],
    on="date", how="left"
)
daily["covered_MWh_day"]   = np.minimum(daily["re_MWh_day"], daily["demand_MWh_day"])
daily["net_MWh_day"]       = daily["demand_MWh_day"] - daily["covered_MWh_day"]
daily["re_share_day_pct"]  = np.where(
    daily["demand_MWh_day"] > 0,
    100.0 * daily["covered_MWh_day"] / daily["demand_MWh_day"],
    0.0
)

# Accuracy vs 7-day moving baseline of covered_MWh_day
daily = daily.sort_values("date").reset_index(drop=True)
daily["baseline_MWh_day"] = daily["covered_MWh_day"].rolling(
    window=BASELINE_WINDOW_D, min_periods=3, center=True
).mean()

eps = 1e-6
diff = (daily["covered_MWh_day"] - daily["baseline_MWh_day"]).abs()
daily["acc_pct_continuous"] = 100.0 * (1.0 - (diff / daily["baseline_MWh_day"].clip(lower=eps)))
daily.loc[daily["baseline_MWh_day"] <= 0, "acc_pct_continuous"] = np.nan
daily["acc_hit"] = np.where(
    (diff / daily["baseline_MWh_day"].clip(lower=eps)) <= TOLERANCE_PCT, 1, 0
)
daily.loc[daily["baseline_MWh_day"] <= 0, "acc_hit"] = np.nan

daily_out = daily[[
    "date", "demand_MWh_day",
    "solar_MWh_day", "wind_MWh_day", "re_MWh_day",
    "covered_MWh_day", "net_MWh_day", "re_share_day_pct",
    "baseline_MWh_day", "acc_pct_continuous", "acc_hit"
]]
daily_out.to_csv(out_path(OUT_DAILY_OPTIMIZER), index=False)
print(f"✅ Saved: {out_path(OUT_DAILY_OPTIMIZER)} ({len(daily_out)} rows)")

# ------------------------------------------------------
# SECTION 5 — MONTHLY OPTIMIZER KPIs (TWh, %)
# ------------------------------------------------------
daily["year_month"] = daily["date"].dt.to_period("M")
monthly = (
    daily.groupby("year_month", as_index=False).agg(
        demand_TWh        = ("demand_MWh_day",   lambda x: x.sum()/1e6),
        solar_TWh         = ("solar_MWh_day",    lambda x: x.sum()/1e6),
        wind_TWh          = ("wind_MWh_day",     lambda x: x.sum()/1e6),
        renewable_TWh     = ("covered_MWh_day",  lambda x: x.sum()/1e6),
        net_demand_TWh    = ("net_MWh_day",      lambda x: x.sum()/1e6),
        acc_cont_pct_mean = ("acc_pct_continuous", "mean"),
        acc_hit_pct       = ("acc_hit", lambda x: 100.0 * np.nanmean(x))
    )
    .assign(
        renewable_share_pct=lambda df: np.where(
            df["demand_TWh"] > 0, 100.0 * df["renewable_TWh"] / df["demand_TWh"], 0.0
        )
    )
)
monthly["year_month"] = monthly["year_month"].astype(str)
monthly.to_csv(out_path(OUT_MONTHLY_OPTIMIZER), index=False)
print(f"✅ Saved: {out_path(OUT_MONTHLY_OPTIMIZER)} ({len(monthly)} rows)")

# ------------------------------------------------------
# SECTION 6 — SUMMARY KPI PRINTS
# ------------------------------------------------------
fy_share_pct = 100.0 * daily_out["covered_MWh_day"].sum() / max(daily_out["demand_MWh_day"].sum(), 1e-6)
acc_cont_overall = daily_out["acc_pct_continuous"].mean(skipna=True)
acc_hit_overall  = 100.0 * daily_out["acc_hit"].mean(skipna=True)

print("\n----- Renewable Optimizer KPIs -----")
print(f"FY Renewable Share (%)          : {fy_share_pct:,.2f}%")
print(f"Optimizer Accuracy (continuous) : {acc_cont_overall:,.2f}%")
print(f"Optimizer Accuracy (hit-rate)   : {acc_hit_overall:,.2f}% (tolerance ±{int(TOLERANCE_PCT*100)}%)")
print("------------------------------------")

# ------------------------------------------------------
# SECTION 7 — PLOTS (4 charts)
# ------------------------------------------------------
with themed(THEME_A):
    fig, ax = plt.subplots()
    ax.plot(daily["date"], daily["demand_MWh_day"], label="Demand")
    ax.plot(daily["date"], daily["covered_MWh_day"], label="Covered by RE")
    ax.plot(daily["date"], daily["net_MWh_day"], label="Net Demand")
    tidy_ax(ax, title="Daily Demand vs Covered vs Net (full year)", xlabel="Date", ylabel="MWh/day")
    ax.legend(); fig.autofmt_xdate(); fig.tight_layout()
    fig.savefig(out_path(PLOT1_DAILY_DCN_365)); plt.close(fig)

with themed(THEME_A):
    fig, ax = plt.subplots()
    ax.plot(monthly["year_month"], monthly["demand_TWh"], marker="o", label="Demand")
    ax.plot(monthly["year_month"], monthly["renewable_TWh"], marker="o", label="Covered by RE")
    ax.plot(monthly["year_month"], monthly["net_demand_TWh"], marker="o", label="Net Demand")
    tidy_ax(ax, title="Monthly Demand vs Covered vs Net", xlabel="Month", ylabel="TWh")
    ax.legend(); fig.autofmt_xdate(); fig.tight_layout()
    fig.savefig(out_path(PLOT2_MONTHLY_DCN)); plt.close(fig)

with themed(THEME_B):
    fig, ax1 = plt.subplots()
    ax1.bar(daily["date"], daily["solar_MWh_day"], label="Solar")
    ax1.bar(daily["date"], daily["wind_MWh_day"], bottom=daily["solar_MWh_day"], label="Wind")
    tidy_ax(ax1, title="Daily Renewable Generation & Share", xlabel="Date", ylabel="MWh/day")
    ax2 = ax1.twinx()
    ax2.plot(daily["date"], daily["re_share_day_pct"], marker="o", linewidth=1.6, label="RE Share (%)")
    ax2.set_ylabel("RE Share (%)")
    l1, lb1 = ax1.get_legend_handles_labels(); l2, lb2 = ax2.get_legend_handles_labels()
    ax1.legend(l1 + l2, lb1 + lb2, loc="upper left")
    fig.autofmt_xdate(); fig.tight_layout()
    fig.savefig(out_path(PLOT3_DAILY_RE_SHARE)); plt.close(fig)

with themed(THEME_B):
    fig, ax1 = plt.subplots()
    x = np.arange(len(monthly))
    ax1.bar(x, monthly["solar_TWh"], label="Solar")
    ax1.bar(x, monthly["wind_TWh"], bottom=monthly["solar_TWh"], label="Wind")
    ax1.set_xticks(x); ax1.set_xticklabels(monthly["year_month"], rotation=45, ha="right")
    tidy_ax(ax1, title="Monthly Renewable Generation & Share", xlabel="Month", ylabel="TWh")
    ax2 = ax1.twinx()
    ax2.plot(x, monthly["renewable_share_pct"], marker="o", linewidth=1.8, label="Renewable Share (%)")
    ax2.set_ylabel("Renewable Share (%)")
    l1, lb1 = ax1.get_legend_handles_labels(); l2, lb2 = ax2.get_legend_handles_labels()
    ax1.legend(l1 + l2, lb1 + lb2, loc="upper left")
    fig.tight_layout()
    fig.savefig(out_path(PLOT4_MONTHLY_RE_SH)); plt.close(fig)

# ==========================================================
# STEP 3: CARBON EMISSIONS (Daily & Monthly) — Corrected
# ==========================================================
INPUT_DIR_CO2  = OUTPUT_DIR
OUTPUT_DIR_CO2 = OUTPUT_DIR / "co2"
LAST_N_DAYS_FOR_DAILY_PLOT = 30

print(f"Using emission factor: {EMISSION_FACTOR_KG_PER_KWH}")

OUTPUT_DIR_CO2.mkdir(parents=True, exist_ok=True)
# Clean old outputs
for f in OUTPUT_DIR_CO2.glob("*.csv"): f.unlink()
for f in OUTPUT_DIR_CO2.glob("*.png"): f.unlink()

# Load optimizer outputs
OPTIMIZER_DAILY   = INPUT_DIR_CO2 / OUT_DAILY_OPTIMIZER
OPTIMIZER_MONTHLY = INPUT_DIR_CO2 / OUT_MONTHLY_OPTIMIZER
if not OPTIMIZER_DAILY.exists():   raise FileNotFoundError(f"Missing {OPTIMIZER_DAILY}")
if not OPTIMIZER_MONTHLY.exists(): raise FileNotFoundError(f"Missing {OPTIMIZER_MONTHLY}")

daily = pd.read_csv(OPTIMIZER_DAILY, parse_dates=["date"])
monthly = pd.read_csv(OPTIMIZER_MONTHLY)

need_daily = {"date", "demand_MWh_day", "net_MWh_day"}
if not need_daily.issubset(daily.columns):
    missing = need_daily - set(daily.columns)
    raise ValueError(f"{OUT_DAILY_OPTIMIZER} is missing columns: {missing}")

need_monthly = {"year_month", "demand_TWh", "net_demand_TWh"}
if not need_monthly.issubset(monthly.columns):
    missing = need_monthly - set(monthly.columns)
    raise ValueError(f"{OUT_MONTHLY_OPTIMIZER} is missing columns: {missing}")

# DAILY EMISSIONS (kg)
daily["gross_emissions_kg"]   = daily["demand_MWh_day"] * 1000.0 * EMISSION_FACTOR_KG_PER_KWH
daily["net_emissions_kg"]     = daily["net_MWh_day"]     * 1000.0 * EMISSION_FACTOR_KG_PER_KWH
daily["avoided_emissions_kg"] = daily["gross_emissions_kg"] - daily["net_emissions_kg"]
OUT_DAILY_EMISSIONS = OUTPUT_DIR_CO2 / "Emissions_DAILY.csv"
daily_out = daily[[
    "date",
    "demand_MWh_day", "covered_MWh_day", "net_MWh_day",
    "gross_emissions_kg", "net_emissions_kg", "avoided_emissions_kg"
]].copy()
daily_out.to_csv(OUT_DAILY_EMISSIONS, index=False)
print(f"✅ Saved daily emissions: {OUT_DAILY_EMISSIONS} ({len(daily_out)} rows)")

# MONTHLY EMISSIONS (Mt)
monthly["gross_emissions_Mt"]   = (monthly["demand_TWh"]     * 1e9 * EMISSION_FACTOR_KG_PER_KWH) / 1e9
monthly["net_emissions_Mt"]     = (monthly["net_demand_TWh"] * 1e9 * EMISSION_FACTOR_KG_PER_KWH) / 1e9
monthly["avoided_emissions_Mt"] = monthly["gross_emissions_Mt"] - monthly["net_emissions_Mt"]

keep_cols = [
    "year_month",
    "demand_TWh", "net_demand_TWh",
    "solar_TWh", "wind_TWh", "renewable_TWh", "renewable_share_pct",
    "gross_emissions_Mt", "net_emissions_Mt", "avoided_emissions_Mt",
    "acc_cont_pct_mean", "acc_hit_pct"
]
monthly_out = monthly[[c for c in keep_cols if c in monthly.columns]].copy()

OUT_MONTHLY_EMISSIONS = OUTPUT_DIR_CO2 / "Emissions_MONTHLY.csv"
monthly_out.to_csv(OUT_MONTHLY_EMISSIONS, index=False)
print(f"✅ Saved monthly emissions: {OUT_MONTHLY_EMISSIONS} ({len(monthly_out)} rows)")

# FY KPIs
fy_gross_Mt   = daily_out["gross_emissions_kg"].sum()   / 1e9
fy_net_Mt     = daily_out["net_emissions_kg"].sum()     / 1e9
fy_avoided_Mt = daily_out["avoided_emissions_kg"].sum() / 1e9

fy_demand_kWh = daily_out["demand_MWh_day"].sum() * 1000.0
fy_net_kWh    = daily_out["net_MWh_day"].sum()     * 1000.0

intensity_baseline = (fy_gross_Mt * 1e9) / max(fy_demand_kWh, 1e-6)
intensity_net      = (fy_net_Mt   * 1e9) / max(fy_net_kWh, 1e-6)
reduction_pct      = 100.0 * (fy_avoided_Mt / max(fy_gross_Mt, 1e-9))

print("\n----- Step 3: Carbon Emissions KPIs -----")
print(f"Gross CO₂ (FY, Mt)          : {fy_gross_Mt:,.2f}")
print(f"Net CO₂ (FY, Mt)            : {fy_net_Mt:,.2f}")
print(f"CO₂ Avoided (FY, Mt)        : {fy_avoided_Mt:,.2f}")
print(f"CO₂ Reduction (%)           : {reduction_pct:,.2f}%")
print(f"Intensity (baseline, kg/kWh): {intensity_baseline:,.3f}")
print(f"Intensity (net, kg/kWh)     : {intensity_net:,.3f}")
print(f"Emission factor (kg/kWh)    : {EMISSION_FACTOR_KG_PER_KWH}")
print("-----------------------------------------")

# Save KPI CSV
OUT_KPI_CSV = OUTPUT_DIR_CO2 / "Emissions_KPIs.csv"
kpi_df = pd.DataFrame({
    "Metric": [
        "Gross CO₂ (FY, Mt)",
        "Net CO₂ (FY, Mt)",
        "CO₂ Avoided (FY, Mt)",
        "CO₂ Reduction (%)",
        "Intensity (baseline, kg/kWh)",
        "Intensity (net, kg/kWh)"
    ],
    "Value": [
        round(fy_gross_Mt, 3),
        round(fy_net_Mt, 3),
        round(fy_avoided_Mt, 3),
        round(reduction_pct, 2),
        round(intensity_baseline, 3),
        round(intensity_net, 3)
    ]
})
kpi_df.to_csv(OUT_KPI_CSV, index=False)
print(f"📊 Saved KPIs: {OUT_KPI_CSV}")

# PLOTS (CO₂)
PLOT_MONTHLY_PNG = OUTPUT_DIR_CO2 / "plot_monthly_co2.png"
PLOT_DAILY_PNG   = OUTPUT_DIR_CO2 / "plot_daily_lastN.png"

plt.figure(figsize=(12,6))
x = np.arange(len(monthly_out))
plt.bar(x - 0.2, monthly_out["gross_emissions_Mt"], width=0.4, label="Gross CO₂ (Mt)")
plt.bar(x + 0.2, monthly_out["net_emissions_Mt"],   width=0.4, label="Net CO₂ (Mt)")
plt.plot(x, monthly_out["avoided_emissions_Mt"], marker="o", linestyle="-", label="CO₂ Avoided (Mt)")
plt.title("Monthly CO₂ Emissions: Gross vs Net (with Avoided)")
plt.xlabel("Month"); plt.ylabel("Emissions (Mt)")
plt.xticks(x, monthly_out["year_month"], rotation=45, ha="right")
plt.legend(); plt.tight_layout(); plt.savefig(PLOT_MONTHLY_PNG, dpi=160); plt.show()
print(f"🖼️ Saved: {PLOT_MONTHLY_PNG}")

last_n = daily_out.tail(LAST_N_DAYS_FOR_DAILY_PLOT)
fig, ax1 = plt.subplots(figsize=(12,5))
ax1.plot(last_n["date"], last_n["demand_MWh_day"], label="Demand (MWh/day)")
ax1.plot(last_n["date"], last_n["net_MWh_day"],    label="Net Demand (MWh/day)")
ax1.set_xlabel("Date"); ax1.set_ylabel("Energy (MWh/day)")
ax1.set_title(f"Daily Demand vs Net Demand & CO₂ Avoided (last {LAST_N_DAYS_FOR_DAILY_PLOT} days)")
ax2 = ax1.twinx()
ax2.plot(last_n["date"], last_n["avoided_emissions_kg"]/1000.0, label="CO₂ Avoided (tonnes/day)", linestyle="--")
ax2.set_ylabel("CO₂ Avoided (tonnes/day)")
l1, lab1 = ax1.get_legend_handles_labels(); l2, lab2 = ax2.get_legend_handles_labels()
ax1.legend(l1 + l2, lab1 + lab2, loc="upper left")
plt.tight_layout(); plt.savefig(PLOT_DAILY_PNG, dpi=160); plt.show()
print(f"🖼️ Saved: {PLOT_DAILY_PNG}")

# ------------------------------------------------------
# SECTION 8 — SCENARIO SIMULATOR (UI sliders ready)
# ------------------------------------------------------
@dataclass
class ScenarioImpact:
    solar_gw: float
    wind_gw: float
    fy_renewable_share_pct: float
    fy_co2_reduction_pct_vs_baseline: float
    peak_demand_reduction_mw: float
    fy_co2_gross_mt: float
    fy_co2_net_mt: float
    fy_co2_avoided_mt: float

# Cache baseline from this run
_baseline_fy_demand_mwh = daily_out["demand_MWh_day"].sum()
_baseline_fy_cov_mwh    = daily_out["covered_MWh_day"].sum()
_baseline_fy_net_mwh    = daily_out["net_MWh_day"].sum()
_baseline_gross_mt      = (_baseline_fy_demand_mwh * 1000.0 * EMISSION_FACTOR_KG_PER_KWH) / 1e9
_baseline_net_mt        = (_baseline_fy_net_mwh    * 1000.0 * EMISSION_FACTOR_KG_PER_KWH) / 1e9

_peak_idx = daily_out["demand_MWh_day"].idxmax()
_peak_day = daily_out.loc[_peak_idx, "date"]
_baseline_peak_avg_mw = daily_out.loc[_peak_idx, "demand_MWh_day"] / 24.0

def _build_daily_with_capacities(solar_gw: float, wind_gw: float) -> pd.DataFrame:
    s_mw = max(solar_gw, 0.0) * 1000.0
    w_mw = max(wind_gw, 0.0) * 1000.0
    gen = pd.DataFrame({
        "date": r["date"],
        "solar_MWh_day": s_mw * solar_es * SOLAR_PERFORMANCE_RATIO,
        "wind_MWh_day":  w_mw * 24.0 * np.minimum((v / WIND_RATED_SPEED_MS) ** 3, 1.0) * WIND_AVAILABILITY
    })
    gen["re_MWh_day"] = gen["solar_MWh_day"] + gen["wind_MWh_day"]
    df = daily_demand.merge(gen, on="date", how="inner")
    df["covered_MWh_day"] = np.minimum(df["re_MWh_day"], df["demand_MWh_day"])
    df["net_MWh_day"]     = df["demand_MWh_day"] - df["covered_MWh_day"]
    return df

def simulate_scenario(solar_gw: float = SOLAR_CAPACITY_MW/1000.0,
                      wind_gw:  float = WIND_CAPACITY_MW/1000.0) -> ScenarioImpact:
    df = _build_daily_with_capacities(solar_gw, wind_gw)
    fy_demand_mwh = df["demand_MWh_day"].sum()
    fy_cov_mwh    = df["covered_MWh_day"].sum()
    fy_net_mwh    = df["net_MWh_day"].sum()
    fy_share_pct  = 100.0 * fy_cov_mwh / max(fy_demand_mwh, 1e-6)

    gross_mt  = (fy_demand_mwh * 1000.0 * EMISSION_FACTOR_KG_PER_KWH) / 1e9
    net_mt    = (fy_net_mwh    * 1000.0 * EMISSION_FACTOR_KG_PER_KWH) / 1e9
    avoided_mt= gross_mt - net_mt
    co2_red_pct = 100.0 * ((_baseline_net_mt - net_mt) / max(_baseline_net_mt, 1e-9))

    # Peak reduction (approx) on baseline's max-demand day
    this_row = df.loc[df["date"] == pd.to_datetime(_peak_day)].iloc[0]
    this_peak_avg_mw = this_row["net_MWh_day"] / 24.0
    peak_drop_mw = _baseline_peak_avg_mw - this_peak_avg_mw

    return ScenarioImpact(
        solar_gw=float(solar_gw),
        wind_gw=float(wind_gw),
        fy_renewable_share_pct=float(fy_share_pct),
        fy_co2_reduction_pct_vs_baseline=float(co2_red_pct),
        peak_demand_reduction_mw=float(peak_drop_mw),
        fy_co2_gross_mt=float(gross_mt),
        fy_co2_net_mt=float(net_mt),
        fy_co2_avoided_mt=float(avoided_mt),
    )

def save_scenario_csv(impact: ScenarioImpact, path: Path = OUTPUT_DIR_CO2 / "Scenario_Impact.csv"):
    df = pd.DataFrame([{
        "solar_GW": impact.solar_gw,
        "wind_GW": impact.wind_gw,
        "FY_Renewable_Share_pct": round(impact.fy_renewable_share_pct, 2),
        "FY_CO2_Reduction_pct_vs_Baseline": round(impact.fy_co2_reduction_pct_vs_baseline, 2),
        "Peak_Demand_Reduction_MW": round(impact.peak_demand_reduction_mw, 0),
        "FY_CO2_Gross_Mt": round(impact.fy_co2_gross_mt, 3),
        "FY_CO2_Net_Mt": round(impact.fy_co2_net_mt, 3),
        "FY_CO2_Avoided_Mt": round(impact.fy_co2_avoided_mt, 3),
    }])
    df.to_csv(path, index=False)
    print(f"✅ Scenario impact saved: {path}")

# Default scenario save (using current capacities)
default_impact = simulate_scenario()
save_scenario_csv(default_impact)
