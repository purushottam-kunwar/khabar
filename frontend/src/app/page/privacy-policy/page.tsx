export default function PrivacyPolicyPage() {
  return (
    <div className="mx-auto bg-white shadow-sm p-6">
      <h1 className="font-mukta font-bold text-3xl text-gray-700 mb-3">Privacy Policy</h1>
      <hr className="mb-3" />
      <div className="font-mukta prose-lg text-gray-600 space-y-4">
        <p>
          Khabar is a demonstration project. It has no analytics, no advertising network, no
          newsletter and no user accounts on the public site, so in its deployed form it collects
          nothing about the people who read it.
        </p>

        <h2 className="font-semibold text-xl text-gray-700">What a real deployment would collect</h2>
        <p>
          Standard web server logs record an IP address, a user agent and the path requested. An
          outlet running this software would typically keep those briefly for security and
          capacity planning, and would need to say so here.
        </p>

        <h2 className="font-semibold text-xl text-gray-700">Cookies</h2>
        <p>
          The public site sets no cookies of its own. The editorial back end sets a session cookie
          for signed-in staff, which is required for it to work at all.
        </p>

        <h2 className="font-semibold text-xl text-gray-700">Third parties</h2>
        <p>
          No third-party scripts, embeds or trackers are loaded. Fonts are self-hosted rather than
          fetched from a font CDN, so reading the site contacts no one but the site.
        </p>

        <p className="text-sm text-gray-500 border-l-4 border-red-600 pl-4">
          This is sample policy text for a demo project, not legal advice or a binding policy.
        </p>
      </div>
    </div>
  );
}
