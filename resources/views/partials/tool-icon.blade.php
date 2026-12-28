{{-- Bespoke architectural geometric marks with CSS hover choreography --}}
@switch($name)
    @case('image-convert')
        <svg class="art-icon art-convert" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <rect class="part-back" x="7" y="13" width="22" height="22" rx="2" stroke="currentColor" stroke-width="1.5" stroke-dasharray="3 2.5"/>
            <rect class="part-front" x="19" y="11" width="22" height="22" rx="2" fill="var(--surface)" stroke="currentColor" stroke-width="1.6"/>
            <circle class="part-accent" cx="26.5" cy="18.5" r="2.6" fill="var(--accent)"/>
            <path class="part-front" d="M21 30.5L27.5 24L32 28.5L35 25.5L39.5 30.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"/>
        </svg>
        @break

    @case('png-jpg')
        <svg class="art-icon art-morph" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <g class="part-left">
                <rect x="6" y="12" width="16" height="24" rx="1.5" stroke="currentColor" stroke-width="1.5"/>
                <rect x="8.5" y="14.5" width="4" height="4" fill="currentColor" opacity="0.22"/>
                <rect x="12.5" y="18.5" width="4" height="4" fill="currentColor" opacity="0.22"/>
                <rect x="8.5" y="22.5" width="4" height="4" fill="currentColor" opacity="0.22"/>
                <rect x="12.5" y="26.5" width="4" height="4" fill="currentColor" opacity="0.22"/>
            </g>
            <path class="part-arrow" d="M24.5 24H30.5M28 21L31 24L28 27" stroke="var(--accent)" stroke-width="1.7" stroke-linecap="square"/>
            <g class="part-right">
                <rect x="33" y="12" width="9" height="24" rx="1.5" fill="currentColor" fill-opacity="0.08" stroke="currentColor" stroke-width="1.5"/>
                <line x1="35.5" y1="18" x2="39.5" y2="18" stroke="currentColor" stroke-width="1.5"/>
                <line x1="35.5" y1="22" x2="39.5" y2="22" stroke="currentColor" stroke-width="1.5"/>
            </g>
        </svg>
        @break

    @case('jpg-png')
        <svg class="art-icon art-morph" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <g class="part-left">
                <rect x="6" y="12" width="14" height="24" rx="1.5" fill="currentColor" fill-opacity="0.08" stroke="currentColor" stroke-width="1.5"/>
                <circle cx="13" cy="20" r="2.2" fill="currentColor"/>
                <path d="M8 31L12.5 26L18 31" stroke="currentColor" stroke-width="1.4"/>
            </g>
            <path class="part-arrow" d="M22.5 24H28.5M26 21L29 24L26 27" stroke="var(--accent)" stroke-width="1.7" stroke-linecap="square"/>
            <g class="part-right">
                <rect x="31" y="12" width="11" height="24" rx="1.5" stroke="currentColor" stroke-width="1.5" stroke-dasharray="2.5 2"/>
                <circle cx="36.5" cy="24" r="3" stroke="var(--accent)" stroke-width="1.5"/>
            </g>
        </svg>
        @break

    @case('webp')
        <svg class="art-icon art-compress" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <rect class="part-outer" x="8" y="8" width="32" height="32" rx="2" stroke="currentColor" stroke-width="1.3" stroke-dasharray="3 3" opacity="0.5"/>
            <rect class="part-inner" x="15" y="15" width="18" height="18" rx="1.5" fill="var(--surface)" stroke="currentColor" stroke-width="1.7"/>
            <path class="part-accent" d="M24 19L29 24L24 29L19 24L24 19Z" fill="var(--accent)"/>
            <path class="part-pin-tl" d="M10 10L14.5 14.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"/>
            <path class="part-pin-br" d="M38 38L33.5 33.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"/>
        </svg>
        @break

    @case('watermark-img')
        <svg class="art-icon art-wm-img" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <rect x="6" y="10" width="36" height="28" rx="2" fill="var(--surface)" stroke="currentColor" stroke-width="1.6"/>
            <rect x="10.5" y="15.5" width="9" height="11" rx="1" stroke="currentColor" stroke-width="1.2" opacity="0.45"/>
            <g class="part-ribbons">
                <line x1="9" y1="22" x2="36" y2="13" stroke="var(--accent)" stroke-width="1.7" stroke-dasharray="5 3"/>
                <line x1="10" y1="30" x2="39" y2="20" stroke="var(--accent)" stroke-width="1.8" stroke-dasharray="6 3"/>
                <line x1="14" y1="36" x2="39" y2="28" stroke="var(--accent)" stroke-width="1.7" stroke-dasharray="5 3"/>
            </g>
        </svg>
        @break

    @case('crop-img')
        <svg class="art-icon art-crop" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <path class="part-tl" d="M14 6V34H42" stroke="currentColor" stroke-width="1.7" stroke-linecap="square"/>
            <path class="part-br" d="M6 14H34V42" stroke="var(--accent)" stroke-width="1.7" stroke-linecap="square"/>
            <rect class="part-inner" x="18" y="18" width="12" height="12" fill="var(--accent-soft)" stroke="var(--accent)" stroke-width="1.2" stroke-dasharray="2.5 2"/>
        </svg>
        @break

    @case('resize')
        <svg class="art-icon art-resize" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <rect x="9" y="17" width="22" height="22" rx="1.5" fill="currentColor" fill-opacity="0.06" stroke="currentColor" stroke-width="1.6"/>
            <path class="part-frame" d="M18 9H39V30" stroke="currentColor" stroke-width="1.5" stroke-dasharray="3 2.5"/>
            <path class="part-diag" d="M24 24L37 11M31 11H37V17" stroke="var(--accent)" stroke-width="1.8" stroke-linecap="square"/>
        </svg>
        @break

    @case('pdf-txt')
        <svg class="art-icon art-pdf-txt" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <g class="part-doc">
                <path d="M7 9H22L27 14V39H7V9Z" fill="var(--surface)" stroke="currentColor" stroke-width="1.5"/>
                <path d="M22 9V14H27" stroke="currentColor" stroke-width="1.4"/>
            </g>
            <g class="part-lines">
                <line x1="17" y1="20" x2="39" y2="20" stroke="var(--accent)" stroke-width="2" stroke-linecap="square"/>
                <line x1="17" y1="26" x2="35" y2="26" stroke="currentColor" stroke-width="1.8" stroke-linecap="square"/>
                <line x1="17" y1="32" x2="41" y2="32" stroke="currentColor" stroke-width="1.8" stroke-linecap="square"/>
            </g>
        </svg>
        @break

    @case('pdf-img')
        <svg class="art-icon art-pdf-img" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <g class="part-doc">
                <path d="M7 9H22L27 14V37H7V9Z" fill="var(--surface)" stroke="currentColor" stroke-width="1.5"/>
                <path d="M22 9V14H27" stroke="currentColor" stroke-width="1.4"/>
                <line x1="11" y1="20" x2="21" y2="20" stroke="currentColor" stroke-width="1.4" opacity="0.5"/>
                <line x1="11" y1="24.5" x2="18" y2="24.5" stroke="currentColor" stroke-width="1.4" opacity="0.5"/>
            </g>
            <g class="part-frame">
                <rect x="20" y="18" width="21" height="20" rx="1.5" fill="var(--surface)" stroke="currentColor" stroke-width="1.6"/>
                <circle cx="26.5" cy="24.5" r="2.2" fill="var(--accent)"/>
                <path d="M22 35.5L28 29.5L32.5 33.5L35.5 30.5L39.5 35.5" stroke="currentColor" stroke-width="1.4"/>
            </g>
        </svg>
        @break

    @case('compress-pdf')
        <svg class="art-icon art-compress-pdf" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <g class="part-arrow-l">
                <path d="M4 24H13M10 20.5L13.5 24L10 27.5" stroke="var(--accent)" stroke-width="1.8" stroke-linecap="square"/>
            </g>
            <g class="part-sheet">
                <path d="M16 10H27L32 15V38H16V10Z" fill="var(--surface)" stroke="currentColor" stroke-width="1.6"/>
                <path d="M27 10V15H32" stroke="currentColor" stroke-width="1.4"/>
                <line x1="20" y1="22" x2="28" y2="22" stroke="currentColor" stroke-width="1.4"/>
                <line x1="20" y1="26.5" x2="28" y2="26.5" stroke="currentColor" stroke-width="1.4"/>
                <line x1="20" y1="31" x2="25" y2="31" stroke="currentColor" stroke-width="1.4"/>
            </g>
            <g class="part-arrow-r">
                <path d="M44 24H35M38 20.5L34.5 24L38 27.5" stroke="var(--accent)" stroke-width="1.8" stroke-linecap="square"/>
            </g>
        </svg>
        @break

    @case('organize-pdf')
        <svg class="art-icon art-organize" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <rect class="part-p1" x="7" y="8" width="14" height="14" rx="1.5" fill="var(--surface)" stroke="currentColor" stroke-width="1.5"/>
            <rect class="part-p2" x="27" y="8" width="14" height="14" rx="1.5" fill="var(--accent-soft)" stroke="var(--accent)" stroke-width="1.7"/>
            <rect class="part-p3" x="7" y="26" width="14" height="14" rx="1.5" fill="var(--surface)" stroke="currentColor" stroke-width="1.5"/>
            <rect class="part-p4" x="27" y="26" width="14" height="14" rx="1.5" stroke="currentColor" stroke-width="1.5" stroke-dasharray="3 2.5" opacity="0.6"/>
            <circle class="part-p2" cx="34" cy="15" r="2.2" fill="var(--accent)"/>
        </svg>
        @break

    @case('img-pdf')
    @case('jpg-pdf')
    @case('png-pdf')
        <svg class="art-icon art-folio" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <rect class="part-sheet-2" x="15" y="10" width="23" height="30" rx="1.5" stroke="currentColor" stroke-width="1.4" opacity="0.45"/>
            <g class="part-sheet-1">
                <path d="M10 8H28L34 14V38H10V8Z" fill="var(--surface)" stroke="currentColor" stroke-width="1.6" stroke-linejoin="miter"/>
                <path d="M28 8V14H34" stroke="currentColor" stroke-width="1.5"/>
                <rect x="14.5" y="19" width="15" height="11" rx="1" stroke="currentColor" stroke-width="1.4"/>
                <circle cx="19" cy="23" r="1.5" fill="var(--accent)"/>
                <path d="M15.5 29L20.5 24.5L24 27.5L26 25.5L28.5 29" stroke="currentColor" stroke-width="1.3"/>
            </g>
        </svg>
        @break

    @case('merge-pdf')
        <svg class="art-icon art-merge" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <rect class="part-left" x="7" y="11" width="15" height="21" rx="1.5" fill="var(--surface)" stroke="currentColor" stroke-width="1.6"/>
            <line class="part-left" x1="11" y1="17" x2="18" y2="17" stroke="currentColor" stroke-width="1.4"/>
            <line class="part-left" x1="11" y1="21.5" x2="16" y2="21.5" stroke="currentColor" stroke-width="1.4"/>
            <rect class="part-right" x="26" y="16" width="15" height="21" rx="1.5" fill="var(--surface)" stroke="currentColor" stroke-width="1.6"/>
            <line class="part-right" x1="30" y1="22" x2="37" y2="22" stroke="currentColor" stroke-width="1.4"/>
            <line class="part-right" x1="30" y1="26.5" x2="35" y2="26.5" stroke="currentColor" stroke-width="1.4"/>
            <circle class="part-accent" cx="24" cy="24" r="3.2" fill="var(--accent)"/>
        </svg>
        @break

    @case('split-pdf')
        <svg class="art-icon art-split" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <g class="part-left">
                <rect x="7" y="11" width="13" height="26" rx="1.5" fill="var(--surface)" stroke="currentColor" stroke-width="1.6"/>
                <line x1="10.5" y1="17" x2="16.5" y2="17" stroke="currentColor" stroke-width="1.4"/>
                <line x1="10.5" y1="21.5" x2="16.5" y2="21.5" stroke="currentColor" stroke-width="1.4"/>
            </g>
            <line class="part-cut" x1="24" y1="6" x2="24" y2="42" stroke="var(--accent)" stroke-width="1.8" stroke-dasharray="3.5 3"/>
            <g class="part-right">
                <rect x="28" y="11" width="13" height="26" rx="1.5" fill="var(--surface)" stroke="currentColor" stroke-width="1.6"/>
                <line x1="31.5" y1="17" x2="37.5" y2="17" stroke="currentColor" stroke-width="1.4"/>
                <line x1="31.5" y1="21.5" x2="35.5" y2="21.5" stroke="currentColor" stroke-width="1.4"/>
            </g>
        </svg>
        @break

    @case('sign-pdf')
        <svg class="art-icon art-sign" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <path d="M9 7H29L36 14V41H9V7Z" fill="var(--surface)" stroke="currentColor" stroke-width="1.6"/>
            <path d="M29 7V14H36" stroke="currentColor" stroke-width="1.4"/>
            <line x1="14" y1="35" x2="31" y2="35" stroke="currentColor" stroke-width="1.3" opacity="0.45"/>
            <path class="part-sig" d="M14 31C16.5 25 19 25 19.5 29C20 32.5 23 26.5 25.5 28.5C27 29.8 29 29.5 31 28" stroke="var(--accent)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <path class="part-pen" d="M31 26L40 17L43 20L34 29L30 30L31 26Z" fill="var(--surface)" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
        </svg>
        @break

    @case('watermark-pdf')
        <svg class="art-icon art-watermark" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <path d="M11 7H30L37 14V41H11V7Z" fill="var(--surface)" stroke="currentColor" stroke-width="1.6"/>
            <path d="M30 7V14H37" stroke="currentColor" stroke-width="1.4"/>
            <g class="part-stamp">
                <rect x="14" y="21" width="20" height="8" transform="rotate(-24 24 25)" fill="var(--accent-soft)" stroke="var(--accent)" stroke-width="1.6"/>
                <line x1="18" y1="26.5" x2="30" y2="21.2" stroke="var(--accent)" stroke-width="1.5"/>
            </g>
            <rect class="part-num" x="28" y="34.5" width="5.5" height="2.6" fill="currentColor" opacity="0.65"/>
        </svg>
        @break

    @case('rotate-pdf')
        <svg class="art-icon art-rotate" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <path class="part-arc" d="M36.5 19A13.5 13.5 0 1 0 34.5 33" stroke="var(--accent)" stroke-width="1.7" stroke-linecap="square"/>
            <path class="part-arc" d="M32 18.5H37V13.5" stroke="var(--accent)" stroke-width="1.7" stroke-linecap="square"/>
            <g class="part-sheet">
                <rect x="17" y="15" width="14" height="18" rx="1.5" fill="var(--surface)" stroke="currentColor" stroke-width="1.6"/>
                <line x1="20.5" y1="21" x2="27.5" y2="21" stroke="currentColor" stroke-width="1.4"/>
                <line x1="20.5" y1="25" x2="25.5" y2="25" stroke="currentColor" stroke-width="1.4"/>
            </g>
        </svg>
        @break

    @default
        <svg class="art-icon" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <rect x="12" y="8" width="24" height="32" rx="1.5" stroke="currentColor" stroke-width="1.6"/>
        </svg>
@endswitch
