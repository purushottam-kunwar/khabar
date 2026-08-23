// ---------------------------------------------------------------------------
// Where sections appear.
//
// Presentation config, deliberately not content: the database records what a
// section *is* (title, order, whether it is virtual) but not where the design
// chooses to surface it. The nav is a shorter list than the home page, and
// neither is simply "every category", so this cannot be derived from the API.
//
// Titles still come from the API — only the choice and order of slugs is here.
// ---------------------------------------------------------------------------

/** Sections shown down the home page, in order. */
export const HOME_SECTIONS = ["latest", "national", "information", "focus"];

/** Sections in the header and the mobile drawer. */
export const NAV_SECTIONS = [
  "national",
  "entertainment",
  "opinion",
  "automobiles",
  "business",
  "share-market",
  "sports",
];
