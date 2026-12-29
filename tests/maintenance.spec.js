const { randomBytes } = require("node:crypto");
const { test, expect } = require("@playwright/test");

test("maintenance update persists, rejects invalid CSRF, then restores seed data", async ({ page }) => {
    const marker = randomBytes(6).toString("hex");
    await page.goto("maintenance.php");

    const originalRow = page.locator("#equipmentTable tr").first();
    await expect(originalRow).toBeVisible();
    const editHref = await originalRow.getByRole("link", { name: "Modifica" }).getAttribute("href");
    const editUrl = new URL(editHref, "http://localhost/BioTechMonitor/");
    const id = editUrl.searchParams.get("edit");

    await page.goto(`maintenance.php?edit=${id}`);
    const descriptionField = page.getByLabel("Descrizione *");
    const originalDescription = await descriptionField.inputValue();
    const updatedDescription = `${originalDescription} [E2E-${marker}]`;

    const invalidPost = await page.request.post("maintenance.php", {
        form: {
            action: "save",
            csrf_token: "invalid-token",
            id,
            equipment_id: "1",
            maintenance_type: "Preventive",
            description: `${originalDescription} invalid`,
            scheduled_date: "",
            completed_date: "",
            technician: "",
            status: "Scheduled",
        },
    });
    expect(invalidPost.status()).toBe(200);
    expect(await invalidPost.text()).toContain("sessione del modulo è scaduta");

    try {
        await descriptionField.fill(updatedDescription);
        await page.getByRole("button", { name: "Salva modifiche" }).click();
        await expect(page.locator("#equipmentTable tr").filter({ hasText: marker })).toContainText(updatedDescription);
    } finally {
        await page.goto(`maintenance.php?edit=${id}`);
        await page.getByLabel("Descrizione *").fill(originalDescription);
        await page.getByRole("button", { name: "Salva modifiche" }).click();
        await expect(page.locator("#equipmentTable tr").filter({ hasText: marker })).toHaveCount(0);
    }
});
