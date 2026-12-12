<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ \Melbedran\Multira\Facades\Multira::getCurrentLocaleDirection() }}">
<head>
<x-localization />
@include('front.catalog._state')
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#a71920">
  <title>NEXORA | أكثر من مجرد مول</title>
  <link href="/fonts/cairo/cairo.css" rel="stylesheet">
  <link rel="stylesheet" href="styles.css">
<style>
:root {
      --paper: oklch(0.972 0.002 255);
      --ink: oklch(0.2 0.012 270);
      --muted: oklch(0.56 0.01 265);
      --line: oklch(0.88 0.004 260);
      --ease-out: cubic-bezier(0.22, 1, 0.36, 1);
      /* cursors from Figma "Cursors (Community)": left_ptr (1:37) and hand2 (1:163), sources in cursors/ */
      --cur-arrow: url("data:image/svg+xml,%3Csvg width='20' height='20' viewBox='0 0 24 24' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cg transform='translate(3.96 -0.12)'%3E%3Cg%3E%3Cg filter='url(%23filter0_d_102_11)'%3E%3Cpath d='M2.16 17.76V0.96L14.28 13.1485H7.18952L6.75977 13.2786L2.16 17.76Z' fill-rule='evenodd' clip-rule='evenodd' fill='white'/%3E%3Cpath d='M10.7449 16.5635C11.1744 17.6016 10.6882 18.792 9.65484 19.2326C8.61036 19.678 7.40291 19.1896 6.96183 18.1434L2.88 8.46155L6.72302 6.84L10.7449 16.5635Z' fill-rule='evenodd' clip-rule='evenodd' fill='white'/%3E%3C/g%3E%3Cpath d='M9.77305 16.6772C10.0078 17.2234 9.74953 17.8559 9.19969 18.0818C8.66208 18.3028 8.04661 18.0515 7.81731 17.5174L4.92 10.7703L6.88612 9.96L9.77305 16.6772Z' fill-rule='evenodd' clip-rule='evenodd' fill='black'/%3E%3Cpath d='M3.12 3.48V15.12L6.21809 12.1382L6.6647 11.9936H11.64L3.12 3.48Z' fill-rule='evenodd' clip-rule='evenodd' fill='black'/%3E%3C/g%3E%3Cdefs%3E%3Cfilter id='filter0_d_102_11' x='-8.9407e-08' y='0' width='15.72' height='22.0374' filterUnits='userSpaceOnUse' color-interpolation-filters='sRGB'%3E%3CfeFlood flood-opacity='0' result='BackgroundImageFix'/%3E%3CfeColorMatrix in='SourceAlpha' type='matrix' values='0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0' result='hardAlpha'/%3E%3CfeOffset dx='-0.36' dy='0.84'/%3E%3CfeGaussianBlur stdDeviation='0.9'/%3E%3CfeColorMatrix type='matrix' values='0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0.3 0'/%3E%3CfeBlend mode='normal' in2='BackgroundImageFix' result='effect1_dropShadow_102_11'/%3E%3CfeBlend mode='normal' in='SourceGraphic' in2='effect1_dropShadow_102_11' result='shape'/%3E%3C/filter%3E%3C/defs%3E%3C/g%3E%3C/svg%3E");
      --cur-hand: url("data:image/svg+xml,%3Csvg width='20' height='20' viewBox='0 0 24 24' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cg%3E%3Cg filter='url(%23filter0_d_102_3)'%3E%3Cpath d='M6.99667 16.6967C6.66322 16.3018 6.25814 15.494 5.53722 14.5136C5.12861 13.9591 4.11533 12.9149 3.81358 12.3845C3.55174 11.9158 3.57992 11.7056 3.64214 11.3172C3.75252 10.6262 4.50866 10.0881 5.3153 10.1608C5.92469 10.2147 6.44131 10.5921 6.90626 10.9486C7.18688 11.1632 7.53209 11.5802 7.7399 11.8157C7.93129 12.0313 7.97826 12.1205 8.18256 12.3757C8.45261 12.7135 8.53715 12.8808 8.43383 12.5089C8.35046 11.9631 8.21426 11.0311 8.01701 10.207C7.86672 9.58199 7.83031 9.48406 7.68707 9.00431C7.5356 8.49376 7.45812 8.13614 7.31604 7.59479C7.21741 7.21187 7.04012 6.42954 6.99198 5.9894C6.92506 5.38752 6.88982 4.40603 7.30195 3.95489C7.62485 3.60168 8.36573 3.49495 8.82481 3.71282C9.42597 3.9978 9.76765 4.81645 9.92382 5.14325C10.2044 5.73083 10.3782 6.40973 10.5297 7.301C10.7222 8.43544 11.0768 10.01 11.0886 10.3412C11.16 10.824 11.0087 9.08023 11.0839 8.69071C11.152 8.3375 11.469 7.92708 11.8659 7.81595C12.2016 7.72242 12.595 7.68832 12.9414 7.75543C13.3088 7.82586 13.6963 8.07233 13.8408 8.3045C14.2658 8.99111 14.274 10.394 14.2916 10.3192C14.3926 9.90548 14.375 8.9669 14.6251 8.57628C14.7895 8.31881 15.2087 8.08663 15.4318 8.04923C15.7769 7.992 16.2008 7.9744 16.5636 8.04042C16.8559 8.09434 17.2517 8.42003 17.3585 8.57628C17.6144 8.9548 17.76 10.0254 17.8034 10.4006C17.8211 10.5558 17.8903 9.9693 18.1475 9.59079C18.6242 8.88768 20.3114 8.75123 20.376 10.2939C20.4054 11.0135 20.3995 10.9805 20.3995 11.4646C20.3995 12.0335 20.3855 12.3757 20.3526 12.7872C20.3161 13.2274 20.2152 14.222 20.0684 14.7041C20.0023 14.9208 19.8362 15.3146 19.6368 15.6862C19.4365 16.0595 19.1574 16.3814 18.8863 16.7071C18.5057 17.1643 17.9896 17.8381 17.9045 18.2218C17.7659 18.8401 17.8117 18.8446 17.7847 19.2836C17.7658 19.59 17.8429 19.9643 17.8909 20.1614C17.9084 20.2334 17.8602 20.3059 17.7865 20.3134C17.505 20.3417 16.8649 20.3946 16.4779 20.3366C16.0188 20.2673 15.4505 19.4112 15.3037 19.1494C15.1018 18.7884 14.6708 18.8578 14.503 19.124C14.2388 19.5455 13.6705 20.3014 13.269 20.3488C12.514 20.4377 10.9776 20.3869 9.72746 20.3723C9.65243 20.3714 9.59565 20.3027 9.60515 20.2283C9.64502 19.9157 9.69386 19.1741 9.31679 18.8765C8.95867 18.5915 8.34224 18.0138 7.97357 17.7101L6.99667 16.6967Z' fill-rule='evenodd' clip-rule='evenodd' fill='white'/%3E%3Cpath d='M6.99667 16.6967C6.66322 16.3018 6.25814 15.494 5.53722 14.5136C5.12861 13.9591 4.11533 12.9149 3.81358 12.3845C3.55174 11.9158 3.57992 11.7056 3.64214 11.3172C3.75252 10.6262 4.50866 10.0881 5.3153 10.1608C5.92469 10.2147 6.44131 10.5921 6.90626 10.9486C7.18688 11.1632 7.53209 11.5802 7.7399 11.8157C7.93129 12.0313 7.97826 12.1205 8.18256 12.3757C8.45261 12.7135 8.53715 12.8808 8.43383 12.5089C8.35046 11.9631 8.21426 11.0311 8.01701 10.207C7.86672 9.58199 7.83031 9.48406 7.68707 9.00431C7.5356 8.49376 7.45812 8.13614 7.31604 7.59479C7.21741 7.21187 7.04012 6.42954 6.99198 5.9894C6.92505 5.38752 6.88982 4.40603 7.30195 3.95489C7.62485 3.60168 8.36573 3.49495 8.82481 3.71282C9.42597 3.9978 9.76765 4.81645 9.92382 5.14325C10.2044 5.73083 10.3782 6.40973 10.5297 7.301C10.7222 8.43544 11.0768 10.01 11.0886 10.3412C11.16 10.824 11.0087 9.08023 11.0839 8.69071C11.152 8.3375 11.469 7.92708 11.8659 7.81595C12.2016 7.72242 12.595 7.68832 12.9414 7.75543C13.3088 7.82586 13.6963 8.07233 13.8408 8.3045C14.2658 8.99111 14.274 10.394 14.2916 10.3192C14.3926 9.90548 14.375 8.9669 14.6251 8.57628C14.7895 8.31881 15.2087 8.08663 15.4318 8.04923C15.7769 7.992 16.2008 7.9744 16.5636 8.04042C16.8559 8.09434 17.2517 8.42003 17.3585 8.57628C17.6144 8.9548 17.76 10.0254 17.8034 10.4006C17.8211 10.5558 17.8903 9.9693 18.1475 9.59078C18.6242 8.88768 20.3114 8.75123 20.376 10.2939C20.4054 11.0135 20.3995 10.9805 20.3995 11.4646C20.3995 12.0335 20.3855 12.3757 20.3526 12.7872C20.3161 13.2274 20.2152 14.222 20.0684 14.7041C20.0023 14.9208 19.8362 15.3146 19.6368 15.6862C19.4365 16.0595 19.1574 16.3814 18.8863 16.7071C18.5057 17.1643 17.9896 17.8381 17.9045 18.2218C17.7659 18.8401 17.8117 18.8446 17.7847 19.2836C17.7658 19.59 17.8429 19.9643 17.8909 20.1614C17.9084 20.2334 17.8602 20.3059 17.7865 20.3134C17.505 20.3417 16.8649 20.3946 16.4779 20.3366C16.0188 20.2673 15.4505 19.4112 15.3037 19.1494C15.1018 18.7884 14.6708 18.8578 14.503 19.124C14.2388 19.5455 13.6705 20.3014 13.269 20.3488C12.514 20.4377 10.9776 20.3869 9.72746 20.3723C9.65243 20.3714 9.59565 20.3027 9.60515 20.2283C9.64502 19.9157 9.69386 19.1741 9.31679 18.8765C8.95867 18.5915 8.34224 18.0138 7.97357 17.7101L6.99667 16.6967Z' stroke-width='0.96' stroke='black'/%3E%3C/g%3E%3Cpath d='M16.68 17.04V13.32' stroke-width='0.84' stroke-linecap='round' stroke='black'/%3E%3Cpath d='M14.52 17.04V13.32' stroke-width='0.84' stroke-linecap='round' stroke='black'/%3E%3Cpath d='M11.88 13.32V17.04' stroke-width='0.84' stroke-linecap='round' stroke='black'/%3E%3C/g%3E%3Cdefs%3E%3Cfilter id='filter0_d_102_3' x='0.960123' y='2.16004' width='21.3599' height='21.3599' filterUnits='userSpaceOnUse' color-interpolation-filters='sRGB'%3E%3CfeFlood flood-opacity='0' result='BackgroundImageFix'/%3E%3CfeColorMatrix in='SourceAlpha' type='matrix' values='0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0' result='hardAlpha'/%3E%3CfeOffset dx='-0.36' dy='0.84'/%3E%3CfeGaussianBlur stdDeviation='0.9'/%3E%3CfeColorMatrix type='matrix' values='0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0.3 0'/%3E%3CfeBlend mode='normal' in2='BackgroundImageFix' result='effect1_dropShadow_102_3'/%3E%3CfeBlend mode='normal' in='SourceGraphic' in2='effect1_dropShadow_102_3' result='shape'/%3E%3C/filter%3E%3C/defs%3E%3C/svg%3E");
      color-scheme: light;
    }

    body { cursor: var(--cur-arrow) 5 1, default; }
    body.is-over-goo, .venom {
      cursor: var(--cur-hand) 7 2, pointer;
    }

    /* NEXORA adaptation of the complete Venom Button template */
    #stage {
      position: fixed;
      inset: 0;
      width: 100vw;
      height: 100vh;
      display: block;
      pointer-events: none;
      z-index: 90;
    }
    .nexora-venom-source {
      opacity: 0 !important;
      pointer-events: none !important;
    }
    .venom {
      position: fixed;
      z-index: 91;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0;
      padding: 0;
      border: 0;
      border-radius: 999px;
      background: transparent;
      color: transparent;
      font: 700 14px/1 system-ui, -apple-system, "Segoe UI", sans-serif;
      text-decoration: none;
      white-space: nowrap;
      -webkit-tap-highlight-color: transparent;
      touch-action: none;
      cursor: inherit;
      user-select: none;
    }
    .venom:focus { outline: none; }
    .venom:focus-visible {
      outline: 2px solid #d5a45b;
      outline-offset: 5px;
    }
    body.is-engaged { cursor: none; }
    body.is-over-goo, .venom { cursor: pointer; }
    body.no-gl .venom {
      color: #fff;
      background: linear-gradient(110deg, #c91e27, #8f1018);
      box-shadow: 0 7px 18px #a7192026, inset 0 1px 0 #ffffff38;
      border-radius: 28px;
      font: 800 12px/1.2 system-ui, -apple-system, "Segoe UI", sans-serif;
      padding: 11px 22px;
      touch-action: manipulation;
    }
    .hint, .tune-toggle, .panel { display: none !important; }

  </style>
  <link rel="stylesheet" href="nexora-polish.css">
  <!-- Phase 5: Vendor portal beside search; restore the original navigation breathing room. -->
  <style>
    /* Scope all changes to the homepage header; keep existing sections untouched. */
    .site-header {
      padding-inline: clamp(20px, 2vw, 34px);
      gap: clamp(12px, 1.15vw, 20px);
    }
    .site-header .brand { flex: 0 0 auto; min-width: 158px; }
    .site-header .main-nav {
      flex: 1 1 auto;
      min-width: 0;
      justify-content: center;
      gap: 23px;
    }
    .site-header .main-nav a {
      white-space: nowrap;
      font-size: clamp(11px, .78vw, 12px);
    }
    .site-header .nx-header-search-group {
      display: flex;
      align-items: center;
      justify-content: flex-start;
      flex: 0 0 auto;
      gap: 12px;
      min-width: 0;
    }
    .site-header .nx-header-search-group .search-box {
      width: clamp(160px, 12vw, 205px);
      min-width: 0;
      max-width: none;
      flex: 0 1 auto;
    }
    .site-header .nx-header-search-group .nx-vendor-gate {
      display: inline-flex;
      flex: 0 0 auto;
      align-items: center;
      justify-content: center;
      gap: 6px;
      min-height: 38px;
      padding: 7px 12px;
      border: 1px solid rgba(209,164,91,.7);
      border-radius: 999px;
      background: linear-gradient(125deg,#fffaf4,#fff1e4);
      color: #8f1420;
      font-size: 11px;
      font-weight: 800;
      line-height: 1.4;
      white-space: nowrap;
      text-decoration: none;
      box-shadow: 0 2px 7px rgba(121,37,28,.08);
      transition: background .2s ease, box-shadow .2s ease, transform .2s ease;
    }
    .site-header .nx-header-search-group .nx-vendor-gate-icon {
      width: 15px;
      height: 15px;
      flex: 0 0 15px;
      color: #b48240;
    }
    .site-header .nx-header-search-group .nx-vendor-gate:hover {
      transform: translateY(-2px);
      background: linear-gradient(125deg,#fff5e8,#fbe6d7);
      box-shadow: 0 5px 14px rgba(121,37,28,.13);
    }
    .site-header .nx-header-search-group .nx-vendor-gate:focus-visible {
      outline: 2px solid #a71920;
      outline-offset: 3px;
    }
    .site-header .header-actions { flex: 0 0 auto; gap: clamp(7px, .65vw, 12px); }

    /* Below wide desktop, navigation receives its own spacious row. */
    @media (min-width: 761px) and (max-width: 1399px) {
      .site-header {
        height: auto;
        min-height: 83px;
        padding: 9px clamp(15px, 2vw, 27px);
        gap: 8px 15px;
        flex-wrap: wrap;
      }
      .site-header .brand { order: 0; min-width: 150px; }
      .site-header .nx-header-search-group { order: 1; flex: 0 1 auto; }
      .site-header .nx-header-search-group .search-box { width: clamp(150px, 20vw, 245px); }
      .site-header .header-actions { order: 2; margin-inline-start: auto; }
      .site-header .main-nav {
        order: 3;
        flex: 1 1 100%;
        justify-content: center;
        gap: 23px;
      }
      .site-header .main-nav a { font-size: 12px; }
    }
    /* Preserve the original mobile menu; keep vendor portal directly beside search. */
    @media (max-width: 760px) {
      .site-header { padding: 10px 14px; gap: 9px; }
      .site-header .brand { order: 0; min-width: 0; flex: 1 1 auto; }
      .site-header .header-actions { order: 1; margin-inline-start: auto; gap: 6px; }
      .site-header .menu-toggle { order: 2; }
      .site-header .nx-header-search-group {
        order: 3;
        width: 100%;
        flex: 1 1 100%;
        gap: 9px;
      }
      .site-header .nx-header-search-group .search-box {
        width: auto;
        min-width: 0;
        max-width: none;
        flex: 1 1 0;
        height: 39px;
        margin: 0;
      }
      .site-header .nx-header-search-group .nx-vendor-gate {
        min-height: 39px;
        padding: 7px 11px;
        font-size: 11px;
        flex-shrink: 0;
      }
      .site-header .main-nav {
        order: 4;
        flex-basis: 100%;
        gap: 0;
        justify-content: flex-start;
      }
      .site-header .main-nav a { font-size: 13px; }
    }
    @media (max-width: 350px) {
      .site-header .nx-header-search-group .nx-vendor-gate { padding-inline: 8px; font-size: 10px; gap: 4px; }
      .site-header .nx-header-search-group .nx-vendor-gate-icon { width: 13px; flex-basis: 13px; }
    }
    @media (prefers-reduced-motion: reduce) {
      .site-header .nx-header-search-group .nx-vendor-gate { transition: none; }
    }
  </style>
@stack('styles')</head>
<body class="weather-sunny">
@yield('content')@stack('scripts')</body>
</html>
