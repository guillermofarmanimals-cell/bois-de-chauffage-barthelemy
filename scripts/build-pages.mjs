import { spawnSync } from "node:child_process";
import { existsSync, renameSync } from "node:fs";

const api = "app/api";
const hidden = "app/_api_server_only";

function hideApi() {
  if (existsSync(hidden)) {
    throw new Error(`${hidden} already exists. Move it back to ${api} before building.`);
  }
  if (existsSync(api)) renameSync(api, hidden);
}

function restoreApi() {
  if (existsSync(hidden)) renameSync(hidden, api);
}

hideApi();
let status = 1;
try {
  const result = spawnSync("node_modules/.bin/next", ["build"], {
    stdio: "inherit",
    env: {
      ...process.env,
      GITHUB_PAGES: "1",
      NEXT_PUBLIC_BASE_PATH: process.env.NEXT_PUBLIC_BASE_PATH || "/tienda-biomasa-fr",
      NEXT_PUBLIC_STATIC_EXPORT: "1",
      SITE_URL: process.env.SITE_URL || "https://guillermofarmanimals-cell.github.io/tienda-biomasa-fr",
    },
  });
  status = result.status ?? 1;
} finally {
  restoreApi();
}

if (!existsSync(api)) {
  console.error("app/api was not restored after the Pages build.");
  process.exit(1);
}

process.exit(status);
