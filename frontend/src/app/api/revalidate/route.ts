import { revalidatePath, revalidateTag } from "next/cache";
import { NextRequest, NextResponse } from "next/server";
import { CACHE_TAGS } from "@/lib/api";

/**
 * Revalidation webhook.
 *
 * Laravel calls this the moment an article's public state changes, so a
 * published story appears immediately rather than waiting out the ISR window.
 *
 * Tags do the real work: purging `articles` invalidates every listing at once —
 * the home page, section pages and related rails all read the same tagged
 * fetches — which is what a single publish actually affects. Paths are purged
 * too, because a tag invalidates cached *data* while a prerendered route also
 * holds a cached *render*.
 */

export const dynamic = "force-dynamic";

type RevalidatePayload = {
  tags?: string[];
  paths?: string[];
};

function isAuthorised(request: NextRequest): boolean {
  const secret = process.env.REVALIDATION_SECRET;

  // Fail closed. An unset secret must not mean "let anyone purge the cache".
  if (!secret) return false;

  const provided = request.headers.get("x-revalidation-secret");
  if (!provided || provided.length !== secret.length) return false;

  // Constant-time-ish: compare every character so a wrong secret does not leak
  // its correct prefix through response timing.
  let mismatch = 0;
  for (let i = 0; i < secret.length; i += 1) {
    mismatch |= secret.charCodeAt(i) ^ provided.charCodeAt(i);
  }

  return mismatch === 0;
}

/** Only tags this app actually issues, so a caller cannot flood the cache. */
function isKnownTag(tag: string): boolean {
  return (
    tag === CACHE_TAGS.articles ||
    tag === CACHE_TAGS.categories ||
    tag.startsWith("article:")
  );
}

export async function POST(request: NextRequest) {
  if (!isAuthorised(request)) {
    return NextResponse.json({ message: "Unauthorised." }, { status: 401 });
  }

  let payload: RevalidatePayload;

  try {
    payload = await request.json();
  } catch {
    return NextResponse.json({ message: "Expected a JSON body." }, { status: 400 });
  }

  const tags = (payload.tags ?? []).filter(isKnownTag);
  // Relative paths only — a caller must not be able to name arbitrary URLs.
  const paths = (payload.paths ?? []).filter(p => typeof p === "string" && p.startsWith("/"));

  for (const tag of tags) revalidateTag(tag);
  for (const path of paths) revalidatePath(path);

  return NextResponse.json({ revalidated: { tags, paths }, at: new Date().toISOString() });
}
