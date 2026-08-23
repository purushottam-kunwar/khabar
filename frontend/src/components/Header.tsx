"use client";

import Link from "next/link";
import Image from "next/image";
import React, { useState, useEffect } from "react";
import { Sheet, SheetContent, SheetTrigger } from "@/components/ui/sheet";
import { Button } from "@/components/ui/button";
import { Menu } from "lucide-react";

export type NavItem = { name: string; href: string };

// Passed down from the server layout, which reads section titles from the API —
// a client component cannot fetch them at module scope.
export default function Header({ navigation }: { navigation: NavItem[] }) {
  const [isScrolled, setIsScrolled] = useState(false);

  useEffect(() => {
    const handleScroll = () => {
      setIsScrolled(window.scrollY > 20);
    };

    window.addEventListener("scroll", handleScroll);
    return () => window.removeEventListener("scroll", handleScroll);
  }, []);

  return (
    <header className={`bg-white shadow mb-8 sticky transform transition duration-300 z-20 top-0 ${isScrolled ? 'translate-y-0' : 'translate-y-0'}`}>
      <div className="max-w-6xl mx-auto flex items-center">
        {/* Logo */}
        <Link href="/" className="flex-shrink-0">
          <Image
            src="/images/logo.svg"
            alt="Khabar"
            width={70}
            height={70}
            className="p-2"
          />
        </Link>

        <span className="flex-1"></span>

        {/* Primary Navigation Menu */}
        <nav className="hidden lg:flex items-center">
          {navigation.slice(0, 5).map((item) => (
            <Link
              key={item.name}
              href={item.href}
              className="px-4 py-4 font-medium text-gray-500 text-sm uppercase hover:text-red-600"
            >
              {item.name}
            </Link>
          ))}
        </nav>

        {/* Mobile Navigation */}
        <Sheet>
          <SheetTrigger asChild>
            <Button className="inline-flex px-5 py-4 ml-4 bg-red-600 text-white font-medium text-sm uppercase">
              <Menu className="w-6 h-6" />
            </Button>
          </SheetTrigger>
          <SheetContent className="w-full md:w-72">
            <div className="flex flex-col h-full">
              <div className="pt-8">
                <Link
                  href="/category/latest"
                  className="px-4 py-3 font-medium border-b border-gray-200 text-red-600 text-sm uppercase hover:bg-gray-100 block"
                >
                  Latest
                </Link>
                <nav className="flex flex-col">
                  {navigation.map((item) => (
                    <Link
                      key={item.name}
                      href={item.href}
                      className="px-4 py-3 font-medium border-b border-gray-200 text-gray-500 text-sm uppercase hover:text-red-600 hover:bg-gray-100"
                    >
                      {item.name}
                    </Link>
                  ))}
                </nav>
              </div>
              <div className="px-1 pt-4 bg-gray-50 mt-auto">
                <Link href="/page/about-us" className="inline-block px-3 py-2 font-mukta font-normal text-gray-700 hover:text-red-600">About Us</Link>
                <Link href="/page/privacy-policy" className="inline-block px-3 py-2 font-mukta font-normal text-gray-700 hover:text-red-600">Privacy Policy</Link>
                <Link href="/page/advertise-with-us" className="inline-block px-3 py-2 font-mukta font-normal text-gray-700 hover:text-red-600">Advertise with Us</Link>
                <Link href="/contact" className="inline-block px-3 py-2 font-mukta font-normal text-gray-700 hover:text-red-600">Contact Us</Link>
              </div>
            </div>
          </SheetContent>
        </Sheet>
      </div>
    </header>
  );
}
