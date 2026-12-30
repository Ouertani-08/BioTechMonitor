const { randomBytes } = require("node:crypto");
const { test, expect } = require("@playwright/test");
const { runCleanup } = require("./helpers");

test("fault report create persists synthetic record and cleans it up", async ({ page }) => {
    const title = `Playwright synthetic fault E2E ${randomBytes(6).toString("hex").toUpperCase()}`;

    try {
        await page.goto("faults.php");
        await page.getByLabel("Apparecchiatura *").selectOption("1");
        await page.getByLabel("Titolo *").fill(title);
        await page.getByLabel("Descrizione").fill("Synthetic browser validation report.");
        await page.getByLabel("Priorità *").selectOption("Low");
        await page.getByLabel("Stato *").selectOption("Open");
        await page.getByLabel("Segnalato da").fill("Playwright Demo Operator");
        await page.getByRole("button", { name: "Registra segnalazione" }).click();

        const createdRow = page.locator("#equipmentTable tr").filter({ hasText: title });
        await expect(createdRow).toContainText("MRI Scanner");
        await expect(createdRow).toContainText("Low");
        await expect(createdRow).toContainText("Open");
    } finally {
        runCleanup("cleanup-fault.php", title);
    }

    await page.reload();
    await expect(page.locator("#equipmentTable tr").filter({ hasText: title })).toHaveCount(0);
});
