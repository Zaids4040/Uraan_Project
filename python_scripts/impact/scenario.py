# ------------------------------------------------------
# SECTION 8 — SCENARIO SIMULATOR (for UI sliders)
# ------------------------------------------------------
# Uses: daily_demand (demand_MWh_day), r (solar_cf_day, wind_cf_day), daily (baseline),
#       EMISSION_FACTOR from Step 3 (kg/kWh), OUTPUT_DIR
# Baseline capacities are the ones used to build daily: SOLAR_CAPACITY_MW, WIND_CAPACITY_MW

from dataclasses import dataclass

@dataclass
class ScenarioImpact:
    solar_gw: float
    wind_gw: float
    fy_renewable_share_pct: float
    fy_co2_reduction_pct_vs_baseline: float
    peak_demand_reduction_mw: float
    # Optional: absolute figures
    fy_co2_gross_mt: float
    fy_co2_net_mt: float
    fy_co2_avoided_mt: float

# -------- helpers computed once (baseline) --------
# Baseline (from the run with SOLAR_CAPACITY_MW / WIND_CAPACITY_MW)
_baseline_fy_demand_mwh = daily["demand_MWh_day"].sum()
_baseline_fy_cov_mwh    = daily["covered_MWh_day"].sum()
_baseline_fy_net_mwh    = daily["net_MWh_day"].sum()

# Emissions (kg) → Mt
_baseline_gross_mt  = (_baseline_fy_demand_mwh * 1000.0 * EMISSION_FACTOR) / 1e9
_baseline_net_mt    = (_baseline_fy_net_mwh    * 1000.0 * EMISSION_FACTOR) / 1e9
_baseline_avoided_mt= _baseline_gross_mt - _baseline_net_mt

# Peak (approx): convert daily energy to average MW that day
_peak_idx = daily["demand_MWh_day"].idxmax()
_peak_day = daily.loc[_peak_idx, "date"]
_baseline_peak_avg_mw = daily.loc[_peak_idx, "demand_MWh_day"] / 24.0

def _build_daily_with_capacities(solar_gw: float, wind_gw: float) -> pd.DataFrame:
    """
    Recompute renewable generation & coverage for new capacities
    without reloading anything. CFs are taken from r.
    """
    s_mw = max(solar_gw, 0.0) * 1000.0
    w_mw = max(wind_gw, 0.0) * 1000.0

    gen = pd.DataFrame({
        "date": r["date"],
        "solar_MWh_day": r["solar_cf_day"] * s_mw * 24.0,
        "wind_MWh_day":  r["wind_cf_day"]  * w_mw * 24.0
    })
    gen["re_MWh_day"] = gen["solar_MWh_day"] + gen["wind_MWh_day"]

    df = daily_demand.merge(gen, on="date", how="inner")
    df["covered_MWh_day"]  = np.minimum(df["re_MWh_day"], df["demand_MWh_day"])
    df["net_MWh_day"]      = df["demand_MWh_day"] - df["covered_MWh_day"]
    return df

def simulate_scenario(solar_gw: float = SOLAR_CAPACITY_MW/1000.0,
                      wind_gw:  float = WIND_CAPACITY_MW/1000.0) -> ScenarioImpact:
    df = _build_daily_with_capacities(solar_gw, wind_gw)

    # FY aggregates
    fy_demand_mwh = df["demand_MWh_day"].sum()
    fy_cov_mwh    = df["covered_MWh_day"].sum()
    fy_net_mwh    = df["net_MWh_day"].sum()
    fy_share_pct  = 100.0 * fy_cov_mwh / max(fy_demand_mwh, 1e-6)

    # Emissions with Step-3 factor
    gross_mt  = (fy_demand_mwh * 1000.0 * EMISSION_FACTOR) / 1e9
    net_mt    = (fy_net_mwh    * 1000.0 * EMISSION_FACTOR) / 1e9
    avoided_mt= gross_mt - net_mt

    # CO2 reduction vs baseline (%)
    co2_red_pct = 100.0 * ((_baseline_net_mt - net_mt) / max(_baseline_net_mt, 1e-9))

    # Peak reduction (MW) — approx using avg MW for the highest-demand day
    # Recompute that day's net demand and compare to baseline day’s average MW
    this_peak_row = df.loc[df["date"] == _peak_day].iloc[0]
    this_peak_avg_mw = this_peak_row["net_MWh_day"] / 24.0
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

def save_scenario_csv(impact: ScenarioImpact, path: Path = OUTPUT_DIR / "Scenario_Impact.csv"):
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

# ------- default run (baseline 5.0 / 1.8 GW) -------
default_impact = simulate_scenario()  # uses SOLAR_CAPACITY_MW & WIND_CAPACITY_MW
save_scenario_csv(default_impact)

# Example: if your UI sends new slider values, call like:
# ui_impact = simulate_scenario(solar_gw=6.5, wind_gw=2.2)
# save_scenario_csv(ui_impact)