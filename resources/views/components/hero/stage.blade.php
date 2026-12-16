{{--
    Hero block: text on one side, the globe on the other, a strip of figures
    below.

    The globe is drawn by CSS for now. A 3D scene can take its place without
    touching the pages: put a <canvas> inside [data-stage-visual]. It covers
    the drawing, which stays as the picture shown while the scene loads, on
    slow devices and for visitors who asked for less motion. The block keeps
    the same size either way.

    Slots: the text (default), `figures` (up to four .stage-tile).
--}}
@props(['label'])

<section {{ $attributes->merge(['class' => 'stage']) }} aria-label="{{ $label }}">
    <div class="stage-body">
        <div class="stage-visual" data-stage-visual aria-hidden="true"><div class="stage-globe"></div></div>
        <div class="max-w-xl">{{ $slot }}</div>
    </div>

    @isset ($figures)
    <div class="stage-figures">{{ $figures }}</div>
    @endisset
</section>
