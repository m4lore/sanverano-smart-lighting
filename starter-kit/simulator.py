#!/usr/bin/env python3
"""
Field simulator - public street lighting plant of the town of Sanverano.

Three lots, three vendors, three protocols:
  Lot A  "Lumina P2P"     640 lamp points -> MQTT / JSON, point-to-point, with ack
  Lot B  "NemaCtrl"       310 lamp points -> polled REST cloud, async commands
  Lot C  "CP-3000"      1,480 lamp points -> MQTT / CSV, cabinet level only, fire & forget

Subcommands
-----------
  plant     regenerate assets/plant.csv (deterministic asset inventory)
  backfill  generate the NDJSON history (for the data analysis part)
  serve     publish realtime MQTT traffic + expose the vendor B mock API

Everything is deterministic: fixed seed, identical data for every candidate.
"""

from __future__ import annotations

import argparse
import csv
import gzip
import json
import math
import os
import random
import sys
import threading
import time
import zlib
from dataclasses import dataclass, field
from datetime import datetime, timedelta, timezone, tzinfo
from pathlib import Path
from zoneinfo import ZoneInfo, ZoneInfoNotFoundError

# --------------------------------------------------------------------------- #
# Plant constants
# --------------------------------------------------------------------------- #

SEED = 20260804
SITE_ID = "sanverano"
SITE_LAT = 45.4102
SITE_LNG = 9.1284
UTC = timezone.utc


class EuropeRome(tzinfo):
    """Europe/Rome without the system tz database.

    Windows ships no tz database, so zoneinfo needs the `tzdata` package. This
    fallback keeps the simulator dependency-free by hard-coding the EU rule:
    UTC+1, switching to UTC+2 between the last Sunday of March and the last
    Sunday of October, both at 01:00 UTC. That rule has held since 1996 and
    covers every date this simulator generates.

    Only UTC -> local conversion is exact (that is all the simulator does).
    Offsets asked for a local naive time may be wrong inside the two-hour
    window around a transition.
    """

    _STD = timedelta(hours=1)
    _DST = timedelta(hours=2)

    @staticmethod
    def _transition(year: int, month: int) -> datetime:
        """Last Sunday of the month at 01:00 UTC."""
        first_next = datetime(year + (month == 12), (month % 12) + 1, 1, tzinfo=UTC)
        day = first_next - timedelta(days=1)
        while day.weekday() != 6:  # 6 = Sunday
            day -= timedelta(days=1)
        return day.replace(hour=1, minute=0, second=0, microsecond=0)

    @classmethod
    def _is_dst(cls, utc_dt: datetime) -> bool:
        return cls._transition(utc_dt.year, 3) <= utc_dt < cls._transition(utc_dt.year, 10)

    def fromutc(self, dt: datetime) -> datetime:
        as_utc = dt.replace(tzinfo=UTC)
        offset = self._DST if self._is_dst(as_utc) else self._STD
        return (as_utc + offset).replace(tzinfo=self)

    def utcoffset(self, dt: datetime | None) -> timedelta:
        if dt is None:
            return self._STD
        return self._DST if self._is_dst(dt.replace(tzinfo=UTC)) else self._STD

    def dst(self, dt: datetime | None) -> timedelta:
        if dt is None:
            return timedelta(0)
        return timedelta(hours=1) if self._is_dst(dt.replace(tzinfo=UTC)) else timedelta(0)

    def tzname(self, dt: datetime | None) -> str:
        if dt is None:
            return "CET"
        return "CEST" if self._is_dst(dt.replace(tzinfo=UTC)) else "CET"


def _site_timezone() -> tzinfo:
    """Europe/Rome from the system tz database, or the built-in fallback."""
    try:
        return ZoneInfo("Europe/Rome")
    except (ZoneInfoNotFoundError, ImportError):
        print("tzdata not installed: using the built-in Europe/Rome fallback.",
              file=sys.stderr)
        return EuropeRome()


SITE_TZ = _site_timezone()

# The history window ends here (fixed, so the data never changes).
HISTORY_END = datetime(2026, 8, 1, 0, 0, 0, tzinfo=UTC)

ASSETS = Path(__file__).parent / "assets"

# Switch-on 15 min before sunset, switch-off 15 min after sunrise.
ON_OFFSET_MIN = -15
OFF_OFFSET_MIN = 15

# Standard dimming profile (local hour -> level %)
DIM_PROFILE = [(0, 70), (5, 100), (23, 70)]

# Lot C cabinets fitted with a central regulator. The others cannot dim.
LOT_C_DIMMABLE = {"0042", "0043", "0044", "0045", "0046"}

