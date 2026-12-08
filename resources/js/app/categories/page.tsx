"use client";

import React, { useState, useEffect, useCallback, useRef } from "react";
import Image from "next/image";
import Link from "next/link";
import { Breadcrumb } from "@/components/ui/breadcrumb";
import { Skeleton } from "@/components/ui/skeleton";
import { AlertCircle, ArrowRight, FolderOpen, RefreshCw, Sparkles } from "lucide-react";
import { CategoriesService, Category } from "@/services/categories.service";

export default function CategoriesPage() {
  const [categories, setCategories] = useState<Category[]>([]);
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [error, setError] = useState<string | null>(null);
  const [imageErrors, setImageErrors] = useState<Record<string, boolean>>({});

  const isFetchingRef = useRef<boolean>(false);
  const isMountedRef = useRef<boolean>(true);

  const handleRetry = useCallback(() => {
    if (isFetchingRef.current) return;
    isFetchingRef.current = true;
    setIsLoading(true);
    setError(null);

    CategoriesService.getAll({ flat: true })
      .then((data) => {
        if (!isMountedRef.current) return;
        setCategories(Array.isArray(data) ? data : []);
        setError(null);
      })
      .catch((err) => {
        console.warn("[CategoriesPage] Failed to fetch dynamic categories:", err);
        if (!isMountedRef.current) return;
        setCategories([]);
        setError("Unable to load categories right now. Please check your connection and try again.");
      })
      .finally(() => {
        isFetchingRef.current = false;
        if (isMountedRef.current) {
          setIsLoading(false);
        }
      });
  }, []);

  useEffect(() => {
    isMountedRef.current = true;
    isFetchingRef.current = true;

    CategoriesService.getAll({ flat: true })
      .then((data) => {
        if (!isMountedRef.current) return;
        setCategories(Array.isArray(data) ? data : []);
        setError(null);
      })
      .catch((err) => {
        console.warn("[CategoriesPage] Failed to fetch dynamic categories:", err);
        if (!isMountedRef.current) return;
        setCategories([]);
        setError("Unable to load categories right now. Please check your connection and try again.");
      })
      .finally(() => {
        isFetchingRef.current = false;
        if (isMountedRef.current) {
          setIsLoading(false);
        }
      });

    return () => {
      isMountedRef.current = false;
    };
  }, []);

  const handleImageError = (id: string) => {
    setImageErrors((prev) => ({ ...prev, [id]: true }));
  };

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-10">
      <div>
        <Breadcrumb items={[{ label: "Home", href: "/" }, { label: "Categories" }]} />
        <h1 className="text-2xl sm:text-4xl font-black text-neutral-900 tracking-tight mt-2">
          Shop By Category
        </h1>
        <p className="text-xs sm:text-sm text-neutral-500 mt-1 max-w-lg">
          Browse our curated departments tailored for everyday comfort and modern minimalist living.
        </p>
      </div>

      {isLoading ? (
        <div
          className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6"
          aria-busy="true"
          aria-label="Loading categories"
        >
          {Array.from({ length: 8 }).map((_, idx) => (
            <Skeleton key={idx} className="rounded-3xl aspect-4/5 w-full" />
          ))}
        </div>
      ) : error ? (
        <div
          role="alert"
          className="py-16 px-6 text-center rounded-3xl bg-rose-50/60 border border-rose-200/80 space-y-4"
        >
          <div className="w-14 h-14 rounded-full bg-white border border-rose-200 shadow-xs flex items-center justify-center mx-auto text-rose-600">
            <AlertCircle className="w-7 h-7" />
          </div>
          <div className="space-y-1 max-w-md mx-auto">
            <h2 className="text-base font-bold text-neutral-900">Could not load categories</h2>
            <p className="text-xs text-neutral-600">{error}</p>
          </div>
          <button
            type="button"
            onClick={handleRetry}
            disabled={isLoading}
            className="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-neutral-900 hover:bg-neutral-800 disabled:opacity-50 text-white text-xs font-bold transition-colors cursor-pointer"
          >
            <RefreshCw className="w-3.5 h-3.5" />
            <span>Retry</span>
          </button>
        </div>
      ) : categories.length === 0 ? (
        <div className="py-20 px-6 text-center rounded-3xl bg-neutral-50 border border-neutral-200/70 space-y-4">
          <div className="w-16 h-16 rounded-full bg-white border border-neutral-200 shadow-xs flex items-center justify-center mx-auto text-neutral-400">
            <FolderOpen className="w-8 h-8" />
          </div>
          <div className="space-y-1 max-w-sm mx-auto">
            <h2 className="text-base font-bold text-neutral-900">No categories available yet</h2>
            <p className="text-xs text-neutral-500">
              Our department catalog is currently empty. Check back soon or explore all available pieces in the shop.
            </p>
          </div>
          <Link
            href="/shop"
            className="inline-flex items-center gap-1.5 px-6 py-2.5 rounded-full bg-neutral-900 hover:bg-neutral-800 text-white text-xs font-bold transition-colors"
          >
            <span>Browse Shop</span>
            <ArrowRight className="w-3.5 h-3.5" />
          </Link>
        </div>
      ) : (
        <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
          {categories.map((cat) => {
            const hasError = imageErrors[cat.id] || !cat.image;

            return (
              <Link
                key={cat.id || cat.slug}
                href={`/shop?category=${encodeURIComponent(cat.slug)}`}
                className="group relative rounded-3xl overflow-hidden aspect-4/5 bg-neutral-100 border border-neutral-200/80 shadow-xs flex flex-col justify-end p-5 transition-all duration-300 hover:shadow-lg"
              >
                <div className="absolute inset-0">
                  {!hasError && cat.image ? (
                    <Image
                      src={cat.image}
                      alt={cat.name}
                      fill
                      className="object-cover group-hover:scale-105 transition-transform duration-500"
                      onError={() => handleImageError(String(cat.id))}
                    />
                  ) : (
                    <div className="w-full h-full flex items-center justify-center bg-neutral-800 text-neutral-400">
                      <Sparkles className="w-10 h-10 stroke-[1.5]" />
                    </div>
                  )}
                  <div className="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-transparent" />
                </div>

                <div className="relative z-10 text-white flex items-end justify-between">
                  <div>
                    {typeof cat.itemCount === "number" && (
                      <span className="text-[10px] font-bold uppercase tracking-wider text-neutral-300">
                        {cat.itemCount} Styles
                      </span>
                    )}
                    <h3 className="text-lg font-bold tracking-tight text-white mt-0.5">
                      {cat.name}
                    </h3>
                  </div>

                  <div className="w-8 h-8 rounded-full bg-white/20 backdrop-blur-md flex items-center justify-center text-white group-hover:bg-white group-hover:text-neutral-900 transition-colors">
                    <ArrowRight className="w-4 h-4" />
                  </div>
                </div>
              </Link>
            );
          })}
        </div>
      )}
    </div>
  );
}
