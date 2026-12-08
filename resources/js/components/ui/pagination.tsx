import React from "react";
import { ChevronLeft, ChevronRight } from "lucide-react";

interface PaginationProps {
  currentPage: number;
  lastPage: number;
  total?: number;
  onPageChange: (page: number) => void;
  isLoading?: boolean;
}

export const Pagination: React.FC<PaginationProps> = ({
  currentPage,
  lastPage,
  total,
  onPageChange,
  isLoading = false,
}) => {
  if (!Number.isFinite(lastPage) || lastPage <= 1) {
    return null;
  }

  const safeCurrent = Math.min(Math.max(1, currentPage), lastPage);
  const pages: number[] = [];
  for (let p = 1; p <= lastPage; p += 1) {
    if (p === 1 || p === lastPage || Math.abs(p - safeCurrent) <= 1) {
      pages.push(p);
    }
  }

  return (
    <nav
      aria-label="Pagination"
      className="mt-10 pt-6 border-t border-neutral-200/80 flex flex-col sm:flex-row items-center justify-between gap-4"
    >
      <div className="text-xs text-neutral-500">
        Page <strong className="text-neutral-900">{safeCurrent}</strong> of{" "}
        <strong className="text-neutral-900">{lastPage}</strong>
        {typeof total === "number" ? ` (${total} total)` : ""}
      </div>

      <div className="flex items-center gap-1.5">
        <button
          type="button"
          onClick={() => onPageChange(safeCurrent - 1)}
          disabled={isLoading || safeCurrent <= 1}
          aria-label="Previous page"
          className="h-9 px-3 rounded-full border border-neutral-200 bg-white text-xs font-semibold text-neutral-700 hover:border-neutral-400 disabled:opacity-40 disabled:cursor-not-allowed inline-flex items-center gap-1 cursor-pointer"
        >
          <ChevronLeft className="w-3.5 h-3.5" />
          <span>Previous</span>
        </button>

        {pages.map((p, idx) => {
          const prev = pages[idx - 1];
          const showEllipsis = prev !== undefined && p - prev > 1;
          return (
            <React.Fragment key={p}>
              {showEllipsis && (
                <span className="px-1.5 text-xs text-neutral-400" aria-hidden="true">
                  ...
                </span>
              )}
              <button
                type="button"
                onClick={() => onPageChange(p)}
                disabled={isLoading || p === safeCurrent}
                aria-current={p === safeCurrent ? "page" : undefined}
                className={`w-9 h-9 rounded-full text-xs font-bold transition-colors cursor-pointer disabled:cursor-default ${
                  p === safeCurrent
                    ? "bg-neutral-900 text-white"
                    : "bg-white text-neutral-700 border border-neutral-200 hover:border-neutral-400"
                }`}
              >
                {p}
              </button>
            </React.Fragment>
          );
        })}

        <button
          type="button"
          onClick={() => onPageChange(safeCurrent + 1)}
          disabled={isLoading || safeCurrent >= lastPage}
          aria-label="Next page"
          className="h-9 px-3 rounded-full border border-neutral-200 bg-white text-xs font-semibold text-neutral-700 hover:border-neutral-400 disabled:opacity-40 disabled:cursor-not-allowed inline-flex items-center gap-1 cursor-pointer"
        >
          <span>Next</span>
          <ChevronRight className="w-3.5 h-3.5" />
        </button>
      </div>
    </nav>
  );
};
