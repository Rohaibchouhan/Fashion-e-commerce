const fs = require("fs");
const path = require("path");

// 1. Patch edit.blade.php
const editPath = path.join(__dirname, "../backend/resources/views/admin/cms/pages/edit.blade.php");
let editContent = fs.readFileSync(editPath, "utf8");

// Add hidden input for show_in_footer if not present
if (!editContent.includes('<input type="hidden" name="show_in_footer" value="0">')) {
  editContent = editContent.replace(
    '<label class="relative inline-flex items-center cursor-pointer">\n                                <input type="checkbox" name="show_in_footer"',
    '<label class="relative inline-flex items-center cursor-pointer">\n                                <input type="hidden" name="show_in_footer" value="0">\n                                <input type="checkbox" name="show_in_footer"'
  );
  if (!editContent.includes('<input type="hidden" name="show_in_footer" value="0">')) {
    // try with \r\n
    editContent = editContent.replace(
      '<label class="relative inline-flex items-center cursor-pointer">\r\n                                <input type="checkbox" name="show_in_footer"',
      '<label class="relative inline-flex items-center cursor-pointer">\r\n                                <input type="hidden" name="show_in_footer" value="0">\r\n                                <input type="checkbox" name="show_in_footer"'
    );
  }
}

// Replace @click="togglePublishState(); submitPage(isPublished)" with @click="toggleAndSubmit()"
editContent = editContent.replace(
  '@click="togglePublishState(); submitPage(isPublished)"',
  '@click="toggleAndSubmit()"'
);

// Add toggleAndSubmit and fix submitPage
const oldSubmitBlockEdit = `            submitPage(status) {
                this.isPublished = status ? '1' : '0';
                document.getElementById('is_published_input').value = this.isPublished;
                
                // Sync Summernote content to textarea
                if (typeof $ !== 'undefined' && $('#summernote').length) {
                    $('#summernote').val($('#summernote').summernote('code'));
                }

                document.getElementById('editPageForm').submit();
            }`;

const newSubmitBlockEdit = `            toggleAndSubmit() {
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

if (editContent.includes("this.isPublished = status ? '1' : '0';")) {
  // normalize CRLF and replace
  editContent = editContent.split("\r\n").join("\n").replace(oldSubmitBlockEdit, newSubmitBlockEdit);
}

fs.writeFileSync(editPath, editContent, "utf8");
console.log("edit.blade.php patched successfully!");

// 2. Patch create.blade.php
const createPath = path.join(__dirname, "../backend/resources/views/admin/cms/pages/create.blade.php");
let createContent = fs.readFileSync(createPath, "utf8");

const oldSubmitBlockCreate = `            submitPage(status) {
                this.isPublished = status ? '1' : '0';
                document.getElementById('is_published_input').value = this.isPublished;
                
                // Sync Summernote content to textarea
                if (typeof $ !== 'undefined' && $('#summernote').length) {
                    $('#summernote').val($('#summernote').summernote('code'));
                }

                document.getElementById('addPageForm').submit();
            }`;

const newSubmitBlockCreate = `            submitPage(status) {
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

if (createContent.includes("this.isPublished = status ? '1' : '0';")) {
  createContent = createContent.split("\r\n").join("\n").replace(oldSubmitBlockCreate, newSubmitBlockCreate);
}

fs.writeFileSync(createPath, createContent, "utf8");
console.log("create.blade.php patched successfully!");
