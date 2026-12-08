"use client";

import React, { useEffect, useState } from "react";
import Link from "next/link";
import Image from "next/image";
import { ArrowRight } from "lucide-react";
import { CmsService, BannerData } from "@/services/cms.service";

function isSafeBannerHref(url?: string | null): boolean {
  if (!url) return false;
  const trimmed = url.trim();
  if (trimmed.startsWith("/") && !trimmed.startsWith("//")) return true;
  return /^https?:\/\//i.test(trimmed);
}

const CARD_BG_CLASSES = ["bg-[#faeee5]", "bg-[#dce9f4]", "bg-[#f3f1ec]"];

export const PromoBannerCards: React.FC = () => {
  const [banners, setBanners] = useState<BannerData[]>([]);
  const [isLoaded, setIsLoaded] = useState(false);

  useEffect(() => {
    let active = true;

    CmsService.getBanners("promo_strip")
      .then((data) => {
        if (!active) return;
        const valid = Array.isArray(data)
          ? [...data].sort((a, b) => (a.sortOrder ?? 0) - (b.sortOrder ?? 0))
          : [];
        setBanners(valid);
        setIsLoaded(true);
      })
      .catch(() => {
        if (!active) return;
        setBanners([]);
        setIsLoaded(true);
      });

    return () => {
      active = false;
    };
  }, []);

  // Hide cleanly while loading, on API failure, or when no active promo_strip banners exist
  if (!isLoaded || banners.length === 0) {
    return null;
  }

  return (
    <section className="py-4 sm:py-6 relative" data-testid="promo-banner-cards">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="relative group/section">
          <div className="flex lg:grid lg:grid-cols-3 gap-4 sm:gap-6 overflow-x-auto no-scrollbar scroll-smooth snap-x snap-mandatory py-1">
            {banners.map((banner, idx) => {
              const href = isSafeBannerHref(banner.buttonUrl)
                ? (banner.buttonUrl as string)
                : "/shop";
              const linkText = banner.buttonText || "Shop Now";
              const bgClass = CARD_BG_CLASSES[idx % CARD_BG_CLASSES.length];

              return (
                <div
                  key={banner.id}
                  className={`relative rounded-3xl overflow-hidden ${bgClass} min-h-[220px] sm:min-h-[240px] lg:min-h-[250px] shrink-0 w-[86%] sm:w-[55%] md:w-[45%] lg:w-auto snap-start shadow-xs hover:shadow-md transition-all duration-300 group`}
                >
                  <div className="flex h-full items-stretch justify-between relative z-10">
                    <div className="p-6 sm:p-7 flex flex-col justify-between max-w-[56%] sm:max-w-[55%] z-20">
                      <div className="space-y-2">
                        <h3 className="font-serif text-2xl sm:text-[28px] font-normal sm:font-medium text-neutral-900 leading-[1.12] whitespace-pre-line tracking-tight">
                          {banner.title}
                        </h3>
                        {banner.subtitle && (
                          <p className="text-xs sm:text-[13px] text-neutral-700 font-normal leading-relaxed whitespace-pre-line">
                            {banner.subtitle}
                          </p>
                        )}
                      </div>

                      <Link
                        href={href}
                        className="inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold text-neutral-950 hover:underline mt-4 group-hover:text-black transition-colors"
                      >
                        <span>{linkText}</span>
                        <ArrowRight className="w-3.5 h-3.5 transition-transform duration-300 group-hover:translate-x-1.5" />
                      </Link>
                    </div>

                    <div className="relative w-[48%] sm:w-[48%] h-full shrink-0 flex items-end justify-end overflow-hidden">
                      <div className="relative w-full h-full min-h-[210px]">
                        <Image
                          src={banner.imageDesktop}
                          alt={banner.title}
                          fill
                          sizes="(max-width: 768px) 50vw, (max-width: 1200px) 33vw, 420px"
                          className="object-cover object-center group-hover:scale-105 transition-transform duration-700 ease-out"
                        />
                      </div>
                    </div>
                  </div>

                  <Link
                    href={href}
                    className="absolute inset-0 z-30"
                    aria-label={`${banner.title} - ${linkText}`}
                  />
                </div>
              );
            })}
          </div>
        </div>
      </div>
    </section>
  );
};
