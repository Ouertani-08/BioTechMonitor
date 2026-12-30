const { test, expect } = require("@playwright/test");

test("analytics report renders and exports aggregate CSV", async ({ page, request }) => {
    await page.goto("reports.php");
    await expect(page).toHaveTitle(/Analytics e report/);
    await expect(page.getByRole("heading", { name: "Analytics e report" })).toBeVisible();
    await expect(page.getByRole("link", { name: "Scarica report CSV" })).toBeVisible();

    const csvResponse = await request.get("reports.php?export=csv");
    expect(csvResponse.status()).toBe(200);
    expect(csvResponse.headers()["content-type"]).toContain("text/csv");
    const csv = await csvResponse.text();
    expect(csv).toContain("Sezione,Voce,Totale");
    expect(csv).toContain("Apparecchiature");
    expect(csv).toContain("Priorità segnalazioni");
});
