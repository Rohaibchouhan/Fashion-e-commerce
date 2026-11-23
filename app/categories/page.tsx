"use client";

import React, { useState, useEffect } from "react";
import Image from "next/image";
import Link from "next/link";
import { CATEGORIES } from "@/constants";
import { Breadcrumb } from "@/components/ui/breadcrumb";
import { ArrowRight, Sparkles } from "lucide-react";
import { CategoriesService, Category } from "@/services/categories.service";

export default function CategoriesPage() {
  const [categories, setCategories] = useState<Category[]>(CATEGORIES);
  const [imageErrors, setImageErrors] = useState<Record<string, boolean>>({});

  useEffect(() => {
    let isMounted = true;

    CategoriesService.getAll({ flat: true })
      .then((data) => {
        if (isMounted && data && data.length > 0) {
          setCategories(data);
        }
      })
      .catch((err) => {
        console.warn("[CategoriesPage] Failed to fetch dynamic categories:", err);
      });

    return () => {
      isMounted = false;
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

      <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
        {categories.map((cat) => {
          const hasError = imageErrors[cat.id] || !cat.image;

          return (
            <Link
              key={cat.id || cat.slug}
              href={`/shop?category=${cat.slug}`}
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
                  <span className="text-[10px] font-bold uppercase tracking-wider text-neutral-300">
                    {cat.itemCount ?? 0} Styles
                  </span>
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
    </div>
  );
}
