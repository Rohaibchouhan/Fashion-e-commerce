import { ApiError } from "@/services/api-client";

export type ClassifiedErrorKind = "not_found" | "unauthorized" | "network" | "server" | "unknown";

export interface ClassifiedApiError {
  kind: ClassifiedErrorKind;
  status: number | null;
  title: string;
  message: string;
}

export function classifyApiError(err: unknown, resourceLabel = "record"): ClassifiedApiError {
  if (err instanceof ApiError) {
    if (err.isNetworkError || err.isTimeout || err.status === 0 || err.status === 408) {
      return {
        kind: "network",
        status: err.status || 0,
        title: "Connection Problem",
        message: `Unable to reach the server to load this ${resourceLabel}. Please check your connection and try again.`,
      };
    }

    if (err.status === 401 || err.status === 403) {
      return {
        kind: "unauthorized",
        status: err.status,
        title: "Access Restricted",
        message: `You are not authorized to view this ${resourceLabel}, or your session has expired.`,
      };
    }

    if (err.status === 404) {
      return {
        kind: "not_found",
        status: 404,
        title: `${resourceLabel.charAt(0).toUpperCase() + resourceLabel.slice(1)} Not Found`,
        message: `The requested ${resourceLabel} could not be found.`,
      };
    }

    if (err.status >= 500) {
      return {
        kind: "server",
        status: err.status,
        title: "Server Error",
        message: `We encountered a temporary server issue while loading this ${resourceLabel}. Please try again shortly.`,
      };
    }
  }

  return {
    kind: "unknown",
    status: null,
    title: `Unable to Load ${resourceLabel.charAt(0).toUpperCase() + resourceLabel.slice(1)}`,
    message: `Something went wrong while loading this ${resourceLabel}. Please try again.`,
  };
}
