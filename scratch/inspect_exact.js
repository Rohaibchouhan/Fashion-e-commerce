const fs = require("fs");
const c = fs.readFileSync("backend/resources/views/admin/cms/pages/edit.blade.php", "utf8");
const lines = c.split(/\r?\n/);
lines.slice(418, 435).forEach((line, idx) => {
  console.log(`${idx + 419}: [${line}]`);
});
