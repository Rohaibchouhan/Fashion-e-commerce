import { apiClient } from "./api-client";
import type { Product } from "@/types/product";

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

export interface FooterMenuLink {
  id: number;
  label: string;
  url: string;
  link_type: "cms_page" | "store_page" | "category" | "custom_url";
  sort_order: number;
  is_highlight: boolean;
}

export interface BannerData {
  id: string;
  title: string;
  subtitle?: string | null;
  imageDesktop: string;
  imageMobile?: string | null;
  buttonText?: string | null;
  buttonUrl?: string | null;
  position: string;
  sortOrder?: number;
}

export interface TrustBadgeData {
  id: string;
  title: string;
  description?: string | null;
  icon: string;
}

export interface HomepageSectionData {
  id: number | string;
  section_key: string;
  title: string;
  subtitle?: string | null;
  content?: Record<string, unknown> | unknown[] | null;
  resolved_products?: Product[];
  is_active: boolean;
  sort_order: number;
}

export interface FooterMenuData {
  collection: FooterMenuLink[];
  help_support: FooterMenuLink[];
  policies: FooterMenuLink[];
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
      const fetchConfig = (options?.cache
        ? { cache: options.cache }
        : options?.revalidate !== undefined
        ? { next: { revalidate: options.revalidate } }
        : { cache: "no-store" }) as RequestInit;

      const res = await apiClient.get<PageData>(
        `/content/pages/${encodeURIComponent(slug)}`,
        undefined,
        fetchConfig
      );

      if (!res.success || !res.data) {
        return null;
      }

      return res.data;
    } catch (error: unknown) {
      const apiErr = error as { status?: number; message?: string };
      if (apiErr?.status === 404) {
        return null;
      }
      console.warn(`[CmsService.getPage] Failed to retrieve page '${slug}':`, apiErr?.message || error);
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
      const fetchConfig = (options?.cache
        ? { cache: options.cache }
        : options?.revalidate !== undefined
        ? { next: { revalidate: options.revalidate } }
        : { cache: "no-store" }) as RequestInit;

      const res = await apiClient.get<FaqData[]>(
        "/content/faqs",
        params,
        fetchConfig
      );

      if (!res.success || !Array.isArray(res.data)) {
        return [];
      }

      return res.data;
    } catch (error: unknown) {
      const apiErr = error as { message?: string };
      console.warn("[CmsService.getFaqs] Failed to retrieve FAQs:", apiErr?.message || error);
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
      const fetchConfig = (options?.cache
        ? { cache: options.cache, next: { tags: ["footer-pages"] } }
        : options?.revalidate !== undefined
        ? { next: { revalidate: options.revalidate, tags: ["footer-pages"] } }
        : { next: { tags: ["footer-pages"] } }) as RequestInit;

      const res = await apiClient.get<FooterPageItem[]>(
        "/content/footer-pages",
        undefined,
        fetchConfig
      );

      if (!res.success || !Array.isArray(res.data)) {
        return [];
      }

      return res.data;
    } catch (error: unknown) {
      const apiErr = error as { message?: string };
      console.warn("[CmsService.getFooterPages] Error fetching footer policy pages:", apiErr?.message || error);
      return [];
    }
  }

  /**
   * Fetch the unified Storefront Footer Menu grouped by column
   * (collection, help_support, policies).
   * Uses the 'footer-pages' cache tag for instant revalidation upon CMS or Footer Menu changes.
   */
  public static async getFooterMenu(
    options?: { revalidate?: number; cache?: RequestCache }
  ): Promise<FooterMenuData> {
    const empty: FooterMenuData = { collection: [], help_support: [], policies: [] };
    try {
      const fetchConfig = (options?.cache
        ? { cache: options.cache, next: { tags: ["footer-pages"] } }
        : options?.revalidate !== undefined
        ? { next: { revalidate: options.revalidate, tags: ["footer-pages"] } }
        : { next: { tags: ["footer-pages"] } }) as RequestInit;

      const res = await apiClient.get<FooterMenuData>(
        "/content/footer-menu",
        undefined,
        fetchConfig
      );

      if (!res.success || !res.data) {
        return empty;
      }

      return {
        collection: Array.isArray(res.data.collection) ? res.data.collection : [],
        help_support: Array.isArray(res.data.help_support) ? res.data.help_support : [],
        policies: Array.isArray(res.data.policies) ? res.data.policies : [],
      };
    } catch (error: unknown) {
      const apiErr = error as { message?: string };
      console.warn("[CmsService.getFooterMenu] Error fetching footer menu:", apiErr?.message || error);
      return empty;
    }
  }

  public static async getBanners(position?: string): Promise<BannerData[]> {
    try {
      const res = await apiClient.get<BannerData[]>("/content/banners", undefined, {
        cache: "no-store",
      });
      if (!res.success || !Array.isArray(res.data)) {
        return [];
      }
      const banners = res.data.filter((b) => Boolean(b.imageDesktop));
      return position ? banners.filter((b) => b.position === position) : banners;
    } catch {
      return [];
    }
  }

  public static async getTrustBadges(): Promise<TrustBadgeData[]> {
    try {
      const res = await apiClient.get<TrustBadgeData[]>("/content/trust-badges", undefined, {
        cache: "no-store",
      });
      if (!res.success || !Array.isArray(res.data)) {
        return [];
      }
      return res.data;
    } catch {
      return [];
    }
  }

  public static async getHomepageSections(): Promise<Record<string, HomepageSectionData>> {
    try {
      const res = await apiClient.get<Record<string, HomepageSectionData>>(
        "/content/homepage-sections",
        undefined,
        { cache: "no-store" }
      );
      if (!res.success || !res.data || typeof res.data !== "object") {
        return {};
      }
      return res.data;
    } catch {
      return {};
    }
  }
}

export const cmsService = CmsService;
