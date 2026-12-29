"""Send synthetic monitoring samples to the local BioTech Monitor API."""

import json
import os
import random
import time
import urllib.error
import urllib.request


API_URL = os.environ.get(
    "BTM_MONITORING_API_URL",
    "http://localhost/BioTechMonitor/app/api/monitoring.php",
)
API_TOKEN = os.environ.get("BTM_SIMULATOR_TOKEN", "")
INTERVAL_SECONDS = int(os.environ.get("BTM_SIMULATOR_INTERVAL", "30"))


def api_request(method, payload=None):
    """Make one authenticated request to the monitoring API."""
    data = None if payload is None else json.dumps(payload).encode("utf-8")
    headers = {"Authorization": f"Bearer {API_TOKEN}"}
    if data is not None:
        headers["Content-Type"] = "application/json"

    request = urllib.request.Request(API_URL, data=data, headers=headers, method=method)
    with urllib.request.urlopen(request, timeout=10) as response:
        return json.loads(response.read().decode("utf-8"))


def generate_sample(equipment_id):
    """Generate fictional data without applying clinical thresholds."""
    return {
        "equipment_id": equipment_id,
        "parameter_code": "SIMULATED_INDEX",
        "parameter_value": round(random.uniform(0, 100), 3),
        "unit": "demo units",
        "simulation_status": random.choice(["Normal", "Warning", "Anomaly"]),
    }


def main():
    if not API_TOKEN:
        raise SystemExit("Set BTM_SIMULATOR_TOKEN before running the simulator.")
    if INTERVAL_SECONDS < 1:
        raise SystemExit("BTM_SIMULATOR_INTERVAL must be at least 1 second.")

    print("BioTech Monitor synthetic simulator started; press Ctrl+C to stop.")
    try:
        while True:
            equipment = api_request("GET").get("equipment", [])
            for device in equipment:
                result = api_request("POST", generate_sample(device["id"]))
                print(f"Recorded synthetic sample for {device['asset_code']} (log {result['id']}).")
            time.sleep(INTERVAL_SECONDS)
    except KeyboardInterrupt:
        print("\nSimulator stopped.")


if __name__ == "__main__":
    main()
