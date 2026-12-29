// Keep the styled placeholder underneath if a thumbnail fails, even before defer runs.
(() => {
  "use strict";
  for (const image of document.querySelectorAll("img.book-cover-image, img.wishlist-cover")) {
    image.addEventListener("error", () => image.remove(), { once: true });
    if (image.complete && image.naturalWidth === 0) image.remove();
  }
})();
