<div class="space-y-2 max-w-lg border border-rule p-4 rounded mb-4">
    <h2 class="font-semibold">Add campaigns from the page you are looking at</h2>
    <p class="text-sm">On a project page, click the bookmark to prefill this form. Nothing is fetched by this site: it only reads the page's title, image and canonical link in your browser.</p>
    <p><a href="{{ $bookmarklet }}" class="btn btn-primary" id="bookmarklet" data-bookmarklet data-bookmark-title="Add to Materialistic">Add to Materialistic</a></p>
    <p class="text-xs text-gray-600">To install it, drag this to your bookmarks bar. Clicking it here copies it and shows how to add it by hand.</p>
    <p class="text-sm" data-bookmarklet-status role="status" aria-live="polite"></p>
    <input type="text" value="{{ $bookmarklet }}" readonly hidden data-bookmarklet-code aria-label="Bookmarklet code" class="w-full rounded border border-rule bg-white p-1 font-mono text-xs">
</div>
