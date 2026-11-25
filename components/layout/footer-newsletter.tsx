"use client";

import React, { useState } from "react";
import { ArrowRight, Check } from "lucide-react";

export function FooterNewsletter() {
  const [email, setEmail] = useState("");
  const [subscribed, setSubscribed] = useState(false);

  const handleSubscribe = (e: React.FormEvent) => {
    e.preventDefault();
    if (!email.trim()) return;
    setSubscribed(true);
    setEmail("");
  };

  return (
    <div className="pt-2">
      <h5 className="text-xs font-bold uppercase tracking-wider text-neutral-900 mb-2">
        Join the WearDay Community
      </h5>
      <p className="text-xs text-neutral-500 mb-3">
        Receive 10% off your first purchase plus early access to seasonal capsules.
      </p>

      {subscribed ? (
        <div className="p-3 rounded-2xl bg-emerald-50 text-emerald-800 border border-emerald-200 flex items-center gap-2 text-xs font-semibold">
          <Check className="w-4 h-4 text-emerald-600" />
          <span>Thank you for subscribing! Check your inbox for your welcome code.</span>
        </div>
      ) : (
        <form onSubmit={handleSubscribe} className="flex gap-2 max-w-md">
          <input
            type="email"
            required
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            placeholder="Enter your email address"
            className="flex-1 px-4 py-2.5 text-xs bg-white border border-neutral-300 rounded-full focus:outline-none focus:ring-2 focus:ring-neutral-900"
          />
          <button
            type="submit"
            className="px-5 py-2.5 bg-neutral-900 text-white text-xs font-semibold rounded-full hover:bg-neutral-800 transition-colors flex items-center gap-1 shrink-0 cursor-pointer"
          >
            <span>Subscribe</span>
            <ArrowRight className="w-3.5 h-3.5" />
          </button>
        </form>
      )}
    </div>
  );
}
