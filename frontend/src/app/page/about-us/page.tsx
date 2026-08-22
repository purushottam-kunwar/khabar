export default function AboutUsPage() {
  return (
    <div className="mx-auto bg-white shadow-sm p-6">
      <h1 className="font-mukta font-bold text-3xl text-gray-700 mb-3">About Us</h1>
      <hr className="mb-3" />
      <div className="font-mukta prose-lg text-gray-600 space-y-4">
        <p>
          Khabar (खबर) is a demonstration news portal. It exists to show a complete publishing
          stack end to end — a Next.js reading experience on the front, a Laravel and Filament
          newsroom on the back — rather than to report the news.
        </p>

        <p>
          The site is organised the way a general-interest Nepali outlet would be: national news,
          essential public notices such as holidays and traffic restrictions, business and share
          market coverage, entertainment, sport, and signed opinion. Every section is driven by the
          same content model, so adding a desk is a database row rather than a code change.
        </p>

        <p className="text-sm text-gray-500 border-l-4 border-red-600 pl-4">
          Khabar is not a registered media company and publishes no real journalism. Every article,
          byline and quotation on this site is sample content written to exercise the software.
        </p>
      </div>
    </div>
  );
}
