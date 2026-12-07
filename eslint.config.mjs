import { defineConfig, globalIgnores } from "eslint/config";
import nextVitals from "eslint-config-next/core-web-vitals";
import nextTs from "eslint-config-next/typescript";

const eslintConfig = defineConfig([
  ...nextVitals,
  ...nextTs,
  // Override default ignores of eslint-config-next.
  globalIgnores([
    // Default ignores of eslint-config-next:
    ".next/**",
    "resources/js/.next/**",
    "out/**",
    "build/**",
    "next-env.d.ts",
    "resources/js/next-env.d.ts",
    "vendor/**",
    "storage/**",
    "bootstrap/cache/**",
    "public/**",
    "scratch/**",
    "resources/js/app.js",
    "resources/js/bootstrap.js",
  ]),
]);

export default eslintConfig;
