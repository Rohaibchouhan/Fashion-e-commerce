"use client";

import React, { useState, useEffect, useMemo, Suspense } from "react";
import { usePathname, useRouter, useSearchParams } from "next/navigation";
import { ProductGrid } from "@/components/product/product-grid";
import { ProductFilters, FilterState } from "@/components/product/product-filters";
import { ProductsService } from "@/services/products.service";
import { Product } from "@/types/product";
import { Breadcrumb } from "@/components/ui/breadcrumb";
import { Pagination } from "@/components/ui/pagination";

const DEFAULT_FILTERS: FilterState = {
  gender: "all",
  category: "all",
  minPrice: 0,
  maxPrice: 150,
  inStockOnly: false,
  sort: "featured",
};

function parsePositiveInt(raw: string | null, fallback: number): number {
  if (!raw) return fallback;
  const parsed = Number.parseInt(raw, 10);
  return Number.isFinite(parsed) && parsed > 0 ? parsed : fallback;
}

function ShopContent() {
  const searchParams = useSearchParams();
  const router = useRouter();
  const pathname = usePathname();

  const filters = useMemo<FilterState>(() => {
    const minPriceRaw = searchParams.get("minPrice");
    const maxPriceRaw = searchParams.get("maxPrice");
    const minPrice = minPriceRaw !== null && Number.isFinite(Number(minPriceRaw)) ? Math.max(0, Number(minPriceRaw)) : 0;
    const maxPrice = maxPriceRaw !== null && Number.isFinite(Number(maxPriceRaw)) ? Math.min(150, Math.max(10, Number(maxPriceRaw))) : 150;

    return {
      gender: searchParams.get("gender") || "all",
      category: searchParams.get("category") || "all",
      minPrice,
      maxPrice,
      inStockOnly: searchParams.get("inStockOnly") === "1" || searchParams.get("inStockOnly") === "true",
      sort: searchParams.get("sort") || "featured",
    };
  }, [searchParams]);

  const searchQuery = searchParams.get("search") || "";
  const currentPage = parsePositiveInt(searchParams.get("page"), 1);

  const [products, setProducts] = useState<Product[]>([]);
  const [totalCount, setTotalCount] = useState(0);
  const [lastPage, setLastPage] = useState(1);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [retryTick, setRetryTick] = useState(0);

  const pushUrlState = (nextFilters: FilterState, nextPage: number, nextSearch: string) => {
    const params = new URLSearchParams();
    if (nextFilters.gender !== "all") params.set("gender", nextFilters.gender);
    if (nextFilters.category !== "all") params.set("category", nextFilters.category);
    if (nextFilters.minPrice > 0) params.set("minPrice", String(nextFilters.minPrice));
    if (nextFilters.maxPrice < 150) params.set("maxPrice", String(nextFilters.maxPrice));
    if (nextFilters.inStockOnly) params.set("inStockOnly", "1");
    if (nextFilters.sort && nextFilters.sort !== "featured") params.set("sort", nextFilters.sort);
    if (nextSearch.trim()) params.set("search", nextSearch.trim());
    if (nextPage > 1) params.set("page", String(nextPage));

    const qs = params.toString();
    router.push(qs ? `${pathname}?${qs}` : pathname);
  };

  const handleFilterChange = (updated: Partial<FilterState>) => {
    const nextFilters = { ...filters, ...updated };
    pushUrlState(nextFilters, 1, searchQuery);
  };

  const handleResetFilters = () => {
    pushUrlState(DEFAULT_FILTERS, 1, "");
  };

  const handlePageChange = (page: number) => {
    if (page < 1 || page === currentPage) return;
    pushUrlState(filters, page, searchQuery);
  };

  useEffect(() => {
    let isCancelled = false;

    Promise.resolve().then(() => {
      if (!isCancelled) {
        setIsLoading(true);
        setError(null);
      }
    });

    ProductsService.getAll({
      gender: filters.gender !== "all" ? filters.gender : undefined,
      category: filters.category !== "all" ? filters.category : undefined,
      minPrice: filters.minPrice > 0 ? filters.minPrice : undefined,
      maxPrice: filters.maxPrice < 150 ? filters.maxPrice : undefined,
      inStockOnly: filters.inStockOnly || undefined,
      sort: filters.sort as "featured" | "rating" | "newest" | "price-asc" | "price-desc" | undefined,
      search: searchQuery || undefined,
      page: currentPage,
    })
      .then((res) => {
        if (isCancelled) return;
        const resolvedLastPage = Math.max(1, res.meta?.last_page ?? 1);
        setProducts(res.products);
        setTotalCount(res.meta?.total ?? res.total);
        setLastPage(resolvedLastPage);
        setIsLoading(false);
      })
      .catch((err) => {
        if (isCancelled) return;
        console.error("[ShopContent] Failed to load catalog products:", err);
        setError("Failed to load products. Please check connection and try again.");
        setProducts([]);
        setTotalCount(0);
        setLastPage(1);
        setIsLoading(false);
      });

    return () => {
      isCancelled = true;
    };
  }, [filters, searchQuery, currentPage, retryTick]);

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
      {/* Header & Breadcrumb */}
      <div className="mb-8">
        <Breadcrumb items={[{ label: "Home", href: "/" }, { label: "Shop All" }]} />
        <h1 className="text-2xl sm:text-4xl font-black text-neutral-900 tracking-tight mt-2">
          {filters.gender !== "all"
            ? `${filters.gender.charAt(0).toUpperCase() + filters.gender.slice(1)}'s Collection`
            : filters.category !== "all"
            ? `${filters.category.charAt(0).toUpperCase() + filters.category.slice(1)}`
            : "All Clothing & Essentials"}
        </h1>
        <p className="text-xs sm:text-sm text-neutral-500 mt-1 max-w-xl">
          Clean lines, honest craftsmanship, and durable fabrics tailored for everyday wear.
        </p>
      </div>

      {error && (
        <div
          role="alert"
          className="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs flex flex-wrap items-center justify-between gap-3"
        >
          <span>{error}</span>
          <div className="flex items-center gap-3">
            <button
              type="button"
              onClick={() => setRetryTick((t) => t + 1)}
              className="font-bold underline hover:text-red-900 cursor-pointer"
            >
              Retry
            </button>
            <button
              type="button"
              onClick={handleResetFilters}
              className="font-bold underline hover:text-red-900 cursor-pointer"
            >
              Reset Filters
            </button>
          </div>
        </div>
      )}

      {/* Main Layout: Filters & Product Grid */}
      <div className="flex flex-col lg:flex-row gap-8 items-start">
        <div className="w-full lg:w-64 shrink-0">
          <ProductFilters
            filters={filters}
            onChange={handleFilterChange}
            onReset={handleResetFilters}
            totalCount={totalCount}
            hasSearch={Boolean(searchQuery.trim())}
          />
        </div>

        <div className="flex-1 w-full">
          <ProductGrid
            products={products}
            isLoading={isLoading}
            columns={3}
            emptyTitle="No products match your criteria"
            emptyMessage="Try adjusting price ranges, clearing category filters, or selecting another department."
          />
          {!error && (
            <Pagination
              currentPage={currentPage}
              lastPage={lastPage}
              total={totalCount}
              onPageChange={handlePageChange}
              isLoading={isLoading}
            />
          )}
        </div>
      </div>
    </div>
  );
}

export default function ShopPage() {
  return (
    <Suspense
      fallback={
        <div className="max-w-7xl mx-auto p-12 text-center text-xs text-neutral-400">
          Loading catalog...
        </div>
      }
    >
      <ShopContent />
    </Suspense>
  );
}
