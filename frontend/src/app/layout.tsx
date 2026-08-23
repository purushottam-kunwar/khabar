import type { Metadata } from "next";
import { Mukta, Poppins } from "next/font/google";
import "./globals.css";
import Header from "@/components/Header";
import Footer from "@/components/Footer";
import SideMenu from "@/components/SideMenu";
import { getCategories } from "@/lib/api";
import { NAV_SECTIONS } from "@/lib/navigation";

const mukta = Mukta({
  subsets: ["devanagari", "latin"],
  weight: ["400", "500", "600", "700"],
  variable: "--font-mukta",
  display: "swap",
});

const poppins = Poppins({
  subsets: ["latin"],
  weight: ["400", "600"],
  variable: "--font-poppins",
  display: "swap",
});

export const metadata: Metadata = {
  title: "Khabar",
  description: "Khabar is a demo news portal covering national news, essential public notices, business, sport and opinion.",
  icons: {
    icon: "/favicon.svg",
  },
};

export default async function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  // Section titles come from the API; which sections appear in the nav, and in
  // what order, is a design decision that lives in the frontend.
  const categories = await getCategories();
  const bySlug = new Map(categories.map(c => [c.slug, c]));

  const navigation = NAV_SECTIONS.flatMap(slug => {
    const category = bySlug.get(slug);
    return category ? [{ name: category.title, href: `/category/${slug}` }] : [];
  });

  return (
    <html lang="en" className={`${mukta.variable} ${poppins.variable}`}>
      <body className="antialiased relative bg-gray-50 overflow-x-hidden">
        <Header navigation={navigation} />
        <main className="max-w-6xl mx-auto px-4 md:px-6 lg:px-0">
          {children}
        </main>
        <Footer />
        <SideMenu />
      </body>
    </html>
  );
}
