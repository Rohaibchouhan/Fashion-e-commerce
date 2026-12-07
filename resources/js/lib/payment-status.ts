export type PaymentBadgeTone = "emerald" | "amber" | "rose" | "blue" | "neutral";

export interface PaymentStatusDisplay {
  normalizedStatus: string;
  badgeLabel: string;
  shortLabel: string;
  amountLabel: string;
  step2Tag: string;
  step2Title: string;
  step2Description: string;
  tone: PaymentBadgeTone;
  isPaid: boolean;
}

function formatUnknownLabel(raw: string): string {
  return raw
    .trim()
    .replace(/[_-]+/g, " ")
    .replace(/\b\w/g, (c) => c.toUpperCase());
}

export function getPaymentStatusDisplay(rawStatus?: string | null): PaymentStatusDisplay {
  const normalized = typeof rawStatus === "string" ? rawStatus.trim().toLowerCase() : "";

  switch (normalized) {
    case "paid":
    case "completed":
      return {
        normalizedStatus: normalized,
        badgeLabel: "Order Confirmed • Payment Paid",
        shortLabel: "Paid",
        amountLabel: "Amount Paid",
        step2Tag: "Step 2 • Completed",
        step2Title: "Payment Confirmed",
        step2Description: "Your payment has been verified and settled.",
        tone: "emerald",
        isPaid: true,
      };

    case "authorized":
      return {
        normalizedStatus: normalized,
        badgeLabel: "Order Placed • Payment Authorized",
        shortLabel: "Authorized",
        amountLabel: "Authorized Amount",
        step2Tag: "Step 2 • Authorized",
        step2Title: "Payment Authorized",
        step2Description: "Funds are authorized and awaiting final capture.",
        tone: "blue",
        isPaid: false,
      };

    case "awaiting_verification":
    case "processing":
      return {
        normalizedStatus: normalized,
        badgeLabel: "Order Placed • Awaiting Verification",
        shortLabel: "Awaiting Verification",
        amountLabel: "Payable Amount",
        step2Tag: "Step 2 • Current",
        step2Title: "Payment Verification",
        step2Description: "Your payment is being processed or verified by our team.",
        tone: "amber",
        isPaid: false,
      };

    case "pending":
      return {
        normalizedStatus: normalized,
        badgeLabel: "Order Placed • Payment Pending",
        shortLabel: "Pending Payment",
        amountLabel: "Payable Amount",
        step2Tag: "Step 2 • Current",
        step2Title: "Payment Verification",
        step2Description: "Payment instructions sent to your email. Status will update once settled.",
        tone: "amber",
        isPaid: false,
      };

    case "failed":
      return {
        normalizedStatus: normalized,
        badgeLabel: "Action Required • Payment Failed",
        shortLabel: "Payment Failed",
        amountLabel: "Amount Due",
        step2Tag: "Step 2 • Failed",
        step2Title: "Payment Unsuccessful",
        step2Description: "Your payment could not be completed. Please retry payment from your order details page.",
        tone: "rose",
        isPaid: false,
      };

    case "cancelled":
    case "canceled":
      return {
        normalizedStatus: "cancelled",
        badgeLabel: "Order Update • Payment Cancelled",
        shortLabel: "Payment Cancelled",
        amountLabel: "Order Total",
        step2Tag: "Step 2 • Cancelled",
        step2Title: "Payment Cancelled",
        step2Description: "Payment was cancelled before completion. No funds were captured.",
        tone: "neutral",
        isPaid: false,
      };

    case "refunded":
      return {
        normalizedStatus: normalized,
        badgeLabel: "Order Update • Payment Refunded",
        shortLabel: "Refunded",
        amountLabel: "Refunded Total",
        step2Tag: "Step 2 • Refunded",
        step2Title: "Payment Refunded",
        step2Description: "The payment for this order has been refunded.",
        tone: "neutral",
        isPaid: false,
      };

    case "partially_refunded":
      return {
        normalizedStatus: normalized,
        badgeLabel: "Order Update • Partially Refunded",
        shortLabel: "Partially Refunded",
        amountLabel: "Order Total",
        step2Tag: "Step 2 • Partial Refund",
        step2Title: "Partially Refunded",
        step2Description: "A partial refund has been processed for this order.",
        tone: "neutral",
        isPaid: false,
      };

    default: {
      const label = normalized ? formatUnknownLabel(normalized) : "Status Unavailable";
      return {
        normalizedStatus: normalized || "unknown",
        badgeLabel: normalized ? `Order Placed • ${label}` : "Order Placed • Payment Status Unavailable",
        shortLabel: label,
        amountLabel: "Order Total",
        step2Tag: "Step 2 • Pending Check",
        step2Title: "Payment Status Check",
        step2Description: "View your order details page for the latest payment status.",
        tone: "neutral",
        isPaid: false,
      };
    }
  }
}
