const fs = require("fs");
const path = require("path");

// 1. edit.blade.php
const editFile = path.resolve(__dirname, "../backend/resources/views/admin/cms/pages/edit.blade.php");
let edit = fs.readFileSync(editFile, "utf8");

// Hidden input for show_in_footer
if (!edit.includes('<input type="hidden" name="show_in_footer" value="0">')) {
  edit = edit.replace(
    /(<label class="relative inline-flex items-center cursor-pointer">[\s\S]*?)(<input type="checkbox" name="show_in_footer")/,
    '$1<input type="hidden" name="show_in_footer" value="0">\n                                $2'
  );
}

// Button click on line 321
edit = edit.replace(
  'togglePublishState(); submitPage(isPublished)',
  'toggleAndSubmit()'
);

// submitPage and toggleAndSubmit
const reEdit = /submitPage\(status\)\s*\{[\s\S]*?document\.getElementById\('editPageForm'\)\.submit\(\);\s*\}/;
const newEditMethods = `toggleAndSubmit() {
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

if (reEdit.test(edit)) {
  edit = edit.replace(reEdit, newEditMethods);
  fs.writeFileSync(editFile, edit, "utf8");
  console.log("edit.blade.php patched and saved successfully!");
} else {
  console.error("ERROR: reEdit did not match in edit.blade.php!");
}

// 2. create.blade.php
const createFile = path.resolve(__dirname, "../backend/resources/views/admin/cms/pages/create.blade.php");
let create = fs.readFileSync(createFile, "utf8");

const reCreate = /submitPage\(status\)\s*\{[\s\S]*?document\.getElementById\('addPageForm'\)\.submit\(\);\s*\}/;
const newCreateMethods = `submitPage(status) {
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

if (reCreate.test(create)) {
  create = create.replace(reCreate, newCreateMethods);
  fs.writeFileSync(createFile, create, "utf8");
  console.log("create.blade.php patched and saved successfully!");
} else {
  console.error("ERROR: reCreate did not match in create.blade.php!");
}
