@php
    $preferences = auth()->user()?->displayPreferences() ?? \App\Support\AdminDisplay::DEFAULTS;
@endphp
<style>
{!! \App\Support\AdminDisplay::css($preferences) !!}
.mo-display-btn{display:inline-flex;align-items:center;gap:.4rem;min-height:2.5rem;padding:0 .8rem;border-radius:.6rem;font-weight:600;font-size:.9rem;color:var(--gray-800);background:#fff;border:1px solid var(--gray-300);text-decoration:none;margin-inline-end:.5rem}
.mo-display-btn:hover{background:var(--gray-50)}
.mo-display-btn:focus-visible{outline:3px solid var(--primary-500);outline-offset:2px}
.dark .mo-display-btn{color:var(--gray-100);background:var(--gray-900);border-color:var(--gray-600)}
.mo-display-aa{font-size:1.1rem;line-height:1}
/* Service works: past three works the list scrolls inside its box. */
.mo-works .fi-fo-repeater-items:has(> .fi-fo-repeater-item:nth-child(4)){max-height:42rem;overflow-y:auto;overscroll-behavior:contain;padding-inline-end:.4rem;border-radius:.75rem}
.mo-display-label{display:none}
@media (min-width:640px){.mo-display-label{display:inline}}

/* Phones: the topbar button gives way to a morphing FAB (same motion as the public site). */
.mo-fab{display:none}
@media (max-width:639px){
  .mo-display-btn{display:none}
  .fi-main{padding-bottom:6.5rem}
  .mo-fab{display:block;position:fixed;right:max(1rem,env(safe-area-inset-right));bottom:max(1rem,env(safe-area-inset-bottom));z-index:25;width:min(20rem,calc(100vw - 2rem))}
  /* Finger-sized targets in table cards: icon buttons, menus, link actions, checkboxes. */
  .fi-ta-actions .fi-icon-btn,.fi-ta-actions .fi-dropdown-trigger>.fi-icon-btn{min-width:44px;min-height:44px}
  .fi-ta-actions .fi-link{display:inline-flex;align-items:center;min-height:44px;padding-inline:.35rem}
  .fi-ta-actions .fi-link>*{margin-block:0;align-self:center}
  .fi-ta-actions .fi-btn{min-height:40px}
  .fi-ta-actions{gap:.35rem}
  .fi-ta-record-checkbox,.fi-ta-page-checkbox{width:1.35rem;height:1.35rem}
  .fi-page-header-main-ctn .fi-ac .fi-btn{min-height:44px}
}
.mo-fab-panel{position:absolute;right:0;bottom:0;width:100%;display:grid;gap:.9rem;padding:1.1rem 1.1rem 5rem;border-radius:24px;background:#fff;color:var(--gray-950);border:1px solid var(--gray-300);box-shadow:0 24px 60px -20px rgb(0 0 0/.45);clip-path:inset(calc(100% - 3.75rem) 0 0 calc(100% - 3.75rem) round 30px);visibility:hidden;transition:clip-path .42s cubic-bezier(.32,.72,0,1),visibility 0s linear .42s}
.mo-fab[data-open=true] .mo-fab-panel{clip-path:inset(0 0 0 0 round 24px);visibility:visible;transition:clip-path .42s cubic-bezier(.32,.72,0,1),visibility 0s}
.mo-fab-panel>*{opacity:0;transform:translateY(6px);transition:opacity .15s ease,transform .15s ease}
.mo-fab[data-open=true] .mo-fab-panel>*{opacity:1;transform:none;transition:opacity .25s ease .12s,transform .25s ease .12s}
.dark .mo-fab-panel{background:var(--gray-900);color:var(--gray-50);border-color:var(--gray-600)}
.mo-fab-title{font-weight:700;font-size:1.05rem}
.mo-fab-label{font-size:.85rem;font-weight:600;color:var(--gray-600);margin-bottom:.35rem}
.dark .mo-fab-label{color:var(--gray-300)}
.mo-fab-segment{display:grid;gap:4px;padding:4px;border-radius:999px;background:var(--gray-100)}
.dark .mo-fab-segment{background:var(--gray-800)}
.mo-fab-segment button,.mo-fab-tones button{font:inherit;cursor:pointer;color:inherit;background:transparent;border:0}
.mo-fab-segment button{min-height:2.75rem;border-radius:999px;font-size:.95rem;font-weight:600}
.mo-fab-segment button[aria-pressed=true]{background:var(--primary-600);color:#fff}
.mo-fab-tones{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.4rem}
.mo-fab-tones button{display:grid;justify-items:center;gap:.3rem;padding:.5rem .2rem;border-radius:14px;border:2px solid transparent;font-size:.8rem;line-height:1.25}
.mo-fab-tones button[aria-pressed=true]{border-color:var(--primary-600);font-weight:700}
.mo-tone-dot{width:2.1rem;height:2.1rem;border-radius:50%;box-shadow:0 0 0 1px var(--gray-300)}
.mo-fab-more{justify-self:start;min-height:2.75rem;display:inline-flex;align-items:center;font-weight:600;color:var(--primary-700);text-decoration:underline;text-underline-offset:3px}
.dark .mo-fab-more{color:var(--primary-300)}
.mo-fab button:focus-visible,.mo-fab a:focus-visible{outline:3px solid var(--primary-500);outline-offset:2px}
.mo-fab-trigger{position:absolute;right:0;bottom:0;width:3.75rem;height:3.75rem;border-radius:50%;border:0;background:var(--primary-600);color:#fff;display:grid;place-items:center;cursor:pointer;box-shadow:0 12px 28px -10px rgb(0 0 0/.5);transition:transform .2s ease}
.mo-fab-trigger:active{transform:scale(.94)}
.mo-fab-aa,.mo-fab-close{grid-area:1/1;transition:transform .35s cubic-bezier(.32,.72,0,1),opacity .2s ease}
.mo-fab-aa{font-size:1.3rem;font-weight:700;line-height:1}
.mo-fab-close{width:1.6rem;height:1.6rem;opacity:0;transform:rotate(-90deg) scale(.6)}
.mo-fab[data-open=true] .mo-fab-aa{opacity:0;transform:rotate(90deg) scale(.6)}
.mo-fab[data-open=true] .mo-fab-close{opacity:1;transform:none}
@media (prefers-reduced-motion:reduce){.mo-fab *{transition-duration:.01ms!important;transition-delay:0s!important}}
</style>
{{-- Runs before Filament's own dark-mode script, so the saved mode wins without a flash. --}}
<script>
    localStorage.setItem('filament:theme:mode', @js($preferences['mode']));
</script>