# ---- Injected anomalies (answers live in the internal grading grid) -------- #
ANOM_OVERCONSUMPTION_CABINET = "0043"   # dimming profile never applied
ANOM_LEAKAGE_CABINET = "0047"           # progressive leakage, +3%/day
ANOM_PHASE_LOSS_CABINET = "0044"        # PF3 from day 8, phase L3 dead
ANOM_COUNTER_RESET_CABINET = "0051"     # energy counter zeroed on day 22
ANOM_SILENT_NODE = "LUM-00B7C2"         # silent for 6h on the night of day 19
ANOM_DEGRADING_NODES = 5                # lot A points with a degrading driver
ANOM_COMM_LOSS_DEVICES = 12             # lot B devices dropping out at random
CLOCK_DRIFTS = {"0045": -238, "0048": 121, "0052": 205}  # clock drift, in seconds
DUPLICATE_RATE = 0.004                  # ~0.4% duplicate messages


def stable_hash(*parts: object) -> int:
    """Process-independent hash.

    Python randomizes hash() of strings per process, which would make the
    generated data differ between runs. CRC32 keeps it reproducible.
    """
    return zlib.crc32("|".join(str(x) for x in parts).encode("utf-8"))


LAMP_TYPES_A = ["LED"]
LAMP_TYPES_B = ["LED"]
LAMP_TYPES_C = ["SAP", "SAP", "SAP", "MH", "LED"]

STREET_NAMES = [
    "Via Roma Nord", "Via Roma Sud", "Viale Stazione", "Corso Italia",
    "Via Manzoni", "Via Garibaldi", "Piazza del Mercato", "Via Leopardi",
    "Via dei Tigli", "Circonvallazione Est", "Via Industria", "Via Cavour",
    "Viale dei Platani", "Via Verdi", "Via San Rocco", "Via Sanverano Alta",
    "Parco Nord", "Via Molino", "Via Boschetto",
]


# --------------------------------------------------------------------------- #
# Sunrise / sunset (Almanac algorithm, accurate to about one minute)
# --------------------------------------------------------------------------- #

def _solar_event(day: datetime, lat: float, lng: float, rising: bool) -> datetime | None:
    zenith = 90.833
    n = day.timetuple().tm_yday
    lng_hour = lng / 15.0
    t = n + ((6.0 if rising else 18.0) - lng_hour) / 24.0

    m = 0.9856 * t - 3.289
    l = m + 1.916 * math.sin(math.radians(m)) + 0.020 * math.sin(math.radians(2 * m)) + 282.634
    l %= 360.0

    ra = math.degrees(math.atan(0.91764 * math.tan(math.radians(l)))) % 360.0
    ra += (math.floor(l / 90.0) * 90.0) - (math.floor(ra / 90.0) * 90.0)
    ra /= 15.0

    sin_dec = 0.39782 * math.sin(math.radians(l))
    cos_dec = math.cos(math.asin(sin_dec))

    cos_h = (math.cos(math.radians(zenith)) - sin_dec * math.sin(math.radians(lat))) / (
        cos_dec * math.cos(math.radians(lat))
    )
    if cos_h > 1 or cos_h < -1:
        return None  # sun never rises/sets: cannot happen at this latitude

    h = math.degrees(math.acos(cos_h))
    h = (360.0 - h) if rising else h
    h /= 15.0

    local_mean = h + ra - 0.06571 * t - 6.622
    ut = (local_mean - lng_hour) % 24.0
    return day.replace(hour=0, minute=0, second=0, microsecond=0, tzinfo=UTC) + timedelta(hours=ut)


_solar_cache: dict[str, tuple[datetime, datetime]] = {}


def solar_events(day_utc: datetime) -> tuple[datetime, datetime]:
    """(sunrise, sunset) in UTC for the given day."""
    key = day_utc.strftime("%Y-%m-%d")
    if key not in _solar_cache:
        base = day_utc.replace(hour=12, minute=0, second=0, microsecond=0)
        rise = _solar_event(base, SITE_LAT, SITE_LNG, True)
        sset = _solar_event(base, SITE_LAT, SITE_LNG, False)
        _solar_cache[key] = (rise, sset)
    return _solar_cache[key]


def lighting_window(ts: datetime) -> tuple[bool, int]:
    """Is the plant lit at this instant, and at which nominal dimming level?"""
    today = ts.astimezone(UTC).replace(hour=0, minute=0, second=0, microsecond=0)
    rise_t, set_t = solar_events(today)
    on_t = set_t + timedelta(minutes=ON_OFFSET_MIN)
    off_t = rise_t + timedelta(minutes=OFF_OFFSET_MIN)

    is_on = ts >= on_t or ts <= off_t
    if not is_on:
        return False, 0

    hour_local = ts.astimezone(SITE_TZ).hour
    level = DIM_PROFILE[0][1]
    for start_hour, lvl in DIM_PROFILE:
        if hour_local >= start_hour:
            level = lvl
    return True, level


# --------------------------------------------------------------------------- #
# Asset inventory
# --------------------------------------------------------------------------- #

