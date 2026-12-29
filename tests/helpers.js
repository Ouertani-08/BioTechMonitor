const path = require("node:path");
const { execFileSync } = require("node:child_process");

const projectRoot = path.resolve(__dirname, "..");
const phpBinary = process.env.BTM_PHP_BIN || "C:\\xampp\\php\\php.exe";

function runCleanup(scriptName, ...args) {
    execFileSync(phpBinary, [path.join(projectRoot, "tests", scriptName), ...args], {
        cwd: projectRoot,
        stdio: "pipe",
    });
}

module.exports = { runCleanup };
