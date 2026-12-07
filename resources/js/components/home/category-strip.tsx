"use client";

import React, { useState, useEffect, useRef, useCallback } from "react";
import Image from "next/image";
import Link from "next/link";
import { Sparkles, ArrowRight, ChevronLeft, ChevronRight } from "lucide-react";
import { CategoriesService, Category } from "@/services/categories.service";

export const CategoryStrip: React.FC = () => {
  const [categories, setCategories] = useState<Category[]>([]);
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [imageErrors, setImageErrors] = useState<Record<string, boolean>>({});

  const trackRef = useRef<HTMLDivElement>(null);
  const [canScrollLeft, setCanScrollLeft] = useState<boolean>(false);
  const [canScrollRight, setCanScrollRight] = useState<boolean>(true);
  const [fadeLeftOpacity, setFadeLeftOpacity] = useState<number>(0);
  const [fadeRightOpacity, setFadeRightOpacity] = useState<number>(1);
  const [progressWidth, setProgressWidth] = useState<number>(25);

  // Drag-to-scroll state
  const isDraggingRef = useRef<boolean>(false);
  const startXRef = useRef<number>(0);
  const scrollLeftPosRef = useRef<number>(0);
  const hasMovedRef = useRef<boolean>(false);

  // Fetch dynamic categories from the homepage slider API endpoint
  useEffect(() => {
    let isMounted = true;
    setIsLoading(true);

    CategoriesService.getHomepageSlider()
      .then((data) => {
        if (isMounted) {
          setCategories(data || []);
          setIsLoading(false);
        }
      })
      .catch((err) => {
        console.warn("[CategoryStrip] Error loading dynamic categories:", err);
        if (isMounted) {
          setCategories([]);
          setIsLoading(false);
        }
      });

    return () => {
      isMounted = false;
    };
  }, []);

  const updateScrollState = useCallback(() => {
    const track = trackRef.current;
    if (!track) return;

    const maxScroll = track.scrollWidth - track.clientWidth;
    const currentScroll = track.scrollLeft;

    setCanScrollLeft(currentScroll > 4);
    setCanScrollRight(currentScroll < maxScroll - 4);

    setFadeLeftOpacity(currentScroll > 20 ? 1 : 0);
    setFadeRightOpacity(currentScroll < maxScroll - 20 ? 1 : 0);

    if (maxScroll > 0) {
      const ratio = Math.min(Math.max(currentScroll / maxScroll, 0), 1);
      const percentage = 25 + ratio * 75;
      setProgressWidth(percentage);
    } else {
      setProgressWidth(100);
    }
  }, []);

  useEffect(() => {
    const track = trackRef.current;
    if (!track) return;

    updateScrollState();

    let ticking = false;
    const handleScroll = () => {
      if (!ticking) {
        window.requestAnimationFrame(() => {
          updateScrollState();
          ticking = false;
        });
        ticking = true;
      }
    };

    track.addEventListener("scroll", handleScroll, { passive: true });
    window.addEventListener("resize", updateScrollState);

    return () => {
      track.removeEventListener("scroll", handleScroll);
      window.removeEventListener("resize", updateScrollState);
    };
  }, [categories, updateScrollState]);

  const handleScrollBy = (direction: "left" | "right") => {
    const track = trackRef.current;
    if (!track) return;

    const itemWidth = track.firstElementChild instanceof HTMLElement ? track.firstElementChild.offsetWidth : 112;
    const distance = (itemWidth + 28) * 3;

    track.scrollBy({
      left: direction === "right" ? distance : -distance,
      behavior: "smooth",
    });
  };

  const handleMouseDown = (e: React.MouseEvent<HTMLDivElement>) => {
    const track = trackRef.current;
    if (!track) return;

    isDraggingRef.current = true;
    hasMovedRef.current = false;
    startXRef.current = e.pageX - track.offsetLeft;
    scrollLeftPosRef.current = track.scrollLeft;
  };

  const handleMouseMove = (e: React.MouseEvent<HTMLDivElement>) => {
    if (!isDraggingRef.current) return;
    const track = trackRef.current;
    if (!track) return;

    e.preventDefault();
    const x = e.pageX - track.offsetLeft;
    const walk = (x - startXRef.current) * 1.5;

    if (Math.abs(walk) > 5) {
      hasMovedRef.current = true;
    }

    track.scrollLeft = scrollLeftPosRef.current - walk;
  };

  const handleMouseUpOrLeave = () => {
    isDraggingRef.current = false;
  };

  const handleCardClick = (e: React.MouseEvent) => {
    if (hasMovedRef.current) {
      e.preventDefault();
      hasMovedRef.current = false;
    }
  };

  const handleImageError = (id: string) => {
    setImageErrors((prev) => ({ ...prev, [id]: true }));
  };

  // If loading, render elegant skeleton matching Stitch layout
  if (isLoading) {
    return (
      <section className="w-full py-12 md:py-16 border-b border-zinc-100 bg-white" data-purpose="category-carousel-section">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <header className="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
            <div className="space-y-2">
              <div className="h-3 w-32 bg-zinc-200 rounded animate-pulse" />
              <div className="h-8 w-56 bg-zinc-200 rounded animate-pulse" />
              <div className="h-4 w-72 bg-zinc-100 rounded animate-pulse" />
            </div>
            <div className="flex items-center gap-2">
              <div className="w-10 h-10 rounded-full bg-zinc-100 animate-pulse" />
              <div className="w-10 h-10 rounded-full bg-zinc-100 animate-pulse" />
            </div>
          </header>
          <div className="flex items-center gap-6 sm:gap-8 overflow-hidden py-3">
            {[...Array(8)].map((_, i) => (
              <div key={i} className="flex-shrink-0 flex flex-col items-center w-24 sm:w-28 space-y-3">
                <div className="w-24 h-24 sm:w-28 sm:h-28 rounded-full bg-zinc-100 animate-pulse ring-1 ring-zinc-200/60" />
                <div className="h-3 w-16 bg-zinc-200 rounded animate-pulse" />
              </div>
            ))}
          </div>
        </div>
      </section>
    );
  }

  // If no categories exist, clean empty state (hide cleanly)
  if (categories.length === 0) {
    return null;
  }

  return (
    <section className="w-full py-12 md:py-16 border-b border-zinc-100 bg-white" data-purpose="category-carousel-section">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {/* Section Header with Meta Info & Action Controls */}
        <header className="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
          <div>
            <span className="text-xs uppercase tracking-widest font-semibold text-zinc-400 block mb-1">
              Curation &amp; Essentials
            </span>
            <h2 className="text-2xl sm:text-3xl font-bold tracking-tight text-zinc-950">
              Shop by Category
            </h2>
            <p className="text-sm text-zinc-500 mt-1">
              Curated wardrobe essentials designed for effortless daily layering.
            </p>
          </div>

          <div className="flex items-center gap-3">
            {/* View All Link */}
            <Link
              href="/shop"
              className="text-sm font-medium text-zinc-700 hover:text-black transition-colors flex items-center gap-1 group mr-1"
            >
              <span>View All</span>
              <ArrowRight className="w-4 h-4 transition-transform group-hover:translate-x-0.5" />
            </Link>

            {/* Carousel Controls (< and >) */}
            <div aria-label="Carousel Navigation Buttons" className="flex items-center gap-2" role="group">
              <button
                type="button"
                aria-label="Scroll left"
                onClick={() => handleScrollBy("left")}
                disabled={!canScrollLeft}
                className="w-10 h-10 rounded-full border border-zinc-200 flex items-center justify-center text-zinc-700 bg-white hover:bg-zinc-50 hover:border-zinc-400 active:scale-95 transition-all disabled:opacity-30 disabled:pointer-events-none disabled:border-zinc-200 cursor-pointer"
              >
                <ChevronLeft className="w-4 h-4" />
              </button>
              <button
                type="button"
                aria-label="Scroll right"
                onClick={() => handleScrollBy("right")}
                disabled={!canScrollRight}
                className="w-10 h-10 rounded-full border border-zinc-200 flex items-center justify-center text-zinc-700 bg-white hover:bg-zinc-50 hover:border-zinc-400 active:scale-95 transition-all disabled:opacity-30 disabled:pointer-events-none disabled:border-zinc-200 cursor-pointer"
              >
                <ChevronRight className="w-4 h-4" />
              </button>
            </div>
          </div>
        </header>

        {/* Carousel Container Outer wrapper with edge gradient indicators on desktop */}
        <div className="relative group/track">
          {/* Left Fade Shadow Backdrop (visible when scrolled) */}
          <div
            className="absolute left-0 top-0 bottom-0 w-12 bg-gradient-to-r from-white to-transparent pointer-events-none z-10 transition-opacity duration-300"
            style={{ opacity: fadeLeftOpacity }}
          />
          {/* Right Fade Shadow Backdrop */}
          <div
            className="absolute right-0 top-0 bottom-0 w-12 bg-gradient-to-l from-white to-transparent pointer-events-none z-10 transition-opacity duration-300"
            style={{ opacity: fadeRightOpacity }}
          />

          {/* Carousel Track (Scrollable) */}
          <div
            ref={trackRef}
            id="categoryTrack"
            role="region"
            aria-label="Product categories carousel"
            tabIndex={0}
            onMouseDown={handleMouseDown}
            onMouseMove={handleMouseMove}
            onMouseUp={handleMouseUpOrLeave}
            onMouseLeave={handleMouseUpOrLeave}
            className="hide-scrollbar flex items-center gap-6 sm:gap-8 overflow-x-auto scroll-smooth py-3 px-1 snap-x snap-mandatory cursor-grab active:cursor-grabbing select-none"
            style={{
              scrollbarWidth: "none",
              msOverflowStyle: "none",
            }}
          >
            {categories.map((cat) => {
              const catKey = String(cat.id || cat.slug);
              const hasError = imageErrors[catKey] || !cat.image;

              return (
                <Link
                  key={catKey}
                  href={`/shop?category=${encodeURIComponent(cat.slug)}`}
                  onClick={handleCardClick}
                  data-purpose="category-card"
                  className="category-item flex-shrink-0 flex flex-col items-center group text-center snap-start w-24 sm:w-28 focus:outline-none"
                >
                  <div className="category-ring relative w-24 h-24 sm:w-28 sm:h-28 rounded-full p-1 bg-zinc-100 ring-1 ring-zinc-200/80 group-hover:ring-zinc-900 group-hover:ring-2 transition-all duration-300 group-hover:-translate-y-1 group-hover:scale-[1.03] group-hover:shadow-[0_14px_28px_-6px_rgba(0,0,0,0.12),0_6px_12px_-4px_rgba(0,0,0,0.06)] active:scale-[0.97]">
                    <div className="w-full h-full rounded-full overflow-hidden bg-zinc-100 flex items-center justify-center">
                      {!hasError && cat.image ? (
                        <Image
                          src={cat.image}
                          alt={cat.name}
                          width={112}
                          height={112}
                          unoptimized
                          className="w-full h-full object-cover object-center group-hover:scale-110 transition-transform duration-500"
                          onError={() => handleImageError(catKey)}
                        />
                      ) : (
                        <div className="w-full h-full flex flex-col items-center justify-center bg-zinc-100 text-zinc-400 group-hover:text-zinc-900 group-hover:bg-zinc-200 transition-colors">
                          <Sparkles className="w-6 h-6 stroke-[1.5]" />
                        </div>
                      )}
                    </div>
                  </div>
                  <span className="category-label mt-3 text-xs sm:text-sm font-medium tracking-tight text-zinc-800 transition-colors group-hover:text-black line-clamp-1">
                    {cat.name}
                  </span>
                </Link>
              );
            })}
          </div>
        </div>

        {/* Minimalist Progress Bar Indicator */}
        <div className="mt-6 flex items-center justify-between">
          <div className="w-full max-w-xs h-0.5 bg-zinc-100 rounded-full overflow-hidden">
            <div
              className="h-full bg-zinc-900 transition-all duration-150"
              style={{ width: `${progressWidth}%` }}
            />
          </div>
          <div className="text-[11px] font-medium tracking-wider text-zinc-400 uppercase">
            Swipe or Click to Explore
          </div>
        </div>
      </div>
    </section>
  );
};
