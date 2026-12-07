import React from "react";
import { notFound } from "next/navigation";
import { Metadata } from "next";
import { CmsService } from "@/services/cms.service";
import { Breadcrumb } from "@/components/ui/breadcrumb";
import { sanitizeHtml } from "@/lib/sanitize";

interface PageProps {
  params: Promise<{ slug: string }>;
}

export const dynamic = "force-dynamic";
export const revalidate = 0; // Fresh CMS data on request

export async function generateMetadata({ params }: PageProps): Promise<Metadata> {
  const { slug } = await params;
  const page = await CmsService.getPage(slug);

  if (!page) {
    return {
      title: "Page Not Found | WearDay Atelier",
      description: "The requested editorial document or policy page could not be located.",
    };
  }

  const title = page.metaTitle || page.title;
  const description = page.metaDescription || page.excerpt || `${page.title} — Official WearDay Store Information`;

  return {
    title: `${title} | WearDay`,
    description,
    openGraph: {
      title: `${title} | WearDay`,
      description,
      type: "article",
    },
    twitter: {
      card: "summary",
      title: `${title} | WearDay`,
      description,
    },
  };
}

export default async function DynamicCmsPage({ params }: PageProps) {
  const { slug } = await params;
  const page = await CmsService.getPage(slug);

  if (!page) {
    notFound();
  }

  const cleanContent = sanitizeHtml(page.content);

  return (
    <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-14 space-y-8">
      <Breadcrumb
        items={[
          { label: "Home", href: "/" },
          { label: page.title },
        ]}
      />

      <header className="space-y-3 border-b border-neutral-200/80 pb-6">
        <span className="text-[11px] font-bold uppercase tracking-widest text-neutral-400">
          WearDay Atelier • Information
        </span>
        <h1 className="text-3xl sm:text-5xl font-black text-neutral-900 tracking-tight leading-tight">
          {page.title}
        </h1>
        {page.excerpt && (
          <p className="text-sm sm:text-base text-neutral-600 leading-relaxed max-w-2xl pt-1">
            {page.excerpt}
          </p>
        )}
      </header>

      {/* Summernote HTML Body */}
      <article
        className="prose prose-neutral max-w-none text-xs sm:text-sm text-neutral-800 leading-relaxed space-y-4 pt-2"
        dangerouslySetInnerHTML={{ __html: cleanContent }}
      />
    </div>
  );
}
