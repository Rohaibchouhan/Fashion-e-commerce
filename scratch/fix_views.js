const fs = require("fs");

// 1. Fix edit.blade.php
let edit = fs.readFileSync("backend/resources/views/admin/cms/pages/edit.blade.php", "utf8");

// Ensure hidden input for show_in_footer exists
if (!edit.includes('<input type="hidden" name="show_in_footer" value="0">')) {
  edit = edit.replace(
    /(<label class="relative inline-flex items-center cursor-pointer">[\r\n\s]*)(<input type="checkbox" name="show_in_footer")/,
    '$1<input type="hidden" name="show_in_footer" value="0">\n                                $2'
  );
}

// Replace button click on line 321 to call toggleAndSubmit()
edit = edit.replace(
  /@click="togglePublishState\(\);\s*submitPage\(isPublished\)"/g,
  '@click="toggleAndSubmit()"'
);

// Replace submitPage in edit.blade.php with toggleAndSubmit and fixed submitPage
const replacementEdit = `toggleAndSubmit() {
                this.isPublished = (this.isPublished === '1' || this.isPublished === 1 || this.isPublished === true) ? '0' : '1';
                const el = document.getElementById('is_published_input');
                if (el) el.value = this.isPublished;
                this.submitPage(this.isPublished);
            },

            submitPage(status) {
                if (status === '0' || status === 0 || status === false) {
                    this.isPublished = '0';
                } else if (status === '1' || status === 1 || status === true) {
                    this.isPublished = '1';
                }
                const el = document.getElementById('is_published_input');
                if (el) el.value = this.isPublished;
                
                // Sync Summernote content to textarea
                if (typeof $ !== 'undefined' && $('#summernote').length) {
                    $('#summernote').val($('#summernote').summernote('code'));
                }

                document.getElementById('editPageForm').submit();
            }`;

edit = edit.replace(/submitPage\(status\)\s*\{[\s\S]*?document\.getElementById\('editPageForm'\)\.submit\(\);\s*\}/, replacementEdit);

fs.writeFileSync("backend/resources/views/admin/cms/pages/edit.blade.php", edit, "utf8");
console.log("edit.blade.php successfully updated!");

// 2. Fix create.blade.php
let create = fs.readFileSync("backend/resources/views/admin/cms/pages/create.blade.php", "utf8");

const replacementCreate = `submitPage(status) {
                if (status === '0' || status === 0 || status === false) {
                    this.isPublished = '0';
                } else if (status === '1' || status === 1 || status === true) {
                    this.isPublished = '1';
                }
                const el = document.getElementById('is_published_input');
                if (el) el.value = this.isPublished;
                
                // Sync Summernote content to textarea
                if (typeof $ !== 'undefined' && $('#summernote').length) {
                    $('#summernote').val($('#summernote').summernote('code'));
                }

                document.getElementById('addPageForm').submit();
            }`;

create = create.replace(/submitPage\(status\)\s*\{[\s\S]*?document\.getElementById\('addPageForm'\)\.submit\(\);\s*\}/, replacementCreate);

fs.writeFileSync("backend/resources/views/admin/cms/pages/create.blade.php", create, "utf8");
console.log("create.blade.php successfully updated!");
