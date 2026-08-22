export default function ContactPage() {
  return (
    <div className="mx-auto bg-white shadow-sm p-6">
      <h1 className="font-mukta font-bold text-3xl text-gray-700 mb-3">Contact Us</h1>
      <hr className="mb-3" />
      <div className="font-mukta prose-lg text-gray-600 space-y-4">
        <p>
          Khabar is a demo project rather than a working newsroom, so there is no desk to reach and
          no contact form wired up behind this page.
        </p>

        <p>
          It is here because a news portal needs one, and because it exercises the static-page side
          of the content model alongside the database-driven article pages.
        </p>

        <p>
          If you are looking at the code and want to get in touch about it, the repository itself is
          the right place — open an issue there.
        </p>
      </div>
    </div>
  );
}
