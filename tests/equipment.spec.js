const { randomBytes } = require("node:crypto");
const { test, expect } = require("@playwright/test");
const { runCleanup } = require("./helpers");

test("equipment create, update, persistence, CSRF rejection, and cleanup", async ({ page }) => {
    const assetCode = `BTM-E2E-${randomBytes(6).toString("hex").toUpperCase()}`;
    const initialName = "Playwright Demo Device";
    const updatedName = "Playwright Updated Device";

    await page.goto("equipment.php");
    const beforeCount = await page.locator("#equipmentTable tr").count();

    const invalidPost = await page.request.post("equipment.php", {
        form: {
            action: "save",
            csrf_token: "invalid-token",
            id: "",
            asset_code: assetCode,
            name: initialName,
            equipment_type: "Synthetic test device",
            department_id: "1",
            manufacturer_id: "",
            model: "",
            serial_number: "",
            installation_date: "",
            warranty_end: "",
            status: "Operational",
        },
    });
    expect(invalidPost.status()).toBe(200);
    expect(await invalidPost.text()).toContain("sessione del modulo è scaduta");
    await expect(page.locator("#equipmentTable tr")).toHaveCount(beforeCount);

    try {
        await page.getByLabel("Codice cespite *").fill(assetCode);
        await page.getByLabel("Nome apparecchiatura *").fill(initialName);
        await page.getByLabel("Tipologia *").fill("Synthetic test device");
        await page.getByLabel("Reparto *").selectOption("1");
        await page.getByRole("button", { name: "Aggiungi apparecchiatura" }).click();

        const createdRow = page.locator("#equipmentTable tr").filter({ hasText: assetCode });
        await expect(createdRow).toContainText(initialName);
        await expect(page.locator("#equipmentTable tr")).toHaveCount(beforeCount + 1);

        await createdRow.getByRole("link", { name: "Modifica" }).click();
        await page.getByLabel("Nome apparecchiatura *").fill(updatedName);
        await page.getByRole("button", { name: "Salva modifiche" }).click();

        const updatedRow = page.locator("#equipmentTable tr").filter({ hasText: assetCode });
        await expect(updatedRow).toContainText(updatedName);
        await expect(updatedRow).not.toContainText(initialName);
    } finally {
        const remainingRow = page.locator("#equipmentTable tr").filter({ hasText: assetCode });
        if (await remainingRow.count()) {
            page.once("dialog", (dialog) => dialog.accept());
            await remainingRow.getByRole("button", { name: "Elimina" }).click();
            await expect(page.locator("#equipmentTable tr").filter({ hasText: assetCode })).toHaveCount(0);
        } else {
            runCleanup("cleanup-equipment.php", assetCode);
        }
    }

    await expect(page.locator("#equipmentTable tr")).toHaveCount(beforeCount);
});
