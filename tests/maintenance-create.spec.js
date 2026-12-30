const { randomBytes } = require("node:crypto");
const { test, expect } = require("@playwright/test");
const { runCleanup } = require("./helpers");

test("maintenance create persists synthetic record and cleans it up", async ({ page }) => {
    const description = `Playwright synthetic maintenance E2E ${randomBytes(6).toString("hex").toUpperCase()}`;

    try {
        await page.goto("maintenance.php");
        await page.getByLabel("Apparecchiatura *").selectOption("1");
        await page.getByLabel("Tipo intervento *").selectOption("Inspection");
        await page.getByLabel("Descrizione *").fill(description);
        await page.getByLabel("Tecnico").fill("Playwright Demo Technician");
        await page.getByRole("button", { name: "Registra manutenzione" }).click();

        const createdRow = page.locator("#equipmentTable tr").filter({ hasText: description });
        await expect(createdRow).toContainText("MRI Scanner");
        await expect(createdRow).toContainText("Inspection");
        await expect(createdRow).toContainText("Scheduled");
    } finally {
        runCleanup("cleanup-maintenance.php", description);
    }

    await page.reload();
    await expect(page.locator("#equipmentTable tr").filter({ hasText: description })).toHaveCount(0);
});
