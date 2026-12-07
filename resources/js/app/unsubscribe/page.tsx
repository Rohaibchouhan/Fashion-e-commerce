import React, { Suspense } from "react";
import { Metadata } from "next";
import { UnsubscribeClient } from "./unsubscribe-client";

export const metadata: Metadata = {
  title: "Unsubscribe | WearDay Atelier",
  description: "Manage your WearDay newsletter subscription.",
};

export default function UnsubscribePage() {
  return (
    <Suspense
      fallback={
        <div className="min-h-[60vh] flex items-center justify-center px-4">
          <p className="text-sm text-neutral-600">Processing your unsubscribe request...</p>
        </div>
      }
    >
      <UnsubscribeClient />
    </Suspense>
  );
}
