const { randomBytes } = require("node:crypto");
const { test, expect } = require("@playwright/test");
const { runCleanup } = require("./helpers");

const apiUrl = "http://127.0.0.1:8765/app/api/monitoring.php";
const apiToken = process.env.BTM_TEST_SIMULATOR_TOKEN || "btm-playwright-local-test-token";

test("monitoring API rejects missing token and persists authenticated synthetic samples", async ({ page, request }) => {
    const unauthorized = await request.get(apiUrl);
    expect(unauthorized.status()).toBe(401);

    const headers = { Authorization: `Bearer ${apiToken}` };
    const equipmentResponse = await request.get(apiUrl, { headers });
    expect(equipmentResponse.status()).toBe(200);
    const equipmentPayload = await equipmentResponse.json();
    expect(equipmentPayload.equipment.length).toBeGreaterThan(0);

    const equipment = equipmentPayload.equipment[0];
    const parameterCode = `E2E_${randomBytes(6).toString("hex").toUpperCase()}`;
    let logId;

    try {
        const created = await request.post(apiUrl, {
            headers,
            data: {
                equipment_id: equipment.id,
                parameter_code: parameterCode,
                parameter_value: 12.345,
                unit: "demo units",
                simulation_status: "Normal",
            },
        });
        expect(created.status()).toBe(201);
        logId = (await created.json()).id;

        await page.goto("monitoring.php");
        await expect(page.locator(".management-table").last()).toContainText(parameterCode);
        await expect(page.locator(".management-table").last()).toContainText("12.345 demo units");
    } finally {
        if (logId) {
            runCleanup("cleanup-monitoring-log.php", String(logId), parameterCode);
        }
    }
});
