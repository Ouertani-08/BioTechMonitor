const { test, expect } = require("@playwright/test");

test("dashboard loads live KPIs and filters the equipment registry", async ({ page }) => {
    const pageErrors = [];
    page.on("pageerror", (error) => pageErrors.push(error.message));

    await page.goto("./");

    await expect(page).toHaveTitle(/BioTech Monitor/);
    await expect(page.locator(".stats-grid .stat-card")).toHaveCount(4);
    await expect(page.locator("#equipmentTable tr")).toHaveCount(4);

    const search = page.locator("#equipmentSearch");
    await search.fill("RM-001");
    await expect(page.locator("#equipmentTable tr:visible")).toHaveCount(1);
    await expect(page.locator("#equipmentTable tr:visible")).toContainText("MRI Scanner");
    await expect(page.locator("#emptyMessage")).toBeHidden();

    await search.fill("record-not-present");
    await expect(page.locator("#equipmentTable tr:visible")).toHaveCount(0);
    await expect(page.locator("#emptyMessage")).toBeVisible();
    expect(pageErrors).toEqual([]);
});

test("all modules render without uncaught browser errors", async ({ page }) => {
    const pageErrors = [];
    page.on("pageerror", (error) => pageErrors.push(error.message));

    for (const route of [
        "./",
        "equipment.php",
        "maintenance.php",
        "faults.php",
        "monitoring.php",
        "reports.php",
    ]) {
        await page.goto(route);
        await expect(page.locator("main h1")).toBeVisible();
    }

    expect(pageErrors).toEqual([]);
});
