import React from "react";
import { Metadata } from "next";
import { CmsService } from "@/services/cms.service";
import { FaqClient } from "./faq-client";

export const dynamic = "force-dynamic";
export const revalidate = 0; // Fresh CMS data on request

export const metadata: Metadata = {
  title: "Frequently Asked Questions | WearDay Atelier",
  description:
    "Everything you need to know about our organic fabrics, shipping speeds, sizing guides, and effortless returns.",
};

export default async function FAQPage() {
  const faqs = await CmsService.getFaqs();

  return <FaqClient initialFaqs={faqs} />;
}
