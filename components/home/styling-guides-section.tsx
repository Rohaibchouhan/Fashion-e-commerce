"use client";

import React, { useState, useEffect, useRef, useCallback } from "react";
import Image from "next/image";
import Link from "next/link";
import { ArrowRight, ChevronLeft, ChevronRight, Sparkles } from "lucide-react";
import { BlogService, BlogPostData } from "@/services/blog.service";
import { cn } from "@/lib/utils";

export const StylingGuidesSection: React.FC = () => {
  const [guides, setGuides] = useState<BlogPostData[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [imageErrors, setImageErrors] = useState<Record<string, boolean>>({});
  const [activeIndex, setActiveIndex] = useState(0);
  const [visibleCards, setVisibleCards] = useState(3);

  const sliderRef = useRef<HTMLDivElement>(null);
  const isDraggingRef = useRef(false);
  const startXRef = useRef(0);
  const scrollStartRef = useRef(0);
  const dragDistanceRef = useRef(0);

  // Responsive visible card calculation (Desktop: 3, Tablet: 2, Mobile: 1)
  useEffect(() => {
    const updateVisibleCards = () => {
      if (typeof window === "undefined") return;
      if (window.innerWidth >= 1024) {
        setVisibleCards(3);
      } else if (window.innerWidth >= 640) {
        setVisibleCards(2);
      } else {
        setVisibleCards(1);
      }
    };

    updateVisibleCards();
    window.addEventListener("resize", updateVisibleCards);
    return () => window.removeEventListener("resize", updateVisibleCards);
  }, []);

  // Fetch all published styling guides / editorial stories
  useEffect(() => {
    let isMounted = true;

    BlogService.getAll({ limit: 12 })
      .then((data) => {
        if (isMounted) {
          setGuides(data);
          setIsLoading(false);
        }
      })
      .catch((err) => {
        if (isMounted) {
          console.warn("[StylingGuidesSection] Failed to load styling guides:", err);
          setIsLoading(false);
        }
      });

    return () => {
      isMounted = false;
    };
  }, []);

  // Total slides / steps calculation:
  // e.g. 7 guides with 3 visible = 7 - 3 + 1 = 5 slide steps (matching "01 / 05" in reference design)
  const totalSlides = Math.max(1, guides.length > 0 ? guides.length - visibleCards + 1 : 1);

  const handleImageError = (id: string) => {
    setImageErrors((prev) => ({ ...prev, [id]: true }));
  };

  const scrollToIndex = useCallback((index: number) => {
    if (!sliderRef.current) return;
    const container = sliderRef.current;
    const firstCard = container.firstElementChild as HTMLElement | null;
    if (!firstCard) return;

    // Card width + gap (gap-6 is 24px)
    const cardWidth = firstCard.offsetWidth + 24;
    const targetScroll = Math.max(0, Math.min(index * cardWidth, container.scrollWidth - container.clientWidth));

    container.scrollTo({
      left: targetScroll,
      behavior: "smooth",
    });

    setActiveIndex(Math.min(totalSlides - 1, Math.max(0, index)));
  }, [totalSlides]);

  const handlePrev = () => {
    scrollToIndex(Math.max(0, activeIndex - 1));
  };

  const handleNext = () => {
    scrollToIndex(Math.min(totalSlides - 1, activeIndex + 1));
  };

  // Track active card on scroll
  const handleScroll = () => {
    if (!sliderRef.current || isDraggingRef.current) return;
    const container = sliderRef.current;
    const firstCard = container.firstElementChild as HTMLElement | null;
    if (!firstCard) return;

    const cardWidth = firstCard.offsetWidth + 24;
    const scrollPos = container.scrollLeft;
    const newIndex = Math.min(
      totalSlides - 1,
      Math.max(0, Math.round(scrollPos / cardWidth))
    );

    if (newIndex !== activeIndex) {
      setActiveIndex(newIndex);
    }
  };

  // Mouse Drag to Scroll handlers
  const handleMouseDown = (e: React.MouseEvent) => {
    if (!sliderRef.current) return;
    isDraggingRef.current = true;
    dragDistanceRef.current = 0;
    startXRef.current = e.pageX - sliderRef.current.offsetLeft;
    scrollStartRef.current = sliderRef.current.scrollLeft;
  };

  const handleMouseMove = (e: React.MouseEvent) => {
    if (!isDraggingRef.current || !sliderRef.current) return;
    e.preventDefault();
    const x = e.pageX - sliderRef.current.offsetLeft;
    const walk = (x - startXRef.current) * 1.2;
    dragDistanceRef.current = Math.abs(walk);
    sliderRef.current.scrollLeft = scrollStartRef.current - walk;
  };

  const handleMouseUpOrLeave = () => {
    if (!isDraggingRef.current) return;
    isDraggingRef.current = false;
    // Snap to closest slide on drag release
    if (sliderRef.current) {
      const container = sliderRef.current;
      const firstCard = container.firstElementChild as HTMLElement | null;
      if (firstCard) {
        const cardWidth = firstCard.offsetWidth + 24;
        const targetIndex = Math.min(
          totalSlides - 1,
          Math.max(0, Math.round(container.scrollLeft / cardWidth))
        );
        scrollToIndex(targetIndex);
      }
    }
  };

  const handleCardClick = (e: React.MouseEvent) => {
    // If the user was dragging, prevent accidental link click
    if (dragDistanceRef.current > 6) {
      e.preventDefault();
      e.stopPropagation();
    }
  };

  return (
    <section className="py-10 sm:py-14 bg-white">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {/* Top Header: Title, Subtitle, Explore all link, Counter & Prev/Next Arrows */}
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
          <div>
            <h2 className="text-2xl sm:text-3xl font-black text-neutral-900 tracking-tight">
              Styling Guides
            </h2>
            <p className="text-xs sm:text-sm text-neutral-500 mt-1">
              Editorial tips from our creative studio
            </p>
          </div>

          <div className="flex items-center gap-4 sm:gap-6">
            <Link
              href="/blog"
              className="inline-flex items-center gap-1.5 text-xs font-bold text-neutral-800 hover:text-neutral-950 transition-colors"
            >
              <span>Explore all</span>
              <ArrowRight className="w-3.5 h-3.5" />
            </Link>

            {/* Slide Position Counter (e.g. 01 / 05) */}
            <div className="text-xs font-bold text-neutral-900 tracking-wider font-mono">
              {String(activeIndex + 1).padStart(2, "0")} / {String(totalSlides).padStart(2, "0")}
            </div>

            {/* Navigation Buttons: Prev & Next */}
            <div className="flex items-center gap-1.5">
              <button
                type="button"
                onClick={handlePrev}
                disabled={activeIndex === 0}
                aria-label="Previous stories"
                className="w-8 h-8 rounded-full border border-neutral-200/90 bg-white flex items-center justify-center text-neutral-700 hover:border-neutral-900 hover:text-neutral-950 transition-colors disabled:opacity-30 disabled:cursor-not-allowed shadow-2xs cursor-pointer"
              >
                <ChevronLeft className="w-4 h-4 stroke-[2]" />
              </button>

              <button
                type="button"
                onClick={handleNext}
                disabled={activeIndex >= totalSlides - 1}
                aria-label="Next stories"
                className="w-8 h-8 rounded-full border border-neutral-200/90 bg-white flex items-center justify-center text-neutral-700 hover:border-neutral-900 hover:text-neutral-950 transition-colors disabled:opacity-30 disabled:cursor-not-allowed shadow-2xs cursor-pointer"
              >
                <ChevronRight className="w-4 h-4 stroke-[2]" />
              </button>
            </div>
          </div>
        </div>

        {/* Carousel Slider Track */}
        <div className="relative">
          <div
            ref={sliderRef}
            onScroll={handleScroll}
            onMouseDown={handleMouseDown}
            onMouseMove={handleMouseMove}
            onMouseUp={handleMouseUpOrLeave}
            onMouseLeave={handleMouseUpOrLeave}
            className="flex gap-6 overflow-x-auto scroll-smooth snap-x snap-mandatory pb-4 pt-1 px-1 -mx-1 select-none cursor-grab active:cursor-grabbing [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]"
          >
            {isLoading ? (
              // Loading Skeletons
              Array.from({ length: 3 }).map((_, idx) => (
                <div
                  key={idx}
                  className="w-[85vw] sm:w-[calc(50%-12px)] lg:w-[calc((100%-48px)/3)] shrink-0 snap-start bg-white rounded-3xl p-5 border border-neutral-200/80 shadow-xs flex flex-col justify-between animate-pulse space-y-4"
                >
                  <div className="aspect-4/3 w-full rounded-2xl bg-neutral-100" />
                  <div className="space-y-2">
                    <div className="h-3 w-28 bg-neutral-100 rounded" />
                    <div className="h-5 w-3/4 bg-neutral-100 rounded" />
                    <div className="h-3 w-full bg-neutral-100 rounded" />
                    <div className="h-3 w-2/3 bg-neutral-100 rounded" />
                  </div>
                  <div className="pt-4 border-t border-neutral-100 flex items-center justify-between">
                    <div className="h-3 w-16 bg-neutral-100 rounded" />
                    <div className="w-7 h-7 rounded-full bg-neutral-100" />
                  </div>
                </div>
              ))
            ) : guides.length > 0 ? (
              guides.map((guide, idx) => {
                const hasError = imageErrors[guide.id] || !guide.featuredImage;
                const isCurrentActive = idx === activeIndex;

                return (
                  <Link
                    key={guide.id || guide.slug}
                    href={`/blog/${guide.slug}`}
                    onClick={handleCardClick}
                    className="group bg-white rounded-3xl p-5 border border-neutral-200/80 shadow-xs hover:shadow-md transition-all flex flex-col justify-between shrink-0 snap-start select-none w-[85vw] sm:w-[calc(50%-12px)] lg:w-[calc((100%-48px)/3)]"
                  >
                    <div className="space-y-4">
                      {/* Image Thumbnail */}
                      <div className="relative aspect-4/3 w-full rounded-2xl overflow-hidden bg-neutral-100">
                        {!hasError && guide.featuredImage ? (
                          <Image
                            src={guide.featuredImage}
                            alt={guide.title}
                            fill
                            sizes="(max-width: 640px) 85vw, (max-width: 1024px) 50vw, 33vw"
                            className="object-cover group-hover:scale-105 transition-transform duration-500 pointer-events-none"
                            onError={() => handleImageError(guide.id)}
                          />
                        ) : (
                          <div className="w-full h-full bg-neutral-100 flex flex-col items-center justify-center text-neutral-400 group-hover:bg-neutral-200 transition-colors">
                            <Sparkles className="w-8 h-8 stroke-[1.5]" />
                            <span className="text-[11px] font-bold mt-1 text-neutral-500">WD Editorial</span>
                          </div>
                        )}
                      </div>

                      {/* Meta Information & Excerpt */}
                      <div>
                        <span className="text-[10px] font-bold uppercase tracking-wider text-neutral-400">
                          {guide.category || "STYLING GUIDES"} • {guide.readingTime ?? 1} MIN READ
                        </span>
                        <h3 className="text-base sm:text-lg font-bold text-neutral-900 group-hover:text-neutral-700 transition-colors mt-1.5 line-clamp-1">
                          {guide.title}
                        </h3>
                        <p className="text-xs text-neutral-500 line-clamp-2 mt-1.5 leading-relaxed">
                          {guide.excerpt}
                        </p>
                      </div>
                    </div>

                    {/* Card Footer: Read Guide + Arrow Circle Button */}
                    <div className="pt-4 mt-4 flex items-center justify-between border-t border-neutral-100 text-xs font-bold text-neutral-900">
                      <span>Read Guide</span>
                      <div
                        className={cn(
                          "w-7 h-7 sm:w-8 sm:h-8 rounded-full flex items-center justify-center transition-colors",
                          isCurrentActive
                            ? "bg-neutral-900 text-white"
                            : "bg-neutral-100 text-neutral-700 group-hover:bg-neutral-900 group-hover:text-white"
                        )}
                      >
                        <ArrowRight className="w-3.5 h-3.5" />
                      </div>
                    </div>
                  </Link>
                );
              })
            ) : (
              <div className="w-full py-12 text-center text-xs text-neutral-500">
                No stories published yet. Editorial guides from our creative studio will appear here soon.
              </div>
            )}
          </div>
        </div>

        {/* Bottom Bar: Pagination Dash/Dots (Left) and Horizontal Swipe Hint (Right) */}
        <div className="mt-8 flex items-center justify-between">
          {/* Active Dash + Inactive Dots Pagination */}
          <div className="flex items-center gap-1.5">
            {Array.from({ length: totalSlides }).map((_, idx) => (
              <button
                key={idx}
                type="button"
                onClick={() => scrollToIndex(idx)}
                aria-label={`Go to slide ${idx + 1}`}
                className={cn(
                  "h-1 rounded-full transition-all duration-300 cursor-pointer",
                  idx === activeIndex
                    ? "w-6 bg-neutral-900"
                    : "w-1.5 bg-neutral-300 hover:bg-neutral-400"
                )}
              />
            ))}
          </div>

          {/* Swipe Cue */}
         
        </div>
      </div>
    </section>
  );
};
