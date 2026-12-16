@props(['name','size'=>20])
@php
$paths=[
'dashboard'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
'workout-plans'=>'M6 3v18M3 7v10m15-14v18m3-14v10M6 12h12M1 12h2m18 0h2',
'progress'=>'M2 13h5l3-10 4 18 3-10h5',
'diary'=>'M4 3v6a3 3 0 0 0 6 0V3M7 3v18m12 0V3q-5 2-5 11h5',
'meal-plans'=>'M3 5h18v16H3zM7 3v4m10-4v4M3 10h18M7 14h2m3 0h1m3 0h1M7 17h2m3 0h1',
'foods'=>'M4 9h16l-2 12H6zM7 9l4-6m6 6-4-6M2 9h20m-12 4v4m4-4v4',
'habits'=>'M21 12a9 9 0 1 1-9-9q3 0 5 1.5M8 11l4 4 9-10',
'conversations'=>'M3 4h14v4m4 6v4H9l-6 4V4M17 2l1.3 4.7L23 8l-4.7 1.3L17 14l-1.3-4.7L11 8l4.7-1.3zM7 9h1m-1 4h5',
'reports'=>'M3 21h18M6 17v-6m6 6V3m6 14V7',
'profile'=>'M16 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0M4 21a8 7 0 0 1 16 0',
'goals'=>'M21 12a9 9 0 1 1-9-9M17 12a5 5 0 1 1-5-5m0 5 6-6m0 0V3l3-2v3h2l-2 2z',
'logout'=>'M10 4H4v16h6M9 12h12m-5-5 5 5-5 5',
'arrow'=>'M4 12h16m-7-7 7 7-7 7','open'=>'M5 19 19 5M6 5h13v13',
'left'=>'M15 5l-7 7 7 7','right'=>'M9 5l7 7-7 7',
'menu'=>'M3 6h18M3 12h18M3 18h18','plus'=>'M12 4v16M4 12h16','check'=>'M4 12l5 5L20 6',
'water'=>'M12 2C10 6 5 10 5 15a7 7 0 1 0 14 0c0-5-5-9-7-13z',
'sleep'=>'M21 14A9 9 0 0 1 10 3 9.4 9.4 0 1 0 21 14Z',
'clock'=>'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M12 7v5l3 2',
'camera'=>'M3 7h4l2-3h6l2 3h4v13H3zM16 13a4 4 0 1 1-8 0 4 4 0 1 1 8 0',
'star'=>'M12 2l3 6.5 7 .9-5 5 1.3 7-6.3-3.3-6.3 3.3 1.3-7-5-5 7-.9Z',
'flame'=>'M12 2c1 6-6 7-3 12-3-1-3-3-3-4C0 23 20 26 20 14c0-5-4-9-8-12Z'
];
@endphp
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$name] }}"/></svg>
