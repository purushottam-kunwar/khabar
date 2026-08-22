"use client";

import Link from "next/link";

export default function Footer() {
  return (
    <footer className="bg-gray-100 py-8 mt-10">
      <div className="max-w-6xl mx-auto px-4 md:px-6 lg:px-0">
        <div className="flex flex-wrap justify-center gap-6">
          <Link
            href="/page/about-us"
            className="text-gray-600 hover:text-red-600 font-mukta"
          >
            About Us
          </Link>
          <Link
            href="/page/privacy-policy"
            className="text-gray-600 hover:text-red-600 font-mukta"
          >
            Privacy Policy
          </Link>
          <Link
            href="/page/advertise-with-us"
            className="text-gray-600 hover:text-red-600 font-mukta"
          >
            Advertise with Us
          </Link>
          <Link
            href="/contact"
            className="text-gray-600 hover:text-red-600 font-mukta"
          >
            Contact Us
          </Link>
        </div>
        <div className="text-center mt-8">
          <p className="text-gray-500 font-mukta text-sm">
            &copy; {new Date().getFullYear()} Khabar
          </p>
          <p className="text-gray-400 font-mukta text-xs mt-3">
            Demo project — Khabar is not a real news outlet and every article here is sample content, not reporting.
          </p>
        </div>
      </div>
    </footer>
  );
}
