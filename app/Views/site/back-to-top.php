<?php
$topLabels = ['en'=>'Back to top', 'nl'=>'Terug naar boven', 'de'=>'Nach oben', 'fr'=>'Haut de page'];
?>
<button type="button" class="qp-top" hidden aria-label="<?= $e($topLabels[$locale]) ?>">
    <svg viewBox="0 0 64 64" aria-hidden="true" focusable="false" fill="none">
        <defs>
            <linearGradient id="qp-brass" x1="0" y1="0" x2="1" y2="1">
                <stop stop-color="#af8241"/><stop offset=".42" stop-color="#fff3c9"/>
                <stop offset=".74" stop-color="#d4ad64"/><stop offset="1" stop-color="#ffedbd"/>
            </linearGradient>
        </defs>
        <circle cx="32" cy="32" r="28" stroke="#657080" stroke-width=".8"/>
        <circle class="qp-progress" cx="32" cy="32" r="28" pathLength="100"
                transform="rotate(-90 32 32)" stroke="url(#qp-brass)" stroke-width="2" stroke-linecap="round" stroke-dasharray="100" stroke-dashoffset="100"/>
        <g class="qp-star" fill="#ffedbf">
            <path d="M32 0Q32.8 3.4 36.5 4Q32.8 4.6 32 8Q31.2 4.6 27.5 4Q31.2 3.4 32 0"/>
        </g>
        <g stroke="#93b5ce" stroke-width=".85" opacity=".53">
            <circle cx="32" cy="33" r="17"/>
            <ellipse class="qp-meridian" cx="32" cy="33" rx="9" ry="17"/>
            <path d="M15 33H49M18 23Q32 29 46 23M18 43Q32 37 46 43"/>
        </g>
        <g class="qp-orbit">
            <path fill="url(#qp-brass)" d="M12 35C3 55 49 34 52 20C56 33 1 62 12 35Z"/>
        </g>
        <g class="qp-ascent" stroke-linecap="round" stroke-linejoin="round">
            <path d="M22 28L32 17L42 28M32 18V42" stroke="#102338" stroke-width="6"/>
            <path d="M22 28L32 17L42 28M32 18V42" stroke="url(#qp-brass)" stroke-width="3.2"/>
        </g>
    </svg>
</button>
