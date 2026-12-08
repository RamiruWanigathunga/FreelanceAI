// Forwards every request to the Azure Container App so the site can be reached on a shorter workers.dev address.
const ORIGIN = 'freelanceai.purplepebble-2bb3774b.koreacentral.azurecontainerapps.io';

export default {
  async fetch(request) {
    const url = new URL(request.url);
    const publicHost = url.host;
    url.protocol = 'https:';
    url.host = ORIGIN;
    const response = await fetch(new Request(url, request), { redirect: 'manual' });
    const location = response.headers.get('Location');
    if (location && location.includes(ORIGIN)) {
      const fixed = new Response(response.body, response);
      fixed.headers.set('Location', location.replace(/^https?:\/\/[^/]+/, 'https://' + publicHost));
      return fixed;
    }

    return response;
  },
};
