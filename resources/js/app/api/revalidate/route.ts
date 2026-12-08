import { revalidateTag } from "next/cache";
import { NextRequest, NextResponse } from "next/server";

export async function POST(request: NextRequest) {
  try {
    const authHeader = request.headers.get("x-revalidate-secret") || request.headers.get("authorization");
    const secretParam = request.nextUrl.searchParams.get("secret");
    const providedSecret = authHeader?.replace(/^Bearer\s+/i, "") || secretParam;

    const expectedSecret = process.env.REVALIDATION_SECRET;

    if (!expectedSecret || providedSecret !== expectedSecret) {
      return NextResponse.json(
        { success: false, message: "Unauthorized: Invalid or missing revalidation secret token." },
        { status: 401 }
      );
    }

    let tag = "footer-pages";
    try {
      const body = await request.json();
      if (body?.tag) {
        tag = String(body.tag);
      }
    } catch {
      const paramTag = request.nextUrl.searchParams.get("tag");
      if (paramTag) {
        tag = paramTag;
      }
    }

    // Invalidate the cache for the given tag immediately
    revalidateTag(tag, { expire: 0 });

    return NextResponse.json({
      success: true,
      revalidated: true,
      tag,
      now: Date.now(),
    });
  } catch (error: unknown) {
    const errMsg = error instanceof Error ? error.message : "Revalidation failed.";
    console.error("[Revalidate API Error]", error);
    return NextResponse.json(
      { success: false, message: errMsg },
      { status: 500 }
    );
  }
}
