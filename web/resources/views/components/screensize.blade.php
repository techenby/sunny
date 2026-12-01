@env('local')
<div x-data x-show="window.self === window.top && ! navigator.webdriver && ! /Paraframe|HeadlessChrome/.test(navigator.userAgent)" style="display: none" class="pointer-events-none fixed right-3 bottom-3 z-50 rounded bg-zinc-950/85 px-2 py-1 text-[10px] font-semibold text-white uppercase shadow-lg ring-1 ring-white/10">
    <span class="sm:hidden">base</span>
    <span class="hidden sm:inline md:hidden">sm</span>
    <span class="hidden md:inline lg:hidden">md</span>
    <span class="hidden lg:inline xl:hidden">lg</span>
    <span class="hidden xl:inline 2xl:hidden">xl</span>
    <span class="hidden 2xl:inline">2xl</span>
</div>
@endenv
