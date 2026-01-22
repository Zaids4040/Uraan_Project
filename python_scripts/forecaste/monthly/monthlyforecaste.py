# ==========================================================
# Pakistan Monthly Peak Demand Forecast (Prophet) — upgraded
# - Cleans OUTPUT_DIR each run
# - Header legend (no overlap), blue=Actual, green=Forecast
# - Title set to "Daily Forecasting for following Fiscal Year"
# - RMSE% (mean-normalized) shown under title
# - Explicit save paths for CSV/PNGs
# ==========================================================

import os, shutil
import pandas as pd
import numpy as np
import matplotlib.pyplot as plt
import matplotlib.dates as mdates
from pathlib import Path

# ---------- 0) CONFIG ----------
# Change these two to your folders
INPUT_DIR  = Path(r"/home/ostores/public_html/hackathon/uploads/")                      # where your input CSV is
OUTPUT_DIR = Path(r"/home/ostores/public_html/hackathon/output/monthly")      # where outputs will be written

# Input filename (Table 56 style)
INPUT_CSV = INPUT_DIR / "Pakistan_Monthly_Peak_Demand_NEPRAreport.csv"

# How many future months to forecast
FORECAST_PERIODS = 60
FIG_DPI = 140

# ---------- 0a) CLEAN OUTPUT FOLDER ----------
def clean_output_dir(dir_path: Path):
    dir_path.mkdir(parents=True, exist_ok=True)
    for item in dir_path.iterdir():
        try:
            if item.is_file() or item.is_symlink():
                item.unlink(missing_ok=True)
            elif item.is_dir():
                shutil.rmtree(item)
        except Exception as e:
            print(f"Warning: could not remove {item}: {e}")

clean_output_dir(OUTPUT_DIR)

# ---------- 1) LOAD MONTHLY TABLE 56 ----------
df = pd.read_csv(INPUT_CSV)

# Expected columns: Month + FY columns
required_cols = {"Month","2019-20","2020-21","2021-22","2022-23","2023-24"}
missing = required_cols - set(df.columns)
if missing:
    raise ValueError(f"Missing expected columns in CSV: {missing}")

# Order months by fiscal order (Jul→Jun)
fiscal_order = ["July","August","September","October","November","December",
                "January","February","March","April","May","June"]
df["Month"] = pd.Categorical(df["Month"], categories=fiscal_order, ordered=True)
df = df.sort_values("Month").reset_index(drop=True)

# ---------- 2) WIDE → LONG and build Prophet ts(ds,y) ----------
long_df = df.melt(id_vars="Month", var_name="FiscalYear", value_name="PeakMW")
long_df["PeakMW"] = pd.to_numeric(long_df["PeakMW"], errors="coerce")
long_df.dropna(subset=["PeakMW"], inplace=True)

month_to_num = {
    "January":1,"February":2,"March":3,"April":4,"May":5,"June":6,
    "July":7,"August":8,"September":9,"October":10,"November":11,"December":12
}

def fiscal_to_calendar_year(fy_label: str, month_name: str) -> int:
    start = int(fy_label.split("-")[0])  # e.g., "2019-20" -> 2019
    end   = start + 1
    mnum  = month_to_num[month_name]
    # Fiscal: Jul(start)..Jun(end)
    return start if mnum >= 7 else end

records = []
for _, r in long_df.iterrows():
    mname = r["Month"]
    fy    = r["FiscalYear"]
    value = r["PeakMW"]
    cal_year  = fiscal_to_calendar_year(fy, mname)
    cal_month = month_to_num[mname]
    ds = pd.Timestamp(year=cal_year, month=cal_month, day=1)
    records.append({"ds": ds, "y": float(value)})

ts = pd.DataFrame(records).sort_values("ds").reset_index(drop=True)

# ---------- 3) FIT PROPHET ----------
try:
    from prophet import Prophet
except ImportError:
    from fbprophet import Prophet

