const fs = require("fs");
const file = "backend/resources/views/admin/cms/pages/edit.blade.php";
let c = fs.readFileSync(file, "utf8");
console.log("File length:", c.length);

const re = /submitPage\(status\)\s*\{[\s\S]*?document\.getElementById\('editPageForm'\)\.submit\(\);\s*\}/;
console.log("Regex test:", re.test(c));

if (re.test(c)) {
  const match = c.match(re)[0];
  console.log("Match length:", match.length);
  console.log("Match content:\n" + match);
}
