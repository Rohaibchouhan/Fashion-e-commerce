import React from "react";
import Link from "next/link";
import { ShieldCheck, Truck, RefreshCw, Lock } from "lucide-react";
import { APP_CONFIG } from "@/constants";
import { CmsService, FooterMenuData, FooterMenuLink } from "@/services/cms.service";
import { FooterNewsletter } from "./footer-newsletter";

function renderFooterLink(item: FooterMenuLink) {
  const isExternal = /^https?:\/\//i.test(item.url);
  const className = item.is_highlight
    ? "hover:text-neutral-950 transition-colors font-semibold text-rose-600 block"
    : "hover:text-neutral-950 transition-colors block";

  if (isExternal) {
    return (
      <a href={item.url} target="_blank" rel="noopener noreferrer" className={className}>
        {item.label}
      </a>
    );
  }

  return (
    <Link href={item.url} className={className}>
      {item.label}
    </Link>
  );
}

export const Footer: React.FC = async () => {
  let footerMenu: FooterMenuData = { collection: [], help_support: [], policies: [] };

  try {
    footerMenu = await CmsService.getFooterMenu();
  } catch (error) {
    console.warn("[Footer] Error retrieving dynamic footer menu:", error);
  }

  return (
    <footer className="bg-white border-t border-neutral-200 mt-20 pb-16 sm:pb-0">
      {/* Trust Badges Strip (matching reference image) */}
      <div className="border-b border-neutral-200/80 bg-neutral-50/50">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
          <div className="grid grid-cols-2 md:grid-cols-4 gap-6 text-center sm:text-left">
            <div className="flex flex-col sm:flex-row items-center gap-3">
              <div className="w-10 h-10 rounded-full bg-white shadow-xs border border-neutral-200 flex items-center justify-center text-neutral-800 shrink-0">
                <ShieldCheck className="w-5 h-5" />
              </div>
              <div>
                <h4 className="text-xs font-bold text-neutral-900">Great Quality</h4>
                <p className="text-[11px] text-neutral-500 mt-0.5">Loved by thousands of daily wearers</p>
              </div>
            </div>

            <div className="flex flex-col sm:flex-row items-center gap-3">
              <div className="w-10 h-10 rounded-full bg-white shadow-xs border border-neutral-200 flex items-center justify-center text-neutral-800 shrink-0">
                <Truck className="w-5 h-5" />
              </div>
              <div>
                <h4 className="text-xs font-bold text-neutral-900">Everyday Comfort</h4>
                <p className="text-[11px] text-neutral-500 mt-0.5">Designed and tested for real life</p>
              </div>
            </div>

            <div className="flex flex-col sm:flex-row items-center gap-3">
              <div className="w-10 h-10 rounded-full bg-white shadow-xs border border-neutral-200 flex items-center justify-center text-neutral-800 shrink-0">
                <RefreshCw className="w-5 h-5" />
              </div>
              <div>
                <h4 className="text-xs font-bold text-neutral-900">Easy Returns</h4>
                <p className="text-[11px] text-neutral-500 mt-0.5">30-day hassle-free prepaid return portal</p>
              </div>
            </div>

            <div className="flex flex-col sm:flex-row items-center gap-3">
              <div className="w-10 h-10 rounded-full bg-white shadow-xs border border-neutral-200 flex items-center justify-center text-neutral-800 shrink-0">
                <Lock className="w-5 h-5" />
              </div>
              <div>
                <h4 className="text-xs font-bold text-neutral-900">Secure Checkout</h4>
                <p className="text-[11px] text-neutral-500 mt-0.5">256-bit encrypted card & digital wallet</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      {/* Main Footer Content */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10">
          {/* Brand Info & Newsletter */}
          <div className="lg:col-span-2 space-y-4">
            <span className="text-2xl font-black tracking-tight text-neutral-900">
              {APP_CONFIG.name}
            </span>
            <p className="text-xs text-neutral-500 leading-relaxed max-w-sm">
              {APP_CONFIG.description} We curate timeless silhouettes and functional essentials engineered with premium textiles.
            </p>

            <FooterNewsletter />
          </div>

          {/* Collection Links (Central Footer Menu) */}
          <div className="space-y-3">
            <h5 className="text-xs font-bold uppercase tracking-wider text-neutral-900">
              Collections
            </h5>
            {footerMenu.collection.length > 0 ? (
              <ul className="space-y-2 text-xs text-neutral-600">
                {footerMenu.collection.map((item) => (
                  <li key={`${item.id}-${item.url}`}>{renderFooterLink(item)}</li>
                ))}
              </ul>
            ) : (
              <div className="py-1 text-[11px] text-neutral-400" />
            )}
          </div>

          {/* Help & Support Links (Central Footer Menu) */}
          <div className="space-y-3">
            <h5 className="text-xs font-bold uppercase tracking-wider text-neutral-900">
              Help & Support
            </h5>
            {footerMenu.help_support.length > 0 ? (
              <ul className="space-y-2 text-xs text-neutral-600">
                {footerMenu.help_support.map((item) => (
                  <li key={`${item.id}-${item.url}`}>{renderFooterLink(item)}</li>
                ))}
              </ul>
            ) : (
              <div className="py-1 text-[11px] text-neutral-400" />
            )}
          </div>

          {/* Brand Policies (Central Footer Menu) */}
          <div className="space-y-3">
            <h5 className="text-xs font-bold uppercase tracking-wider text-neutral-900">
              Policies
            </h5>
            {footerMenu.policies.length > 0 ? (
              <ul className="space-y-2 text-xs text-neutral-600">
                {footerMenu.policies.map((item) => (
                  <li key={`${item.id}-${item.url}`}>{renderFooterLink(item)}</li>
                ))}
              </ul>
            ) : (
              <div className="py-1 text-[11px] text-neutral-400" />
            )}
          </div>
        </div>

        {/* Bottom Sub-footer */}
        <div className="pt-12 mt-12 border-t border-neutral-100 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-neutral-500">
          <p>© {new Date().getFullYear()} {APP_CONFIG.name} Apparel Inc. All rights reserved.</p>
          <div className="flex items-center gap-4 text-neutral-400">
            <span>Visa</span>
            <span>•</span>
            <span>Mastercard</span>
            <span>•</span>
            <span>American Express</span>
            <span>•</span>
            <span>Apple Pay</span>
            <span>•</span>
            <span>PayPal</span>
          </div>
        </div>
      </div>
    </footer>
  );
};
