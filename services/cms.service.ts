import { apiClient } from "./api-client";

export interface PageData {
  id: string;
  title: string;
  slug: string;
  content: string;
  excerpt: string | null;
  metaTitle: string | null;
  metaDescription: string | null;
}

export interface FaqData {
  id: number;
  question: string;
  answer: string;
  category: string;
  sort_order: number;
  is_active: boolean;
  created_at: string;
  updated_at: string;
}

export interface FooterPageItem {
  title: string;
  slug: string;
  sort_order: number;
  url: string;
}

export class CmsService {
  /**
   * Fetch a single published CMS static page by slug.
   * Returns null if not found (404) or if the page is in draft.
   */
  public static async getPage(
    slug: string,
    options?: { revalidate?: number; cache?: RequestCache }
  ): Promise<PageData | null> {
    try {
      const fetchConfig: any = options?.cache
        ? { cache: options.cache }
        : options?.revalidate !== undefined
        ? { next: { revalidate: options.revalidate } }
        : { cache: "no-store" };

      const res = await apiClient.get<PageData>(
        `/content/pages/${encodeURIComponent(slug)}`,
        undefined,
        fetchConfig
      );

      if (!res.success || !res.data) {
        return null;
      }

      return res.data;
    } catch (error: any) {
      if (error?.status === 404) {
        return null;
      }
      console.warn(`[CmsService.getPage] Failed to retrieve page '${slug}':`, error?.message || error);
      return null;
    }
  }

  /**
   * Fetch all active FAQs, optionally filtered by category.
   * Note: The backend returns wrapped `{ success: true, data: [...] }`.
   * We extract and return the inner `res.data` array.
   */
  public static async getFaqs(
    category?: string,
    options?: { revalidate?: number; cache?: RequestCache }
  ): Promise<FaqData[]> {
    try {
      const params = category && category !== "all" ? { category } : undefined;
      const fetchConfig: any = options?.cache
        ? { cache: options.cache }
        : options?.revalidate !== undefined
        ? { next: { revalidate: options.revalidate } }
        : { cache: "no-store" };

      const res = await apiClient.get<FaqData[]>(
        "/content/faqs",
        params,
        fetchConfig
      );

      if (!res.success || !Array.isArray(res.data)) {
        return [];
      }

      return res.data;
    } catch (error: any) {
      console.warn("[CmsService.getFaqs] Failed to retrieve FAQs:", error?.message || error);
      return [];
    }
  }

  /**
   * Fetch published CMS pages configured to appear in the storefront Policies footer.
   * Uses Next.js tag-based revalidation ('footer-pages') for instant cache invalidation upon CMS update.
   */
  public static async getFooterPages(
    options?: { revalidate?: number; cache?: RequestCache }
  ): Promise<FooterPageItem[]> {
    try {
      const fetchConfig: any = options?.cache
        ? { cache: options.cache, next: { tags: ["footer-pages"] } }
        : options?.revalidate !== undefined
        ? { next: { revalidate: options.revalidate, tags: ["footer-pages"] } }
        : { next: { tags: ["footer-pages"] } };

      const res = await apiClient.get<FooterPageItem[]>(
        "/content/footer-pages",
        undefined,
        fetchConfig
      );

      if (!res.success || !Array.isArray(res.data)) {
        return [];
      }

      return res.data;
    } catch (error: any) {
      console.warn("[CmsService.getFooterPages] Error fetching footer policy pages:", error?.message || error);
      return [];
    }
  }
}

export const cmsService = CmsService;
