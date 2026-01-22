# ==========================================================
# Short-Term Forecast from Synthetic Hourly Data � Complete
# - Cleans OUTPUT_DIR each run
# - Title: "Daily Forecasting for following Fiscal Year"
# - RMSE% (mean-normalized) shown under the title
# - Header legend (no overlap), blue=Actual, green=Forecast
# - Saves forecast CSVs and optional hourly reconstruction
# ==========================================================

import os, shutil
import pandas as pd
import numpy as np
import matplotlib.pyplot as plt
import matplotlib.dates as mdates
from pathlib import Path

# ---------- 0) CONFIG (EDIT THESE PATHS) ----------
INPUT_DIR = Path("/home/ostores/public_html/hackathon/uploads/")
OUTPUT_DIR = Path("/home/ostores/public_html/hackathon/output/daily")

HOURLY_CSV         = INPUT_DIR / "Pakistan_Hourly_Demand_FY2023_24.csv"
TYPICAL_CURVES_CSV = INPUT_DIR / ""   # optional; leave blank or set to "Table55_TypicalCurves_Only.csv"

FORECAST_DAYS = 30        # forecast horizon (days)
FIG_DPI       = 140       # PNG resolution
AGG_MODE      = "peak"    # "peak" (daily max MW) or "energy" (sum of daily MWh)

RECONSTRUCT_HOURLY = True # try to rebuild 24h shapes for next 7 days if typical curves present
RECON_DAYS         = 7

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
OUTPUT_DIR.mkdir(parents=True, exist_ok=True)

# ---------- 1) LOAD HOURLY ----------
h = pd.read_csv(HOURLY_CSV, parse_dates=["datetime"])
h = h.sort_values("datetime").reset_index(drop=True)
h["date"] = h["datetime"].dt.date

# ---------- 2) BUILD DAILY SERIES ----------
if AGG_MODE.lower() == "peak":
    daily = h.groupby("date", as_index=False)["demand_mw"].max().rename(columns={"demand_mw": "y"})
elif AGG_MODE.lower() == "energy":
    daily = h.groupby("date", as_index=False)["demand_mw"].sum().rename(columns={"demand_mw": "y"})
else:
    raise ValueError("AGG_MODE must be 'peak' or 'energy'")

daily["ds"] = pd.to_datetime(daily["date"])
daily = daily[["ds", "y"]].sort_values("ds").reset_index(drop=True)
print("Daily series:", daily.head(), "\n...\n", daily.tail())

# ---------- 3) FIT PROPHET ----------
try:
    from prophet import Prophet
except ImportError:
    from fbprophet import Prophet

m = Prophet(
    yearly_seasonality=True,
    weekly_seasonality=True,
    daily_seasonality=False,
    seasonality_mode="additive"
)
m.fit(daily)

# ---------- 4) FORECAST NEXT N DAYS ----------
future = m.make_future_dataframe(periods=FORECAST_DAYS, freq="D")
fcst   = m.predict(future)

fcst_out = OUTPUT_DIR / "daily_forecast.csv"
fcst[["ds", "yhat", "yhat_lower", "yhat_upper"]].to_csv(fcst_out, index=False)
print(f"Saved daily forecast: {fcst_out.resolve()}")

# ---------- 4b) QUICK BACKTEST ON LAST 14 DAYS � to compute RMSE% for the title ----------
HOLDOUT = 14
rmse_pct_mean = np.nan  # default; shown as N/A if not enough history

if len(daily) > (HOLDOUT + 60):
    train = daily.iloc[:-HOLDOUT].copy()
    test  = daily.iloc[-HOLDOUT:].copy()

    m2 = Prophet(
        yearly_seasonality=True,
        weekly_seasonality=True,
        daily_seasonality=False,
        seasonality_mode="additive"
    )
    m2.fit(train)

    fut2 = m2.make_future_dataframe(periods=HOLDOUT, freq="D")
    fc2  = m2.predict(fut2).tail(HOLDOUT)[["ds", "yhat"]].set_index("ds")

    cmp = test.set_index("ds").join(fc2, how="left")
    cmp["abs_err"] = (cmp["y"] - cmp["yhat"]).abs()
    cmp["pct_err"] = 100 * cmp["abs_err"] / cmp["y"].replace(0, np.nan)

    mse  = ((cmp["y"] - cmp["yhat"]) ** 2).mean()
    rmse = float(np.sqrt(mse))
    mean_actual = float(cmp["y"].mean())
    rmse_pct_mean = float(100.0 * rmse / mean_actual) if mean_actual != 0 else np.nan

    # Save diagnostics
    cmp_out = OUTPUT_DIR / "backtest_forecast_vs_actual.csv"
    cmp.to_csv(cmp_out)
    metrics = pd.DataFrame({
        "metric": ["MAE", "MAPE_percent", "RMSE", "RMSE_percent_mean_norm"],
        "value": [cmp["abs_err"].mean(), cmp["pct_err"].mean(), rmse, rmse_pct_mean]
    })
    metrics_out = OUTPUT_DIR / "backtest_metrics.csv"
    metrics.to_csv(metrics_out, index=False)

    print("Backtest saved:", cmp_out.resolve(), "|", metrics_out.resolve())
