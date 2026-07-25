{{-- Shared by blog/show.blade.php's mobile-inline row and sticky sidebar. --}}
<a href="https://twitter.com/intent/tweet?url={{ urlencode(route('blog.show', $article->slug)) }}&text={{ urlencode($article->title) }}"
   target="_blank" rel="noopener" aria-label="Share on X"
   class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-700 text-slate-400 hover:border-blue-500 hover:text-white transition">
    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
</a>
<a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(route('blog.show', $article->slug)) }}"
   target="_blank" rel="noopener" aria-label="Share on Facebook"
   class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-700 text-slate-400 hover:border-blue-500 hover:text-white transition">
    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 12.06C22 6.505 17.523 2 12 2S2 6.505 2 12.06c0 5.02 3.657 9.184 8.438 9.94v-7.03H7.898v-2.91h2.54V9.845c0-2.507 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.242 0-1.63.771-1.63 1.562v1.878h2.773l-.443 2.91h-2.33V22c4.78-.756 8.437-4.92 8.437-9.94z"/></svg>
</a>
<a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(route('blog.show', $article->slug)) }}"
   target="_blank" rel="noopener" aria-label="Share on LinkedIn"
   class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-700 text-slate-400 hover:border-blue-500 hover:text-white transition">
    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 1 1 0-4.124 2.062 2.062 0 0 1 0 4.124zM7.114 20.452H3.558V9h3.556v11.452z"/></svg>
</a>
<a href="https://api.whatsapp.com/send?text={{ urlencode($article->title.' '.route('blog.show', $article->slug)) }}"
   target="_blank" rel="noopener" aria-label="Share on WhatsApp"
   class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-700 text-slate-400 hover:border-blue-500 hover:text-white transition">
    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.04 2c-5.52 0-10 4.48-10 10 0 1.77.46 3.45 1.27 4.9L2 22l5.25-1.38A9.94 9.94 0 0 0 12.04 22c5.52 0 10-4.48 10-10s-4.48-10-10-10zm0 18.13c-1.6 0-3.13-.43-4.46-1.24l-.32-.19-3.12.82.83-3.04-.2-.31A8.1 8.1 0 0 1 3.9 12c0-4.49 3.65-8.13 8.14-8.13S20.18 7.51 20.18 12s-3.65 8.13-8.14 8.13zm4.47-6.09c-.24-.12-1.44-.71-1.66-.79-.22-.08-.39-.12-.55.12-.16.24-.63.79-.77.95-.14.16-.28.18-.52.06-.24-.12-1.02-.38-1.94-1.2-.72-.64-1.2-1.43-1.35-1.67-.14-.24-.02-.37.11-.49.11-.11.24-.28.36-.42.12-.14.16-.24.24-.4.08-.16.04-.3-.02-.42-.06-.12-.55-1.32-.75-1.8-.2-.48-.4-.42-.55-.42-.14 0-.3-.02-.46-.02s-.42.06-.64.3c-.22.24-.85.83-.85 2.02 0 1.19.87 2.34.99 2.5.12.16 1.71 2.61 4.14 3.66.58.25 1.03.4 1.38.51.58.18 1.11.16 1.53.1.47-.07 1.44-.59 1.64-1.16.2-.57.2-1.06.14-1.16-.06-.1-.22-.16-.46-.28z"/></svg>
</a>
<button type="button"
        onclick="navigator.clipboard.writeText('{{ route('blog.show', $article->slug) }}').then(() => { this.dataset.copied = '1'; setTimeout(() => delete this.dataset.copied, 1500); })"
        aria-label="Copy link"
        class="relative flex h-8 w-8 items-center justify-center rounded-lg border border-slate-700 text-slate-400 hover:border-blue-500 hover:text-white transition">
    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 010 5.656l-3 3a4 4 0 01-5.656-5.656l1.5-1.5M10.172 13.828a4 4 0 010-5.656l3-3a4 4 0 015.656 5.656l-1.5 1.5"/>
    </svg>
</button>