@dataclass
class Point:
    lot: str
    cabinet_code: str
    cabinet_name: str
    line: str
    point_code: str
    device_id: str
    rated_power_w: int
    lamp_type: str
    lat: float
    lng: float
    pole_id: str


@dataclass
class Cabinet:
    lot: str
    code: str
    name: str
    points: list[Point] = field(default_factory=list)
    clock_drift_s: int = 0


@dataclass
class Plant:
    points: list[Point]
    cabinets: dict[str, Cabinet]

    def points_of_lot(self, lot: str) -> list[Point]:
        return [p for p in self.points if p.lot == lot]


def build_plant() -> Plant:
    rnd = random.Random(SEED)
    points: list[Point] = []
    cabinets: dict[str, Cabinet] = {}
    street_iter = iter(STREET_NAMES * 3)
    point_seq = 0

    layout = [
        ("A", [f"Q-A0{i}" for i in range(1, 5)], 640, [48, 56, 72], LAMP_TYPES_A),
        ("B", [f"Q-B0{i}" for i in range(1, 4)], 310, [56, 72, 90], LAMP_TYPES_B),
        ("C", [f"{i:04d}" for i in range(42, 53)], 1480, [100, 150, 250], LAMP_TYPES_C),
    ]

    for lot, codes, total, powers, lamp_types in layout:
        per_cabinet = total // len(codes)
        remainder = total - per_cabinet * len(codes)
        for idx, code in enumerate(codes):
            name = next(street_iter)
            cab = Cabinet(lot=lot, code=code, name=name)
            cabinets[code] = cab
            count = per_cabinet + (1 if idx < remainder else 0)
            base_lat = SITE_LAT + rnd.uniform(-0.02, 0.02)
            base_lng = SITE_LNG + rnd.uniform(-0.03, 0.03)
            for j in range(count):
                point_seq += 1
                line = f"L{(j % 3) + 1}"
                point_code = f"PL-{point_seq:06d}"
                if lot == "A":
                    device_id = f"LUM-{point_seq:06X}"
                elif lot == "B":
                    device_id = f"NC-{1000 + point_seq}"
                else:
                    device_id = ""  # lot C has no per-point device
                p = Point(
                    lot=lot,
                    cabinet_code=code,
                    cabinet_name=name,
                    line=line,
                    point_code=point_code,
                    device_id=device_id,
                    rated_power_w=rnd.choice(powers),
                    lamp_type=rnd.choice(lamp_types),
                    lat=round(base_lat + j * 0.00012, 5),
                    lng=round(base_lng + rnd.uniform(-0.0004, 0.0004), 5),
                    pole_id=f"P-{point_seq:06d}",
                )
                points.append(p)
                cab.points.append(p)

    # the "silent" node must exist under that exact id
    lot_a = [p for p in points if p.lot == "A"]
    lot_a[137].device_id = ANOM_SILENT_NODE

    # clock drift on a few CP-3000 controllers
    for code, drift in CLOCK_DRIFTS.items():
        if code in cabinets:
            cabinets[code].clock_drift_s = drift

    return Plant(points=points, cabinets=cabinets)


def write_plant_csv(plant: Plant, path: Path) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    with path.open("w", newline="", encoding="utf-8") as fh:
        w = csv.writer(fh)
        w.writerow([
            "lot", "cabinet_code", "cabinet_name", "line", "point_code", "device_id",
            "rated_power_w", "lamp_type", "lat", "lng", "pole_id",
        ])
        for p in plant.points:
            w.writerow([
                p.lot, p.cabinet_code, p.cabinet_name, p.line, p.point_code, p.device_id,
                p.rated_power_w, p.lamp_type, p.lat, p.lng, p.pole_id,
            ])


# --------------------------------------------------------------------------- #
# Physical model of the field
# --------------------------------------------------------------------------- #

