const { randomBytes } = require("node:crypto");
const { test, expect } = require("@playwright/test");

test("fault report update persists, rejects invalid CSRF, then restores seed data", async ({ page }) => {
    const marker = randomBytes(6).toString("hex");
    await page.goto("faults.php");

    const originalRow = page.locator("#equipmentTable tr").first();
    await expect(originalRow).toBeVisible();
    const editHref = await originalRow.getByRole("link", { name: "Modifica" }).getAttribute("href");
    const editUrl = new URL(editHref, "http://localhost/BioTechMonitor");
    const id = editUrl.searchParams.get("edit");
    await page.goto(`faults.php?edit=${id}`);

    const titleField = page.getByLabel("Titolo *");
    const originalTitle = await titleField.inputValue();
    const updatedTitle = `${originalTitle} [E2E-${marker}]`;

    const invalidPost = await page.request.post("faults.php", {
        form: {
            action: "save",
            csrf_token: "invalid-token",
            id,
            equipment_id: "1",
            title: `${originalTitle} invalid`,
            description: "Synthetic test submission.",
            priority: "Low",
            status: "Open",
            reported_by: "",
            resolved_at: "",
        },
    });
    expect(invalidPost.status()).toBe(200);
    expect(await invalidPost.text()).toContain("sessione del modulo è scaduta");

    try {
        await titleField.fill(updatedTitle);
        await page.getByRole("button", { name: "Salva modifiche" }).click();
        await expect(page.locator("#equipmentTable tr").filter({ hasText: marker })).toContainText(updatedTitle);
    } finally {
        await page.goto(`faults.php?edit=${id}`);
        await page.getByLabel("Titolo *").fill(originalTitle);
        await page.getByRole("button", { name: "Salva modifiche" }).click();
        await expect(page.locator("#equipmentTable tr").filter({ hasText: marker })).toHaveCount(0);
    }
});