m = Prophet(
    yearly_seasonality=True,
    weekly_seasonality=False,
    daily_seasonality=False,
    seasonality_mode="additive"
)
m.fit(ts)

# ---------- 4) FORECAST with horizon set to end of NEXT FY ----------

def fy_start_year(ts):  # fiscal year starts in July
    return ts.year if ts.month >= 7 else ts.year - 1

def fy_label_from_timestamp(ts):
    s = fy_start_year(ts)
    return f"{s}-{str((s+1) % 100).zfill(2)}"

# Label fiscal years in training data
ts["FY_start"] = ts["ds"].apply(fy_start_year)
ts["FY"]       = ts["ds"].apply(fy_label_from_timestamp)

# Find the last FULL fiscal year in history (12 months present)
counts = ts.groupby("FY_start")["ds"].nunique()
full_fys = counts[counts == 12].index
if len(full_fys) == 0:
    raise ValueError("No full fiscal year (12 months Jul→Jun) found in the data.")
last_full_fy_start = int(full_fys.max())    # e.g., 2023
next_fy_start      = last_full_fy_start + 1 # e.g., 2024

DISPLAY_ACTUAL_FY = f"{last_full_fy_start}-{str((last_full_fy_start+1) % 100).zfill(2)}"  # "2023-24"
DISPLAY_PRED_FY   = f"{next_fy_start}-{str((next_fy_start+1) % 100).zfill(2)}"            # "2024-25"

# Compute how many months we need to forecast so that we end at June of the NEXT FY
last_actual_ds = ts["ds"].max()  # last month present in data
target_end = pd.Timestamp(year=next_fy_start + 1, month=6, day=1)  # June of FY+1 (e.g., 2025-06-01)

def months_between(a: pd.Timestamp, b: pd.Timestamp) -> int:
    return (b.year - a.year) * 12 + (b.month - a.month)

needed_periods = months_between(last_actual_ds, target_end)
if needed_periods < 12:
    # Safety: guarantee at least 12 months available for the next FY slice
    needed_periods = 12

# Build future and forecast
future = m.make_future_dataframe(periods=needed_periods, freq="MS")
fcst   = m.predict(future)
fcst["FY"] = fcst["ds"].apply(fy_label_from_timestamp)

# ---------- 4.1) DISPLAY FILTER: show only FY-<last_full> (actual) and FY-<next> (forecast) ----------

# Actuals to display (exactly 12 months of the last full FY)
ts_disp = ts[ts["FY"] == DISPLAY_ACTUAL_FY].copy().sort_values("ds")
# Forecast to display: ONLY the next FY (12 months Jul..Jun)
fcst_future = fcst[fcst["ds"] > last_actual_ds].copy()
fcst_disp   = fcst_future[fcst_future["FY"] == DISPLAY_PRED_FY].copy().sort_values("ds")

# Sanity checks (optional but helpful)
assert ts_disp["ds"].nunique() == 12, f"Actual display FY {DISPLAY_ACTUAL_FY} is not 12 months."
assert fcst_disp["ds"].nunique() == 12, f"Forecast display FY {DISPLAY_PRED_FY} is not 12 months."

# (Optional) Save what we will plot
ts_disp[["ds","y","FY"]].to_csv(OUTPUT_DIR / f"display_actual_{DISPLAY_ACTUAL_FY}.csv", index=False)
fcst_disp[["ds","yhat","yhat_lower","yhat_upper","FY"]].to_csv(OUTPUT_DIR / f"display_forecast_{DISPLAY_PRED_FY}.csv", index=False)


