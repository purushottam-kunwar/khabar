// ---------------------------------------------------------------------------
// Section metadata — SEED DATA ONLY.
//
// Since phase 5 the site reads sections from the API (`src/lib/api.ts`), not
// from here. This file survives as the source `npm run export:content` compiles
// into the Laravel seeder's content.json, so the demo corpus can be reloaded
// from scratch. Editing it changes what a fresh seed produces, nothing that is
// already in the database and nothing the running site renders.
//
// Where sections appear in the design lives in `src/lib/navigation.ts`.
// ---------------------------------------------------------------------------

export type CategorySlug =
  | "national"
  | "information"
  | "focus"
  | "entertainment"
  | "opinion"
  | "automobiles"
  | "business"
  | "share-market"
  | "sports";

export type Category = {
  slug: string;
  title: string;
  nepaliTitle: string;
  description: string;
};

// "latest" is a view over every article rather than a bucket articles belong to.
export const LATEST_SLUG = "latest";

export const categories: Category[] = [
  {
    slug: "latest",
    title: "Latest",
    nepaliTitle: "ताजा अपडेट",
    description: "देशभरका ताजा समाचार र अपडेट एकै ठाउँमा।",
  },
  {
    slug: "national",
    title: "National",
    nepaliTitle: "राष्ट्रिय",
    description: "प्रदेश र स्थानीय तहसहित देशभरका मुख्य समाचार।",
  },
  {
    slug: "information",
    title: "Information",
    nepaliTitle: "अत्यावश्यक जानकारी",
    description: "बिदा, बन्द, निषेधाज्ञा र सेवासम्बन्धी सूचनाहरू।",
  },
  {
    slug: "focus",
    title: "Focus",
    nepaliTitle: "खबर फोकस",
    description: "समाचारभन्दा पर गएर तयार पारिएका खोज र विश्लेषण।",
  },
  {
    slug: "entertainment",
    title: "Entertainment",
    nepaliTitle: "मनोरञ्जन",
    description: "चलचित्र, संगीत र कलाक्षेत्रका गतिविधि।",
  },
  {
    slug: "opinion",
    title: "Opinion",
    nepaliTitle: "विचार",
    description: "सम्पादकीय, विश्लेषण र पाठकका विचार।",
  },
  {
    slug: "automobiles",
    title: "Automobiles",
    nepaliTitle: "अटोमोबाइल",
    description: "सवारीसाधन, इन्धन र यातायातसम्बन्धी समाचार।",
  },
  {
    slug: "business",
    title: "Business",
    nepaliTitle: "अर्थ / व्यापार",
    description: "अर्थतन्त्र, व्यापार र उद्यमशीलताका अपडेट।",
  },
  {
    slug: "share-market",
    title: "Share Market",
    nepaliTitle: "शेयर बजार",
    description: "नेप्से, कारोबार रकम र लगानीसम्बन्धी विश्लेषण।",
  },
  {
    slug: "sports",
    title: "Sports",
    nepaliTitle: "खेलकुद",
    description: "क्रिकेट, फुटबल र अन्य खेलका समाचार।",
  },
];
