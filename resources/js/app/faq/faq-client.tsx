"use client";

import React, { useState } from "react";
import { Breadcrumb } from "@/components/ui/breadcrumb";
import { ChevronDown, Search, MessageCircle, HelpCircle } from "lucide-react";
import Link from "next/link";
import { FaqData } from "@/services/cms.service";

interface FaqClientProps {
  initialFaqs: FaqData[];
}

export function FaqClient({ initialFaqs }: FaqClientProps) {
  const [faqs] = useState<FaqData[]>(initialFaqs || []);
  const [activeCategory, setActiveCategory] = useState<string>("all");
  const [searchQuery, setSearchQuery] = useState("");
  const [openIdx, setOpenIdx] = useState<number | null>(0);

  const categories = [
    { id: "all", label: "All Questions" },
    { id: "shipping", label: "Shipping & Delivery" },
    { id: "returns", label: "Returns & Exchanges" },
    { id: "sizing", label: "Sizing & Care" },
    { id: "orders", label: "Orders & Payments" },
  ];

  const filteredFaqs = faqs.filter((faq) => {
    const matchesCategory =
      activeCategory === "all" ||
      faq.category.toLowerCase() === activeCategory.toLowerCase() ||
      (activeCategory === "orders" && (faq.category === "payment" || faq.category === "orders"));
    const matchesSearch =
      faq.question.toLowerCase().includes(searchQuery.toLowerCase()) ||
      faq.answer.toLowerCase().includes(searchQuery.toLowerCase());
    return matchesCategory && matchesSearch;
  });

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-14 space-y-12">
      <Breadcrumb items={[{ label: "Home", href: "/" }, { label: "Help & FAQ" }]} />

      <div className="text-center max-w-xl mx-auto space-y-3">
        <h1 className="text-3xl sm:text-4xl font-black text-neutral-900 tracking-tight">
          Frequently Asked Questions
        </h1>
        <p className="text-xs sm:text-sm text-neutral-500">
          Everything you need to know about our organic fabrics, shipping speeds, and effortless returns.
        </p>

        {/* Search */}
        <div className="relative max-w-md mx-auto pt-2">
          <Search className="w-4 h-4 text-neutral-400 absolute left-4 top-1/2 -translate-y-1/2" />
          <input
            type="text"
            placeholder="Search questions (e.g. shipping, returns, sizing)..."
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
            className="w-full h-11 pl-11 pr-4 text-xs bg-white border border-neutral-300 rounded-full focus:outline-none focus:ring-2 focus:ring-neutral-900"
          />
        </div>
      </div>

      {/* Category Pills */}
      <div className="flex justify-center gap-2 flex-wrap">
        {categories.map((cat) => (
          <button
            key={cat.id}
            onClick={() => {
              setActiveCategory(cat.id);
              setOpenIdx(0);
            }}
            className={`px-4 py-2 text-xs font-semibold rounded-full border transition-all cursor-pointer ${
              activeCategory === cat.id
                ? "bg-neutral-900 text-white border-neutral-900"
                : "bg-white text-neutral-700 border-neutral-200 hover:border-neutral-400"
            }`}
          >
            {cat.label}
          </button>
        ))}
      </div>

      {/* Accordion List */}
      <div className="space-y-3 max-w-4xl mx-auto">
        {faqs.length === 0 ? (
          <div className="py-16 text-center bg-white rounded-3xl border border-neutral-200 space-y-3 p-8">
            <HelpCircle className="w-10 h-10 text-neutral-300 mx-auto" />
            <h3 className="text-sm font-bold text-neutral-900">No Questions Published Yet</h3>
            <p className="text-xs text-neutral-500 max-w-md mx-auto">
              Our support articles are currently being staged. Please contact our client concierge team below for immediate assistance.
            </p>
          </div>
        ) : filteredFaqs.length === 0 ? (
          <div className="py-12 text-center text-xs text-neutral-500">
            No questions matched your search criteria. Contact our client concierge for instant help.
          </div>
        ) : (
          filteredFaqs.map((faq, i) => {
            const isOpen = openIdx === i;
            return (
              <div
                key={faq.id || i}
                className="bg-white rounded-2xl border border-neutral-200/80 overflow-hidden shadow-2xs transition-all"
              >
                <button
                  onClick={() => setOpenIdx(isOpen ? null : i)}
                  className="w-full flex items-center justify-between p-5 text-left text-xs sm:text-sm font-bold text-neutral-900 cursor-pointer"
                >
                  <div className="flex items-center gap-2 pr-4">
                    <span className="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-neutral-100 text-neutral-600">
                      {faq.category}
                    </span>
                    <span>{faq.question}</span>
                  </div>
                  <ChevronDown
                    className={`w-4 h-4 text-neutral-500 shrink-0 transition-transform ${
                      isOpen ? "rotate-180" : ""
                    }`}
                  />
                </button>
                {isOpen && (
                  <div className="px-5 pb-5 text-xs text-neutral-600 leading-relaxed border-t border-neutral-100 pt-3">
                    {faq.answer}
                  </div>
                )}
              </div>
            );
          })
        )}
      </div>

      {/* Contact Concierge CTA */}
      <div className="p-8 rounded-3xl bg-neutral-100/80 border border-neutral-200 text-center space-y-3 max-w-4xl mx-auto">
        <MessageCircle className="w-8 h-8 text-neutral-700 mx-auto" />
        <h3 className="text-base font-bold text-neutral-900">Still have questions?</h3>
        <p className="text-xs text-neutral-600 max-w-sm mx-auto">
          Our client concierge team is ready to assist with sizing advice or special orders.
        </p>
        <Link
          href="/contact"
          className="inline-flex items-center justify-center px-6 py-2.5 rounded-full bg-neutral-900 text-white text-xs font-semibold hover:bg-neutral-800 transition-colors"
        >
          Contact Customer Care
        </Link>
      </div>
    </div>
  );
}