# ---------- 5) BACKTEST (for RMSE%) ----------
HOLDOUT = 6
rmse_pct_mean = None
if len(ts) > HOLDOUT + 12:
    train = ts.iloc[:-HOLDOUT].copy()
    test  = ts.iloc[-HOLDOUT:].copy()

    m2 = Prophet(yearly_seasonality=True, weekly_seasonality=False, daily_seasonality=False)
    m2.fit(train)
    fut2 = m2.make_future_dataframe(periods=HOLDOUT, freq="MS")
    fc2  = m2.predict(fut2).tail(HOLDOUT)[["ds","yhat"]].set_index("ds")

    cmp = test.set_index("ds").join(fc2, how="left")
    mse = ((cmp["y"] - cmp["yhat"]) ** 2).mean()
    rmse = float(np.sqrt(mse))
    mean_actual = float(cmp["y"].mean())
    rmse_pct_mean = float(100.0 * rmse / mean_actual) if mean_actual != 0 else np.nan

    # Save diagnostics
    cmp["abs_err"] = (cmp["y"] - cmp["yhat"]).abs()
    cmp["pct_err"] = 100 * cmp["abs_err"] / cmp["y"].replace(0, np.nan)
    cmp_out = OUTPUT_DIR / "backtest_monthly_forecast_vs_actual.csv"
    cmp.to_csv(cmp_out)
    metrics = pd.DataFrame({
        "metric": ["MAE","MAPE_percent","RMSE","RMSE_percent_mean_norm"],
        "value": [cmp["abs_err"].mean(), cmp["pct_err"].mean(), rmse, rmse_pct_mean]
    })
    metrics_out = OUTPUT_DIR / "backtest_monthly_metrics.csv"
    metrics.to_csv(metrics_out, index=False)
    print("Saved:", cmp_out.resolve(), "|", metrics_out.resolve())
else:
    print("Skip backtest: not enough points for a 6-month holdout.")

# ---------- 6) OVERLAY-STYLE PLOT (like your screenshot) ----------
# ---------- 6) OVERLAY-STYLE PLOT (FULL HISTORY + FORECAST) ----------
import matplotlib.dates as mdates

# Use ALL actual data
ts_actual_all = ts.copy().sort_values("ds")

# Use ALL forecast points (in-sample + future)
fcst_all = fcst.copy().sort_values("ds")

fig, ax = plt.subplots(figsize=(10, 6))

# Actual (blue) – full history
ax.plot(
    ts_actual_all["ds"],
    ts_actual_all["y"],
    color="blue",
    linewidth=1.6,
    marker="o",
    label="Actual"
)

# Forecast (green) – full horizon (including in-sample fit + future)
ax.plot(
    fcst_all["ds"],
    fcst_all["yhat"],
    color="green",
    linewidth=1.6,
    label="Forecast"
)

# Confidence interval (light green) over full horizon
ax.fill_between(
    fcst_all["ds"].values,
    fcst_all["yhat_lower"].values,
    fcst_all["yhat_upper"].values,
    color="lightgreen",
    alpha=0.3,
    label="Confidence Interval"
)

# Title + RMSE% (from backtest section)
title = "Monthly Forecasting for following Fiscal Year"
rmse_line = f"(RMSE% = {rmse_pct_mean:.2f} %)" if rmse_pct_mean is not None else ""
plt.suptitle(f"{title}\n{rmse_line}", fontsize=13, weight="bold", y=0.98)

# Legend above the plot (no overlap)
ax.legend(
    loc="upper center",
    bbox_to_anchor=(0.5, 1.15),
    ncol=3,
    frameon=False
)

# Axis formatting – show full range (all history + all forecast)
ax.set_xlim([ts_actual_all["ds"].min(), fcst_all["ds"].max()])
ax.set_xlabel("Date")
ax.set_ylabel("MW")
ax.xaxis.set_major_formatter(mdates.DateFormatter("%Y-%m"))
plt.xticks(rotation=45)

plt.tight_layout(rect=[0, 0, 1, 0.93])

overlay_png = OUTPUT_DIR / "monthly_forecast_overlay_plot.png"
plt.savefig(overlay_png, dpi=FIG_DPI)
plt.close(fig)

print("Saved:", overlay_png.resolve())




