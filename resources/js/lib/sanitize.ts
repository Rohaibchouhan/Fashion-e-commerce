/**
 * HTML Sanitizer for Summernote / Editorial CMS Content
 * Ensures safe rendering of rich-text HTML without external dependencies.
 * Strips executable/embedding tags (script, svg, math, iframe, object, embed, style, etc.),
 * inline event handlers (including unquoted or slash-separated), and dangerous URL schemes
 * (including entity-encoded or whitespace-obfuscated javascript:/vbscript:/data:text/html),
 * while preserving legitimate typography, tables, lists, links, images, and formatting.
 */

const DANGEROUS_TAGS = [
  "script",
  "iframe",
  "frame",
  "frameset",
  "object",
  "embed",
  "applet",
  "svg",
  "math",
  "style",
  "template",
  "noscript",
  "form",
  "input",
  "textarea",
  "button",
  "select",
  "option",
  "meta",
  "base",
  "link",
];

function decodeHtmlEntitiesForUrlCheck(value: string): string {
  return value
    .replace(/&#x([0-9a-f]+);?/gi, (_, hex) => {
      const code = parseInt(hex, 16);
      return Number.isFinite(code) ? String.fromCodePoint(code) : "";
    })
    .replace(/&#(\d+);?/g, (_, dec) => {
      const code = parseInt(dec, 10);
      return Number.isFinite(code) ? String.fromCodePoint(code) : "";
    })
    .replace(/&colon;/gi, ":")
    .replace(/&tab;/gi, "\t")
    .replace(/&newline;/gi, "\n");
}

function isSafeUrl(rawUrl: string): boolean {
  const decoded = decodeHtmlEntitiesForUrlCheck(rawUrl);
  // Remove ASCII control characters and whitespace that browsers ignore in schemes
  const normalized = decoded.replace(/[\u0000-\u0020]+/g, "").toLowerCase();

  if (!normalized || normalized.startsWith("#") || normalized.startsWith("/")) {
    // Disallow protocol-relative "//" only if needed? Standard relative "/..." is safe
    return true;
  }
  if (normalized.startsWith("./") || normalized.startsWith("../")) {
    return true;
  }
  if (/^(https?|mailto|tel):/i.test(normalized)) {
    return true;
  }
  if (/^data:image\/(?:png|jpeg|jpg|gif|webp|avif);base64,[a-z0-9+/=]+$/i.test(normalized)) {
    return true;
  }
  // Relative path without any scheme colon before first slash/question/hash
  if (!/^[a-z0-9+.-]+:/i.test(normalized)) {
    return true;
  }

  return false;
}

function sanitizeTagAttributes(tagName: string, rawAttrs: string): string {
  let attrs = rawAttrs;

  // Strip slash-separated obfuscations like <img/onerror=...>
  attrs = attrs.replace(/^\/+/, " ");

  // Remove all on* event handlers (quoted, unquoted, or valueless)
  attrs = attrs.replace(
    /(?:^|[\s/"'])on[a-z0-9_-]+\s*(?:=\s*(?:"[^"]*"|'[^']*'|[^\s>]+))?/gi,
    " "
  );

  // Remove dangerous attributes regardless of value
  attrs = attrs.replace(
    /(?:^|\s)(?:srcdoc|formaction|xlink:href)\s*=\s*(?:"[^"]*"|'[^']*'|[^\s>]+)/gi,
    " "
  );

  // Sanitize inline style attributes against CSS script execution vectors
  attrs = attrs.replace(
    /(?:^|\s)style\s*=\s*(?:(")([^"]*)"|(')([^']*)'|([^\s>]+))/gi,
    (full, dq, dqVal, sq, sqVal, uqVal) => {
      const val = dqVal ?? sqVal ?? uqVal ?? "";
      const decoded = decodeHtmlEntitiesForUrlCheck(val).replace(/[\u0000-\u001f]+/g, "");
      if (/(?:expression\s*\(|javascript\s*:|vbscript\s*:|data\s*:|-moz-binding|behavior\s*:)/i.test(decoded)) {
        return " ";
      }
      return full;
    }
  );

  // Sanitize URL-bearing attributes (href, src, poster, action, data)
  attrs = attrs.replace(
    /(?:^|\s)(href|src|poster|action|data)\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s>]+))/gi,
    (full, attrName, dqVal, sqVal, uqVal) => {
      const val = (dqVal ?? sqVal ?? uqVal ?? "").trim();
      if (isSafeUrl(val)) {
        return full;
      }
      return attrName.toLowerCase() === "href" ? ' href="#"' : " ";
    }
  );

  // Sanitize srcset URLs
  attrs = attrs.replace(
    /(?:^|\s)srcset\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s>]+))/gi,
    (full, dqVal, sqVal, uqVal) => {
      const val = (dqVal ?? sqVal ?? uqVal ?? "").trim();
      const parts = val.split(",").map((entry: string) => entry.trim().split(/\s+/)[0] || "");
      return parts.every((u: string) => isSafeUrl(u)) ? full : " ";
    }
  );

  // Enforce rel="noopener noreferrer" on target="_blank" links
  if (tagName.toLowerCase() === "a" && /target\s*=\s*(?:"_blank"|'_blank'|_blank)/i.test(attrs)) {
    if (/\brel\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s>]+))/i.test(attrs)) {
      attrs = attrs.replace(/\brel\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s>]+))/i, (_, d, s, u) => {
        const existing = (d ?? s ?? u ?? "").split(/\s+/).filter(Boolean);
        if (!existing.includes("noopener")) existing.push("noopener");
        if (!existing.includes("noreferrer")) existing.push("noreferrer");
        return `rel="${existing.join(" ")}"`;
      });
    } else {
      attrs = `${attrs} rel="noopener noreferrer"`;
    }
  }

  return attrs.replace(/\s+/g, " ").trim();
}

export function sanitizeHtml(rawHtml: string): string {
  if (!rawHtml || typeof rawHtml !== "string") {
    return "";
  }

  let sanitized = rawHtml;

  // Strip HTML comments (prevents comment-based mutation/obfuscation payloads)
  sanitized = sanitized.replace(/<!--[\s\S]*?-->/g, "");

  // Iteratively strip dangerous tags and their contents until stable (prevents nested tag reassembly)
  let previous = "";
  let iterations = 0;
  while (sanitized !== previous && iterations < 10) {
    previous = sanitized;
    iterations++;
    for (const tag of DANGEROUS_TAGS) {
      const pairedRegex = new RegExp(`<${tag}\\b[^>]*>[\\s\\S]*?<\\/${tag}\\s*>`, "gi");
      sanitized = sanitized.replace(pairedRegex, "");
      const loneRegex = new RegExp(`<${tag}\\b[^>]*\\/?>`, "gi");
      sanitized = sanitized.replace(loneRegex, "");
    }
  }

  // Sanitize attributes on all remaining HTML opening tags
  sanitized = sanitized.replace(/<([a-z][a-z0-9-]*)((?:[^>"']|"[^"]*"|'[^']*')*)>/gi, (match, tagName, rawAttrs) => {
    if (!rawAttrs) {
      return `<${tagName}>`;
    }
    const selfClosing = /\/\s*$/.test(rawAttrs);
    const cleaned = sanitizeTagAttributes(tagName, selfClosing ? rawAttrs.replace(/\/\s*$/, "") : rawAttrs);
    if (!cleaned) {
      return selfClosing ? `<${tagName} />` : `<${tagName}>`;
    }
    return selfClosing ? `<${tagName} ${cleaned} />` : `<${tagName} ${cleaned}>`;
  });

  return sanitized;
}
