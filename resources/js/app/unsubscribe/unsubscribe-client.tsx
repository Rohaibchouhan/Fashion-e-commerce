"use client";

import React, { useEffect, useState } from "react";
import Link from "next/link";
import { useSearchParams } from "next/navigation";
import { NewsletterService } from "@/services/newsletter.service";

type UnsubscribeState = "loading" | "success" | "error";

export function UnsubscribeClient() {
  const searchParams = useSearchParams();
  const token = searchParams.get("token")?.trim() ?? "";

  const [state, setState] = useState<UnsubscribeState>("loading");
  const [message, setMessage] = useState<string>("Processing your unsubscribe request...");

  useEffect(() => {
    let active = true;

    if (!token || !/^[a-f0-9]{64}$/i.test(token)) {
      setState("error");
      setMessage("Invalid or missing unsubscribe token.");
      return;
    }

    NewsletterService.unsubscribe(token)
      .then((res) => {
        if (!active) return;
        setState("success");
        setMessage(res.message);
      })
      .catch((err: unknown) => {
        if (!active) return;
        const msg =
          err instanceof Error && err.message
            ? err.message
            : "Invalid or expired unsubscribe token.";
        setState("error");
        setMessage(msg);
      });

    return () => {
      active = false;
    };
  }, [token]);

  return (
    <div className="min-h-[60vh] flex items-center justify-center px-4 py-16">
      <div className="max-w-md w-full border border-neutral-200 bg-white p-8 text-center space-y-4">
        <h1 className="text-2xl font-serif tracking-tight text-neutral-900">
          {state === "success"
            ? "Unsubscribed"
            : state === "error"
            ? "Unable to Unsubscribe"
            : "Unsubscribing..."}
        </h1>
        <p className="text-sm text-neutral-600">{message}</p>
        {state !== "loading" && (
          <div className="pt-2">
            <Link
              href="/"
              className="inline-block px-6 py-2.5 text-xs uppercase tracking-widest bg-neutral-900 text-white hover:bg-neutral-800 transition-colors"
            >
              Return to Store
            </Link>
          </div>
        )}
      </div>
    </div>
  );
}
