"use client";

import React, { useEffect, useState } from "react";
import Link from "next/link";
import {
  Star,
  Heart,
  RotateCcw,
  ShieldCheck,
  Truck,
  Award,
  Sparkles,
  Lock,
  Leaf,
  ArrowRight,
  type LucideIcon,
} from "lucide-react";
import { CmsService, TrustBadgeData } from "@/services/cms.service";

const ICON_MAP: Record<string, LucideIcon> = {
  Star,
  Heart,
  RotateCcw,
  ShieldCheck,
  Truck,
  Award,
  Sparkles,
  Lock,
  Leaf,
};

const DEFAULT_TRUST_ITEMS = [
  {
    icon: "Star",
    title: "Great Quality",
    description: "Loved by thousands",
  },
  {
    icon: "Heart",
    title: "Everyday Comfort",
    description: "Designed for real life",
  },
  {
    icon: "RotateCcw",
    title: "Easy Returns",
    description: "No hassle, ever",
  },
  {
    icon: "ShieldCheck",
    title: "Secure Checkout",
    description: "Shop with confidence",
  },
];

export const CustomerFavoritesTrustBar: React.FC = () => {
  const [badges, setBadges] = useState<TrustBadgeData[]>([]);
  const [sectionTitle, setSectionTitle] = useState("Customer Favorites");

  useEffect(() => {
    let active = true;
    Promise.all([CmsService.getTrustBadges(), CmsService.getHomepageSections()])
      .then(([badgeList, sections]) => {
        if (!active) return;
        if (badgeList.length > 0) {
          setBadges(badgeList);
        }
        const trustSection = sections.trust_badges || sections.customer_favorites;
        if (trustSection?.title) {
          setSectionTitle(trustSection.title);
        }
      })
      .catch(() => {});
    return () => {
      active = false;
    };
  }, []);

  const trustItems =
    badges.length > 0
      ? badges.map((b) => ({
          icon: b.icon,
          title: b.title,
          description: b.description || "",
        }))
      : DEFAULT_TRUST_ITEMS;

  return (
    <section className="py-6 sm:py-8 border-y border-neutral-200/70 bg-neutral-50/50 my-6">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="flex items-center justify-between mb-5">
          <h2 className="text-lg sm:text-xl font-black text-neutral-900 tracking-tight">
            {sectionTitle}
          </h2>
          <Link
            href="/best-sellers"
            className="inline-flex items-center gap-1 text-xs font-bold text-neutral-600 hover:text-neutral-950 transition-colors"
          >
            <span>View all</span>
            <ArrowRight className="w-3.5 h-3.5" />
          </Link>
        </div>

        <div className="grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-6 py-2">
          {trustItems.map((item, index) => {
            const Icon = ICON_MAP[item.icon] || ShieldCheck;
            return (
              <div
                key={index}
                className="flex items-center gap-3.5 p-3 rounded-2xl bg-white border border-neutral-100 shadow-2xs hover:shadow-xs transition-shadow"
              >
                <div className="w-10 h-10 rounded-full bg-neutral-100/80 flex items-center justify-center shrink-0 text-neutral-900">
                  <Icon className="w-5 h-5 stroke-[1.75]" />
                </div>
                <div className="leading-tight">
                  <p className="text-xs sm:text-sm font-bold text-neutral-950">
                    {item.title}
                  </p>
                  {item.description && (
                    <p className="text-[11px] text-neutral-500 font-medium mt-0.5">
                      {item.description}
                    </p>
                  )}
                </div>
              </div>
            );
          })}
        </div>
      </div>
    </section>
  );
};

