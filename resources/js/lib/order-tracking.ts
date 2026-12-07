import { ORDER_STATUS_DETAILS, ORDER_TIMELINE_STAGES } from "@/constants";
import type { Order } from "@/types/order";

export interface OrderTrackingState {
  isLinear: boolean;
  currentStageIndex: number;
  totalStages: number;
  stageBadge: string;
  statusLabel: string;
  nonLinearNotice: {
    tone: "rose" | "amber" | "neutral";
    title: string;
    description: string;
  } | null;
}

function formatFallbackStatus(raw: string): string {
  return raw
    .trim()
    .replace(/[_-]+/g, " ")
    .replace(/\b\w/g, (c) => c.toUpperCase());
}

export function getOrderTrackingState(
  order: Pick<Order, "status" | "paymentStatus" | "notes"> & { cancellationReason?: string }
): OrderTrackingState {
  const status = typeof order.status === "string" ? order.status.trim().toLowerCase() : "";
  const totalStages = ORDER_TIMELINE_STAGES.length;
  const stageIndex = ORDER_TIMELINE_STAGES.indexOf(status as (typeof ORDER_TIMELINE_STAGES)[number]);
  const details = (ORDER_STATUS_DETAILS as Record<string, { label: string }>)[status];

  if (stageIndex !== -1) {
    const isRefunded = order.paymentStatus === "refunded" || order.paymentStatus === "partially_refunded";
    return {
      isLinear: true,
      currentStageIndex: stageIndex,
      totalStages,
      stageBadge: `Stage ${stageIndex + 1} of ${totalStages}`,
      statusLabel: details?.label || formatFallbackStatus(status),
      nonLinearNotice: isRefunded
        ? {
            tone: "neutral",
            title: order.paymentStatus === "refunded" ? "Order Refunded" : "Partial Refund Issued",
            description: "A refund has been recorded against this order's payment.",
          }
        : null,
    };
  }

  if (status === "cancelled") {
    const refundedNote =
      order.paymentStatus === "refunded"
        ? " Your payment has been refunded."
        : order.paymentStatus === "partially_refunded"
          ? " A partial refund has been processed."
          : "";
    return {
      isLinear: false,
      currentStageIndex: -1,
      totalStages,
      stageBadge: "Order Cancelled",
      statusLabel: details?.label || "Cancelled",
      nonLinearNotice: {
        tone: "rose",
        title: "Order Cancelled",
        description: `This order was cancelled and is no longer progressing through fulfillment.${refundedNote}`,
      },
    };
  }

  if (status === "payment_received_stock_unavailable") {
    return {
      isLinear: false,
      currentStageIndex: -1,
      totalStages,
      stageBadge: "Stock Review Required",
      statusLabel: details?.label || "Payment Received (Stock Review)",
      nonLinearNotice: {
        tone: "amber",
        title: "Payment Verified — Stock Review in Progress",
        description:
          "Your payment was received, but reserved stock expired before confirmation. Our support team is reviewing availability.",
      },
    };
  }

  const label = status ? formatFallbackStatus(status) : "Status Unavailable";
  return {
    isLinear: false,
    currentStageIndex: -1,
    totalStages,
    stageBadge: "Status Update",
    statusLabel: label,
    nonLinearNotice: {
      tone: "neutral",
      title: `Current Status: ${label}`,
      description: "Live linear stage progression is unavailable for this status. Review the recorded event history below.",
    },
  };
}