else:
    print("Skip backtest: not enough daily points to hold out safely (need > 60 + HOLDOUT).")

# ---------- 5) FORECAST PLOT WITH HEADER LEGEND + RMSE% ----------
fig, ax = plt.subplots(figsize=(10, 6))

# Actual (history) � blue
ax.plot(daily["ds"], daily["y"], color="blue", label="Actual", linewidth=1.5)
# Forecast � green
ax.plot(fcst["ds"], fcst["yhat"], color="green", label="Forecast", linewidth=1.5)
# Confidence band � light green
ax.fill_between(fcst["ds"], fcst["yhat_lower"], fcst["yhat_upper"],
                color="lightgreen", alpha=0.3, label="Confidence Interval")

main_title = "Daily Forecasting for following Fiscal Year"
rmse_text  = f"(RMSE% = {round(rmse_pct_mean, 2)} %)" if np.isfinite(rmse_pct_mean) else "(RMSE% = N/A)"

plt.suptitle(f"{main_title}\n{rmse_text}", fontsize=13, weight="bold", color="black", y=0.98)

# Legend in header area
ax.legend(loc="upper center", bbox_to_anchor=(0.5, 1.15), ncol=3, frameon=False)

ax.set_xlabel("Date")
ax.set_ylabel("MW" if AGG_MODE.lower() == "peak" else "MWh")
ax.xaxis.set_major_formatter(mdates.DateFormatter("%Y-%m"))
plt.xticks(rotation=45)

plt.tight_layout(rect=[0, 0, 1, 0.93])  # leave room at top for legend/title
plot_path = OUTPUT_DIR / "daily_forecast_plot.png"
plt.savefig(plot_path, dpi=FIG_DPI)
plt.close(fig)
print("Forecast plot saved:", plot_path.resolve())

# ---------- 6) OPTIONAL: RECONSTRUCT HOURLY FOR NEXT 7 DAYS ----------
if RECONSTRUCT_HOURLY:
    summer = winter = None
    try:
        if str(TYPICAL_CURVES_CSV).strip():
            curves = pd.read_csv(TYPICAL_CURVES_CSV)
            pv = curves.pivot(index="Hour", columns="Scenario", values="Demand_MW")
            summer = (pv["Typical Summer Day"] / pv["Typical Summer Day"].max()).values
            winter = (pv["Typical Winter Day"] / pv["Typical Winter Day"].max()).values
        else:
            raise FileNotFoundError("No typical-curves file path provided.")
    except Exception as e:
        print("Typical curves not found or malformed; skipping hourly reconstruction.", e)

    if summer is not None and winter is not None:
        last_hist_day = daily["ds"].max()
        fc_next = fcst[fcst["ds"] > last_hist_day].copy().iloc[:RECON_DAYS].copy()

        def pick_curve(ts):
            mth = ts.month
            return "summer" if mth in {4,5,6,7,8,9} else "winter"

        hourly_rows = []
        for _, r in fc_next.iterrows():
            day = pd.Timestamp(r["ds"]).normalize()
            yhat = float(r["yhat"])
            curve = summer if pick_curve(day) == "summer" else winter

            if AGG_MODE.lower() == "peak":
                scaled_24h = yhat * curve  # max equals predicted daily peak
            else:
                weights = curve / curve.sum()
                scaled_24h = yhat * weights

            for hr in range(24):
                hourly_rows.append({"datetime": day + pd.Timedelta(hours=hr),
                                    "forecast_mw": float(scaled_24h[hr])})

        hourly_fc = pd.DataFrame(hourly_rows)
        hourly_out = OUTPUT_DIR / "hourly_forecast_next_7d.csv"
        hourly_fc.to_csv(hourly_out, index=False)
        print(f"Saved hourly forecast for next {RECON_DAYS} days:", hourly_out.resolve())
    else:
        print("Skipped hourly reconstruction (no usable curves).")
