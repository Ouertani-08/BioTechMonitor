const { defineConfig } = require("@playwright/test");

const phpBinary = process.env.BTM_PHP_BIN || "C:\\xampp\\php\\php.exe";
const projectRoot = process.cwd();
const testToken = process.env.BTM_TEST_SIMULATOR_TOKEN || "btm-playwright-local-test-token";
const quoteArgument = (value) => `"${value.replace(/"/g, '\\"')}"`;

module.exports = defineConfig({
    testDir: "./tests",
    fullyParallel: false,
    workers: 1,
    retries: 0,
    reporter: "list",
    use: {
        baseURL: "http://localhost/BioTechMonitor/",
        browserName: "chromium",
        headless: true,
    },
    webServer: {
        command: `${quoteArgument(phpBinary)} -S 127.0.0.1:8765 -t ${quoteArgument(projectRoot)}`,
        url: "http://127.0.0.1:8765/",
        reuseExistingServer: false,
        timeout: 30000,
        env: {
            BTM_SIMULATOR_TOKEN: testToken,
        },
    },
});