class FieldModel:
    """Computes the state of the plant at a given instant, anomalies included."""

    def __init__(self, plant: Plant):
        self.plant = plant
        rnd = random.Random(SEED + 1)

        lot_a = plant.points_of_lot("A")
        self.degrading = {
            p.device_id: rnd.uniform(0.08, 0.15)
            for p in rnd.sample(lot_a, ANOM_DEGRADING_NODES)
        }
        lot_b = plant.points_of_lot("B")
        self.comm_loss = {p.device_id for p in rnd.sample(lot_b, ANOM_COMM_LOSS_DEVICES)}

        # "natural" per-cabinet deviation: no real plant matches its nameplate exactly
        self.cabinet_bias = {
            code: rnd.uniform(-0.03, 0.04) for code in plant.cabinets
        }
        # reproducible per-device noise
        self.jitter_seed = {
            p.device_id or p.point_code: rnd.random() for p in plant.points
        }
        # Counters are cumulative "since installation": they start high, not at
        # zero. This also makes the counter reset clearly visible.
        self.energy: dict[str, float] = {}
        for p in plant.points:
            burn_hours = rnd.uniform(9000, 15000)
            if p.lot == "A":
                self.energy[f"A:{p.device_id}"] = p.rated_power_w * burn_hours * 0.72
            elif p.lot == "B":
                self.energy[f"B:{p.device_id}"] = p.rated_power_w * burn_hours * 0.75
        for code, cab in plant.cabinets.items():
            if cab.lot != "C":
                continue
            installed = sum(p.rated_power_w for p in cab.points)
            self.energy[f"C:{code}"] = installed * rnd.uniform(11000, 16000) * 1.09

    # -- time helpers ------------------------------------------------------- #

    def day_index(self, ts: datetime, start: datetime) -> int:
        return (ts - start).days

    # -- power per lamp point ---------------------------------------------- #

    def point_power(self, p: Point, ts: datetime, start: datetime) -> float:
        on, level = lighting_window(ts)
        if not on:
            return 0.0

        day = self.day_index(ts, start)

        # anomaly: dimming profile never applied
        if p.cabinet_code == ANOM_OVERCONSUMPTION_CABINET:
            level = 100
        # lot C cabinets without a regulator cannot dim
        if p.lot == "C" and p.cabinet_code not in LOT_C_DIMMABLE:
            level = 100
        # anomaly: phase L3 lost -> those points stay dark
        if p.cabinet_code == ANOM_PHASE_LOSS_CABINET and p.line == "L3" and day >= 8:
            return 0.0

        # dimming curve: non-linear, driver losses included
        frac = 0.12 + 0.88 * (level / 100.0)
        power = p.rated_power_w * frac
        if p.lamp_type in ("SAP", "MH"):
            power *= 1.09  # magnetic ballast

        key = p.device_id or p.point_code
        jitter = self.jitter_seed.get(key, 0.5)
        power *= 1.0 + (jitter - 0.5) * 0.03
        power *= 1.0 + self.cabinet_bias.get(p.cabinet_code, 0.0)

        # anomaly (part 2): residual overconsumption
        if p.cabinet_code == ANOM_OVERCONSUMPTION_CABINET:
            power *= 1.06
        # anomaly: progressive leakage
        if p.cabinet_code == ANOM_LEAKAGE_CABINET:
            power *= 1.0 + 0.03 * max(0, day - 2)
        # anomaly: driver degradation over the last 12 days
        drop = self.degrading.get(p.device_id)
        if drop is not None:
            total_days = (HISTORY_END - start).days or 30
            if day >= total_days - 12:
                ramp = (day - (total_days - 12)) / 12.0
                power *= 1.0 - drop * ramp

        return round(power, 2)

    def is_silent(self, device_id: str, ts: datetime, start: datetime) -> bool:
        """Anomaly: node silent for 6 hours on the night of day 19."""
        if device_id != ANOM_SILENT_NODE:
            return False
        day = self.day_index(ts, start)
        hour = ts.astimezone(SITE_TZ).hour
        return (day == 19 and hour >= 22) or (day == 20 and hour < 4)

    def is_comm_loss(self, device_id: str, ts: datetime) -> bool:
        """Anomaly: intermittent communication loss on lot B."""
        if device_id not in self.comm_loss:
            return False
        bucket = int(ts.timestamp() // 3600)
        return (stable_hash(device_id, bucket) % 5) == 0

    def counter_reset_at(self, cabinet_code: str, ts: datetime, start: datetime) -> bool:
        """Anomaly: energy counter reset (controller replaced)."""
        if cabinet_code != ANOM_COUNTER_RESET_CABINET:
            return False
        return self.day_index(ts, start) >= 22

    # -- cumulative counters ----------------------------------------------- #

    def accumulate(self, key: str, watts: float, seconds: float) -> float:
        wh = watts * seconds / 3600.0
        self.energy[key] = self.energy.get(key, 0.0) + wh
        return self.energy[key]

    def reset_counter(self, key: str) -> None:
        self.energy[key] = 0.0


# --------------------------------------------------------------------------- #
# Payload encoding for the three vendors
# --------------------------------------------------------------------------- #

def payload_lot_a(p: Point, ts: datetime, power: float, energy_wh: float,
                  level: int, seq: int, lamp_state: str, errors: list[str]) -> dict:
    voltage = round(230.0 + math.sin(ts.timestamp() / 900.0) * 2.4, 1)
    pf = 0.96 if power > 0 else 0.0
    current = round(power / (voltage * pf), 3) if power > 0 else 0.0
    return {
        "ts": ts.astimezone(UTC).strftime("%Y-%m-%dT%H:%M:%SZ"),
        "node": p.device_id,
        "seq": seq,
        "meas": {
            "v": voltage,
            "i": current,
            "p": round(power, 1),
            "pf": pf,
            "e_wh": int(energy_wh),
            "dim": level,
            "t_int": round(28.0 + power * 0.22, 1),
        },
        "st": {
            "relay": "ON" if power > 0 else "OFF",
            "lamp": lamp_state,
            "err": errors,
        },
    }


def payload_lot_c(cab: Cabinet, ts: datetime, phases: dict[str, tuple[float, float, float]],
                  energy_kwh: int, digital_in: int, alarms: list[str]) -> str:
    # timestamp is local time, with no timezone marker, plus any clock drift
    local = (ts + timedelta(seconds=cab.clock_drift_s)).astimezone(SITE_TZ)
    parts = [
        "CP3000",
        cab.code,
        local.strftime("%Y%m%d%H%M%S"),
    ]
    for line in ("L1", "L2", "L3"):
        v, a, w = phases.get(line, (0.0, 0.0, 0.0))
        parts.append(f"{line}:{v:.1f},{a:.2f},{w:.1f}")
    parts.append(f"EN:{energy_kwh}")
    parts.append(f"DI:{digital_in}")
    parts.append("AL:" + ",".join(alarms))
    return ";".join(parts)


def lot_c_snapshot(model: FieldModel, cab: Cabinet, ts: datetime, start: datetime,
                   interval_s: float) -> tuple[str, dict]:
    """Builds telemetry and the CSV payload for one lot C cabinet."""
    day = model.day_index(ts, start)
    phases: dict[str, tuple[float, float, float]] = {}
    total_w = 0.0

    for line in ("L1", "L2", "L3"):
        line_points = [p for p in cab.points if p.line == line]
        watts = sum(model.point_power(p, ts, start) for p in line_points)
        if watts <= 0:
            phases[line] = (0.0, 0.0, 0.0)
            continue
        voltage = 230.0 + math.sin((ts.timestamp() + stable_hash(line) % 600) / 1200.0) * 2.0
        current = watts / (voltage * 0.92)
        phases[line] = (voltage, current, watts)
        total_w += watts

    # dead phase: voltage reads zero
    alarms: list[str] = []
    if cab.code == ANOM_PHASE_LOSS_CABINET and day >= 8:
        phases["L3"] = (0.0, 0.0, 0.0)
        alarms.append("PF3")

    key = f"C:{cab.code}"
    if model.counter_reset_at(cab.code, ts, start) and model.energy.get(key + ":reset") is None:
        model.reset_counter(key)
        model.energy[key + ":reset"] = 1.0
    energy_wh = model.accumulate(key, total_w, interval_s)

    # cabinet door occasionally left open (maintenance)
    digital_in = 0
    if (stable_hash(cab.code, day) % 37) == 0 and 9 <= ts.astimezone(SITE_TZ).hour <= 12:
        digital_in |= 1
        alarms.append("DOOR")

    csv_payload = payload_lot_c(cab, ts, phases, int(energy_wh / 1000.0), digital_in, alarms)
    meta = {"total_w": round(total_w, 1), "alarms": alarms}
    return csv_payload, meta


# --------------------------------------------------------------------------- #
# backfill
# --------------------------------------------------------------------------- #

def cmd_backfill(args: argparse.Namespace) -> None:
    plant = build_plant()
    model = FieldModel(plant)
    rnd = random.Random(SEED + 7)

    end = HISTORY_END
    start = end - timedelta(days=args.days)
    step_a = timedelta(minutes=args.resolution)
    step_c = timedelta(minutes=5)

    out_path = Path(args.out)
    out_path.parent.mkdir(parents=True, exist_ok=True)
    opener = gzip.open if out_path.suffix == ".gz" else open

    lot_a = plant.points_of_lot("A")
    lot_b = plant.points_of_lot("B")
    cabinets_c = [c for c in plant.cabinets.values() if c.lot == "C"]
    seq = {p.device_id: 0 for p in lot_a}
    written = 0

    print(f"History from {start:%Y-%m-%d} to {end:%Y-%m-%d} -> {out_path}", file=sys.stderr)

    with opener(out_path, "wt", encoding="utf-8") as fh:  # type: ignore[operator]

        def emit(record: dict) -> None:
            nonlocal written
            line = json.dumps(record, separators=(",", ":"))
            fh.write(line + "\n")
            written += 1
            if rnd.random() < DUPLICATE_RATE:  # duplicates: MQTT QoS 1
                fh.write(line + "\n")
                written += 1

        # ---- lots A and B: only while the plant is lit -------------------- #
        ts = start
        while ts < end:
            on, level = lighting_window(ts)
            if on:
                for p in lot_a:
                    if model.is_silent(p.device_id, ts, start):
                        continue
                    power = model.point_power(p, ts, start)
                    energy = model.accumulate(f"A:{p.device_id}", power, step_a.total_seconds())
                    seq[p.device_id] += 1
                    lamp = "OK"
                    errors: list[str] = []
                    if power == 0 and on:
                        lamp, errors = "FAIL", ["DRIVER_FAULT"]
                    emit({
                        "lot": "A",
                        "transport": "mqtt",
                        "topic": f"lumina/v2/{SITE_ID}/{p.device_id}/telemetry",
                        "received_at": ts.astimezone(UTC).isoformat().replace("+00:00", "Z"),
                        "payload": payload_lot_a(p, ts, power, energy, level,
                                                 seq[p.device_id], lamp, errors),
                    })

                for p in lot_b:
                    if model.is_comm_loss(p.device_id, ts):
                        continue
                    power = model.point_power(p, ts, start)
                    energy = model.accumulate(f"B:{p.device_id}", power, step_a.total_seconds())
                    emit({
                        "lot": "B",
                        "transport": "rest",
                        "endpoint": "/api/v1/measurements",
                        "received_at": ts.astimezone(UTC).isoformat().replace("+00:00", "Z"),
                        "payload": {
                            "device_id": p.device_id,
                            # epoch ms, timezone undeclared by the vendor
                            "t": int(ts.timestamp() * 1000),
                            "power_kw": f"{power / 1000.0:.4f}",
                            "voltage": f"{230.4:.1f}",
                            "energy_total_kwh": f"{energy / 1000.0:.2f}",
                            "dim_pct": level,
                            "status": "RUN" if power > 0 else "OFF",
                            "faults": "",
                        },
                    })
            ts += step_a

        # ---- lot C: every 5 minutes, day and night ----------------------- #
        ts = start
        while ts < end:
            for cab in cabinets_c:
                csv_payload, _ = lot_c_snapshot(model, cab, ts, start, step_c.total_seconds())
                emit({
                    "lot": "C",
                    "transport": "mqtt",
                    "topic": f"cp3000/{cab.code}/data",
                    "received_at": ts.astimezone(UTC).isoformat().replace("+00:00", "Z"),
                    "payload": csv_payload,
                })
            ts += step_c

    size_mb = out_path.stat().st_size / (1024 * 1024)
    print(f"Wrote {written:,} records ({size_mb:.1f} MB).", file=sys.stderr)
    print("Records are NOT sorted by timestamp: lots A/B first, then lot C.",
          file=sys.stderr)


# --------------------------------------------------------------------------- #
# serve: MQTT realtime + mock API vendor B
# --------------------------------------------------------------------------- #

class MqttPublisher(threading.Thread):
    daemon = True

    def __init__(self, plant: Plant, model: FieldModel, host: str, port: int, speed: float):
        super().__init__(name="mqtt-publisher")
        self.plant = plant
        self.model = model
        self.host = host
        self.port = port
        self.speed = speed
        self.client = None

    def run(self) -> None:
        import paho.mqtt.client as mqtt

        self.client = mqtt.Client(client_id="field-simulator")
        self.client.on_message = self._on_command
        for attempt in range(30):
            try:
                self.client.connect(self.host, self.port, keepalive=60)
                break
            except OSError:
                print(f"broker unreachable, retrying ({attempt + 1}/30)...", file=sys.stderr)
                time.sleep(2)
        else:
            print("could not connect to the MQTT broker", file=sys.stderr)
            return

        self.client.subscribe(f"lumina/v2/{SITE_ID}/+/cmd")
        self.client.subscribe("cp3000/+/cmd")
        self.client.loop_start()
        print(f"simulator connected to mqtt://{self.host}:{self.port}", file=sys.stderr)

        lot_a = self.plant.points_of_lot("A")
        cabinets_c = [c for c in self.plant.cabinets.values() if c.lot == "C"]
        seq = {p.device_id: 0 for p in lot_a}
        rnd = random.Random(SEED + 11)
        start = HISTORY_END - timedelta(days=30)
        tick = 0

        while True:
            now = datetime.now(UTC)
            on, level = lighting_window(now)

            # lot A: every 60 s
            for p in lot_a:
                if self.model.is_silent(p.device_id, now, start):
                    continue
                power = self.model.point_power(p, now, start)
                energy = self.model.accumulate(f"A:{p.device_id}", power, 60.0)
                seq[p.device_id] += 1
                payload = payload_lot_a(
                    p, now, power, energy, level if on else 0,
                    seq[p.device_id], "OK" if (power > 0 or not on) else "FAIL",
                    [] if (power > 0 or not on) else ["DRIVER_FAULT"],
                )
                msg = json.dumps(payload, separators=(",", ":"))
                topic = f"lumina/v2/{SITE_ID}/{p.device_id}/telemetry"
                self.client.publish(topic, msg, qos=1)
                if rnd.random() < DUPLICATE_RATE:
                    self.client.publish(topic, msg, qos=1)

            # lot C: every 5 minutes
            if tick % 5 == 0:
                for cab in cabinets_c:
                    csv_payload, _ = lot_c_snapshot(self.model, cab, now, start, 300.0)
                    self.client.publish(f"cp3000/{cab.code}/data", csv_payload, qos=1)

            tick += 1
            time.sleep(60.0 / self.speed)

    # -- inbound commands --------------------------------------------------- #

    def _on_command(self, client, userdata, msg) -> None:  # noqa: ANN001
        topic = msg.topic
        body = msg.payload.decode("utf-8", errors="replace")
        print(f"[cmd] {topic} <- {body}", file=sys.stderr)

        if topic.startswith("lumina/"):
            # lot A answers with an ack... most of the time
            try:
                cmd = json.loads(body)
            except json.JSONDecodeError:
                return
            node = topic.split("/")[3]
            if random.random() < 0.06:
                return  # ack lost: the candidate has to handle the timeout
            ack = {
                "id": cmd.get("id"),
                "res": "ok" if random.random() > 0.05 else "err",
                "code": 0 if random.random() > 0.05 else 1,
                "ts": datetime.now(UTC).strftime("%Y-%m-%dT%H:%M:%SZ"),
            }
            time.sleep(random.uniform(0.4, 3.0))
            client.publish(f"lumina/v2/{SITE_ID}/{node}/ack",
                           json.dumps(ack, separators=(",", ":")), qos=1)
        # lot C never answers: fire & forget by design


def build_vendor_b_app(plant: Plant, model: FieldModel):
    """Vendor B mock REST API, rough edges included."""
    from fastapi import FastAPI, HTTPException, Query, Request
    from fastapi.responses import JSONResponse

    CLIENT_ID = "sanverano-ops"
    CLIENT_SECRET = "nc_5f8ba1d0c4"
    TOKEN_TTL = 300

    app = FastAPI(title="NemaCtrl Cloud (mock)", version="1.0")
    tokens: dict[str, float] = {}
    jobs: dict[str, dict] = {}
    last_call: dict[str, float] = {}
    lot_b = plant.points_of_lot("B")
    by_id = {p.device_id: p for p in lot_b}
    start = HISTORY_END - timedelta(days=30)

    def check_auth(request: Request) -> None:
        header = request.headers.get("authorization", "")
        token = header[7:] if header.lower().startswith("bearer ") else ""
        expiry = tokens.get(token)
        if not expiry or expiry < time.time():
            raise HTTPException(status_code=401, detail="token missing or expired")

    def check_rate_limit(request: Request) -> None:
        client = request.client.host if request.client else "unknown"
        now = time.time()
        if now - last_call.get(client, 0.0) < 1.0:
            raise HTTPException(status_code=429, detail="rate limit exceeded",
                                headers={"Retry-After": "1"})
        last_call[client] = now

    @app.post("/api/v1/auth/token")
    async def issue_token(body: dict) -> dict:
        if body.get("client_id") != CLIENT_ID or body.get("client_secret") != CLIENT_SECRET:
            raise HTTPException(status_code=401, detail="invalid credentials")
        token = f"nct_{random.getrandbits(64):016x}"
        tokens[token] = time.time() + TOKEN_TTL
        return {"access_token": token, "expires_in": TOKEN_TTL}

    @app.get("/api/v1/devices")
    async def list_devices(request: Request, page: int = 1, per_page: int = 50) -> dict:
        check_auth(request)
        check_rate_limit(request)
        per_page = min(per_page, 50)
        chunk = lot_b[(page - 1) * per_page: page * per_page]
        return {
            "data": [
                {
                    "device_id": p.device_id,
                    "cabinet_ref": p.cabinet_code,
                    "rated_power_w": p.rated_power_w,
                    "lat": f"{p.lat:.5f}",
                    "lng": f"{p.lng:.5f}",
                    "installed_at": "2021-06-14",
                }
                for p in chunk
            ],
            "meta": {"page": page, "per_page": per_page, "total": len(lot_b)},
        }

    @app.get("/api/v1/measurements")
    async def measurements(
        request: Request,
        device_ids: str = Query(...),
        from_: int = Query(..., alias="from"),
        to: int = Query(...),
    ) -> dict:
        check_auth(request)
        check_rate_limit(request)
        ids = [i.strip() for i in device_ids.split(",") if i.strip()]
        if len(ids) > 50:
            raise HTTPException(status_code=400, detail="max 50 device_ids per request")
        t_from = datetime.fromtimestamp(from_ / 1000.0, UTC)
        t_to = datetime.fromtimestamp(to / 1000.0, UTC)
        if t_to - t_from > timedelta(hours=6):
            raise HTTPException(status_code=400, detail="max window is 6 hours")

        rows = []
        for device_id in ids:
            p = by_id.get(device_id)
            if p is None:
                continue
            ts = t_from.replace(second=0, microsecond=0)
            while ts <= t_to:
                if not model.is_comm_loss(device_id, ts):
                    power = model.point_power(p, ts, start)
                    _, level = lighting_window(ts)
                    energy = model.energy.get(f"B:{device_id}", 0.0)
                    rows.append({
                        "device_id": device_id,
                        "t": int(ts.timestamp() * 1000),
                        "power_kw": f"{power / 1000.0:.4f}",
                        "voltage": "230.4",
                        "energy_total_kwh": f"{energy / 1000.0:.2f}",
                        "dim_pct": level,
                        "status": "RUN" if power > 0 else "OFF",
                        "faults": "",
                    })
                ts += timedelta(minutes=15)
        return {"data": rows}

    @app.post("/api/v1/devices/{device_id}/commands", status_code=202)
    async def create_command(device_id: str, body: dict, request: Request) -> dict:
        check_auth(request)
        check_rate_limit(request)
        if device_id not in by_id:
            raise HTTPException(status_code=404, detail="unknown device")
        job_id = f"job_{random.getrandbits(24):06x}"
        jobs[job_id] = {
            "job_id": job_id,
            "device_id": device_id,
            "action": body.get("action"),
            "ready_at": time.time() + random.uniform(2, 20),
            "will_fail": random.random() < 0.12,
        }
        return {"job_id": job_id}

    @app.get("/api/v1/jobs/{job_id}")
    async def get_job(job_id: str, request: Request) -> JSONResponse:
        check_auth(request)
        check_rate_limit(request)
        job = jobs.get(job_id)
        if job is None:
            raise HTTPException(status_code=404, detail="unknown job")
        if time.time() < job["ready_at"]:
            state, error = "PENDING", None
        elif job["will_fail"]:
            state, error = "ERROR", None  # the vendor never explains why
        else:
            state, error = "DONE", None
        return JSONResponse({
            "job_id": job_id,
            "state": state,
            "error": error,
            "updated_at": int(time.time() * 1000),
        })

    return app


def cmd_serve(args: argparse.Namespace) -> None:
    plant = build_plant()
    model = FieldModel(plant)

    publisher = MqttPublisher(plant, model, args.mqtt_host, args.mqtt_port, args.speed)
    publisher.start()

    import uvicorn
    app = build_vendor_b_app(plant, model)
    print(f"vendor B mock API on http://0.0.0.0:{args.api_port}/api/v1", file=sys.stderr)
    uvicorn.run(app, host="0.0.0.0", port=args.api_port, log_level="warning")


# --------------------------------------------------------------------------- #

def cmd_plant(args: argparse.Namespace) -> None:
    plant = build_plant()
    path = Path(args.out)
    write_plant_csv(plant, path)
    by_lot: dict[str, int] = {}
    for p in plant.points:
        by_lot[p.lot] = by_lot.get(p.lot, 0) + 1
    print(f"Asset inventory written to {path}", file=sys.stderr)
    for lot in sorted(by_lot):
        cabs = sum(1 for c in plant.cabinets.values() if c.lot == lot)
        print(f"  lot {lot}: {by_lot[lot]:>5} lamp points, {cabs} cabinets", file=sys.stderr)
    print(f"  total : {len(plant.points):>5} lamp points", file=sys.stderr)


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__,
                                     formatter_class=argparse.RawDescriptionHelpFormatter)
    sub = parser.add_subparsers(dest="command", required=True)

    p_plant = sub.add_parser("plant", help="regenerate the plant asset inventory")
    p_plant.add_argument("--out", default=str(ASSETS / "plant.csv"))
    p_plant.set_defaults(func=cmd_plant)

    p_back = sub.add_parser("backfill", help="generate the NDJSON history")
    p_back.add_argument("--days", type=int, default=30)
    p_back.add_argument("--resolution", type=int, default=15,
                        help="minutes between lot A and lot B samples (default 15)")
    p_back.add_argument("--out", default=str(ASSETS / "history.ndjson"),
                        help="use a .gz extension to compress the output")
    p_back.set_defaults(func=cmd_backfill)

    p_serve = sub.add_parser("serve", help="realtime MQTT traffic + vendor B mock API")
    p_serve.add_argument("--mqtt-host", default=os.environ.get("MQTT_HOST", "localhost"))
    p_serve.add_argument("--mqtt-port", type=int, default=int(os.environ.get("MQTT_PORT", 1883)))
    p_serve.add_argument("--api-port", type=int, default=int(os.environ.get("API_PORT", 8081)))
    p_serve.add_argument("--speed", type=float, default=1.0,
                         help="time multiplier (2 = twice as fast)")
    p_serve.set_defaults(func=cmd_serve)

    args = parser.parse_args()
    args.func(args)


if __name__ == "__main__":
    main()
