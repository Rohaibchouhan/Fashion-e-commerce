/**
 * HTML Sanitizer for Summernote CMS Content
 * Ensures safe rendering of rich-text HTML without external dependencies.
 * Strips script tags, unsafe protocols (javascript:), and dangerous inline event handlers
 * while preserving legitimate typography, tables, lists, links, images, and formatting.
 */

export function sanitizeHtml(rawHtml: string): string {
  if (!rawHtml || typeof rawHtml !== "string") {
    return "";
  }

  let sanitized = rawHtml;

  // 1. Remove dangerous executable/embedding tags and their contents
  const dangerousTags = [
    "script",
    "iframe",
    "object",
    "embed",
    "applet",
    "form",
    "input",
    "textarea",
    "button",
    "select",
    "meta",
    "base",
    "link",
  ];

  dangerousTags.forEach((tag) => {
    const regex = new RegExp(`<${tag}\\b[^>]*>[\\s\\S]*?<\\/${tag}>`, "gi");
    sanitized = sanitized.replace(regex, "");
    // Also remove self-closing or lone tags
    const loneRegex = new RegExp(`<${tag}\\b[^>]*\\/?>`, "gi");
    sanitized = sanitized.replace(loneRegex, "");
  });

  // 2. Remove all inline event handlers (e.g. onclick, onerror, onload, onmouseover, etc.)
  sanitized = sanitized.replace(/\s+on[a-z0-9_-]+\s*=\s*(?:"[^"]*"|'[^']*'|[^\s>]+)/gi, "");

  // 3. Remove dangerous protocols from href and src (javascript:, vbscript:, data:text/html)
  sanitized = sanitized.replace(
    /\s+(href|src)\s*=\s*(["'])\s*(?:javascript|vbscript|data\s*:\s*text\/html)[^"']*\2/gi,
    ' $1="#"'
  );

  // 4. Ensure links have safe target and rel attributes
  sanitized = sanitized.replace(/<a\b([^>]*)>/gi, (match, attrs) => {
    // If target="_blank" is present, ensure rel="noopener noreferrer"
    if (/target=["']_blank["']/i.test(attrs) && !/rel=/i.test(attrs)) {
      return `<a ${attrs} rel="noopener noreferrer">`;
    }
    return match;
  });

  return sanitized;
}
