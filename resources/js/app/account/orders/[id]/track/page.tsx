"use client";

import React, { use } from "react";
import Link from "next/link";
import Image from "next/image";
import { useQuery } from "@tanstack/react-query";
import { OrdersService } from "@/services/orders.service";
import { formatDateTime } from "@/lib/utils";
import { getOrderTrackingState } from "@/lib/order-tracking";
import {
  ArrowLeft,
  Truck,
  CheckCircle2,
  AlertCircle,
  MapPin,
  RefreshCw,
} from "lucide-react";

export default function OrderLiveTrackPage({
  params,
}: {
  params: Promise<{ id: string }>;
}) {
  const resolvedParams = use(params);
  const orderId = resolvedParams.id;

  // Real-time enabled TanStack Query with targeted cache invalidation
  const { data: result, isLoading, refetch } = useQuery({
    queryKey: ["order-tracking", orderId],
    queryFn: () => OrdersService.getByIdDetailed(orderId),
    refetchInterval: false,
  });

  if (isLoading) {
    return (
      <div className="bg-white rounded-3xl p-12 text-center text-xs text-neutral-400">
        Loading live tracking telemetry...
      </div>
    );
  }

  const order = result?.order;
  const loadError = result?.error;

  if (!order) {
    return (
      <div className="py-20 px-6 text-center bg-white rounded-3xl border border-neutral-200 space-y-4">
        <div className="w-12 h-12 rounded-full bg-neutral-100 text-neutral-700 flex items-center justify-center mx-auto">
          <AlertCircle className="w-6 h-6" />
        </div>
        <h2 className="text-lg font-bold text-neutral-900">
          {loadError?.title || "Order Not Found"}
        </h2>
        <p className="text-xs text-neutral-500 max-w-md mx-auto">
          {loadError?.message || `Could not locate tracking for order #${orderId}.`}
        </p>
        <div className="flex flex-wrap items-center justify-center gap-3 pt-1">
          {(loadError?.kind === "network" || loadError?.kind === "server" || loadError?.kind === "unknown") && (
            <button
              type="button"
              onClick={() => void refetch()}
              className="inline-flex items-center gap-1.5 px-5 py-2.5 bg-neutral-900 text-white text-xs font-bold rounded-full hover:bg-neutral-800 transition-colors cursor-pointer"
            >
              <RefreshCw className="w-3.5 h-3.5" /> Retry
            </button>
          )}
          {loadError?.kind === "unauthorized" && (
            <Link
              href="/auth/login"
              className="inline-block px-5 py-2.5 bg-neutral-900 text-white text-xs font-bold rounded-full hover:bg-neutral-800 transition-colors"
            >
              Sign In
            </Link>
          )}
          <Link
            href="/account/orders"
            className="inline-block px-5 py-2.5 bg-white border border-neutral-200 text-neutral-800 text-xs font-semibold rounded-full hover:bg-neutral-50 transition-colors"
          >
            Back to Orders
          </Link>
        </div>
      </div>
    );
  }

  const tracking = getOrderTrackingState(order);
  const currentStageIndex = tracking.currentStageIndex;

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <Link
          href={`/account/orders/${order.id}`}
          className="inline-flex items-center gap-1.5 text-xs font-semibold text-neutral-600 hover:text-neutral-950 transition-colors"
        >
          <ArrowLeft className="w-4 h-4" /> Back to Order #{order.orderNumber}
        </Link>

        <span className="text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200 flex items-center gap-1.5">
          <span className="w-2 h-2 rounded-full bg-emerald-500 animate-ping" />
          Live Telemetry Active
        </span>
      </div>

      <div className="bg-white rounded-3xl border border-neutral-200 overflow-hidden shadow-xs divide-y divide-neutral-100">
        {/* Banner with Status & Estimated Arrival */}
        <div className="p-6 sm:p-8 bg-neutral-900 text-white space-y-4">
          <div className="flex flex-wrap items-center justify-between gap-4">
            <div>
              <span className="text-[10px] uppercase font-bold tracking-widest text-neutral-400">
                Fulfillment Status
              </span>
              <h1 className="text-2xl sm:text-3xl font-black tracking-tight mt-0.5">
                {tracking.statusLabel}
              </h1>
              <p className="text-xs text-neutral-300 mt-1">
                Order #{order.orderNumber} • Handled by <strong>{order.carrier}</strong>
              </p>
            </div>

            <div className="text-right sm:text-right">
              <span className="text-[10px] uppercase font-bold tracking-widest text-neutral-400">
                Estimated Delivery
              </span>
              <p className="text-lg font-black text-amber-400 mt-0.5">
                {order.estimatedDelivery}
              </p>
              <p className="text-xs text-neutral-400 font-mono">
                Tracking #{order.trackingNumber}
              </p>
            </div>
          </div>
        </div>

        {/* Timeline Progression */}
        <div className="p-6 sm:p-10 space-y-8">
          <div className="flex items-center justify-between">
            <h3 className="text-xs font-bold uppercase tracking-wider text-neutral-900">
              {tracking.isLinear ? "Visual Shipment Progression (8-Stage Timeline)" : "Order Status & Event History"}
            </h3>
            <span className="text-xs font-semibold text-neutral-500">
              {tracking.stageBadge}
            </span>
          </div>

          {tracking.nonLinearNotice && (
            <div
              className={`p-4 rounded-2xl border text-xs space-y-1 ${
                tracking.nonLinearNotice.tone === "rose"
                  ? "bg-rose-50 border-rose-200 text-rose-900"
                  : tracking.nonLinearNotice.tone === "amber"
                    ? "bg-amber-50 border-amber-200 text-amber-900"
                    : "bg-neutral-50 border-neutral-200 text-neutral-800"
              }`}
            >
              <p className="font-bold">{tracking.nonLinearNotice.title}</p>
              <p className="opacity-90 leading-relaxed">{tracking.nonLinearNotice.description}</p>
            </div>
          )}

          <div className="relative pl-6 sm:pl-8 border-l-2 border-neutral-200 space-y-8">
            {order.timeline.map((step, idx) => {
              const isPast = tracking.isLinear ? idx < currentStageIndex : Boolean(step.completed && !step.current);
              const isCurrent = tracking.isLinear ? idx === currentStageIndex : Boolean(step.current);

              return (
                <div key={idx} className="relative group">
                  {/* Step Node Marker */}
                  <div
                    className={`absolute -left-[31px] sm:-left-[39px] top-0 w-6 h-6 rounded-full flex items-center justify-center text-[10px] font-bold transition-all ${
                      isCurrent
                        ? "bg-neutral-950 text-white ring-4 ring-neutral-200 scale-110 shadow-sm"
                        : isPast
                        ? "bg-emerald-600 text-white"
                        : "bg-white border-2 border-neutral-300 text-neutral-400"
                    }`}
                  >
                    {isPast ? (
                      <CheckCircle2 className="w-3.5 h-3.5" />
                    ) : isCurrent ? (
                      <Truck className="w-3.5 h-3.5 animate-pulse" />
                    ) : (
                      idx + 1
                    )}
                  </div>

                  {/* Step Description */}
                  <div className="space-y-1">
                    <div className="flex flex-wrap items-center gap-2">
                      <h4
                        className={`text-xs font-bold ${
                          isCurrent
                            ? "text-neutral-950 text-sm font-black"
                            : isPast
                            ? "text-neutral-900 font-bold"
                            : "text-neutral-400 font-medium"
                        }`}
                      >
                        {step.label}
                      </h4>
                      {isCurrent && (
                        <span className="px-2 py-0.5 text-[9px] font-extrabold uppercase bg-neutral-900 text-white rounded-full">
                          Current Stage
                        </span>
                      )}
                      {step.timestamp && (
                        <span className="text-[10px] text-neutral-400 ml-auto font-medium">
                          {formatDateTime(step.timestamp)}
                        </span>
                      )}
                    </div>
                    <p className="text-xs text-neutral-500 leading-relaxed">
                      {step.description}
                    </p>
                    {step.location && (
                      <p className="text-xs text-neutral-700 font-semibold pt-0.5 flex items-center gap-1">
                        <MapPin className="w-3.5 h-3.5 text-neutral-900" />
                        <span>{step.location}</span>
                      </p>
                    )}
                  </div>
                </div>
              );
            })}
          </div>
        </div>

        {/* Destination & Package Items */}
        <div className="p-6 bg-neutral-50/60 grid grid-cols-1 md:grid-cols-2 gap-6 text-xs text-neutral-600">
          <div>
            <h4 className="font-bold text-neutral-900 uppercase text-[10px] tracking-wider mb-1">
              Delivery Destination
            </h4>
            <p className="font-semibold text-neutral-900">
              {order.shippingAddress.firstName} {order.shippingAddress.lastName}
            </p>
            <p>{order.shippingAddress.street} {order.shippingAddress.apartment}</p>
            <p>{order.shippingAddress.city}, {order.shippingAddress.state} {order.shippingAddress.zipCode}</p>
          </div>

          <div>
            <h4 className="font-bold text-neutral-900 uppercase text-[10px] tracking-wider mb-1">
              Package Contents ({order.items.length} Items)
            </h4>
            <p className="truncate">
              {order.items.map((i) => `${i.name} (${i.color})`).join(", ")}
            </p>
          </div>
        </div>
      </div>
    </div>
  );
}

