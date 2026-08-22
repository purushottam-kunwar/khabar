export default function AdvertiseWithUsPage() {
  return (
    <div className="mx-auto bg-white shadow-sm p-6">
      <h1 className="font-mukta font-bold text-3xl text-gray-700 mb-3">Advertise with Us</h1>
      <hr className="mb-3" />
      <div className="font-mukta prose-lg text-gray-600 space-y-4">
        <p>
          A commercial page is part of what makes a news portal a news portal, so Khabar has one —
          but Khabar is a demo project with no audience and nothing to sell.
        </p>

        <p>The placements a real outlet would list here look roughly like this:</p>

        <ul className="list-disc pl-6 space-y-1">
          <li>Display placements across section fronts and article pages</li>
          <li>Sponsored posts and branded content, labelled as such</li>
          <li>Newsletter and social campaigns</li>
          <li>Event and campaign coverage</li>
        </ul>

        <p className="text-sm text-gray-500 border-l-4 border-red-600 pl-4">
          Nothing on this page is a real commercial offer.
        </p>
      </div>
    </div>
  );
}
