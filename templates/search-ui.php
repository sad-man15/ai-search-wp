<?php if (!defined('ABSPATH')) { exit; } ?>
<div id="aisw-search" class="aisw-search">
  <div class="aisw-search-box">
    <input id="aisw-q" type="search" placeholder="Search docs..." aria-label="Search documentation" />
    <label class="aisw-toggle">
      <input id="aisw-ai" type="checkbox" />
      <span>AI</span>
    </label>
    <button id="aisw-go" type="button">Search</button>
  </div>
  <div id="aisw-status" class="aisw-status" aria-live="polite"></div>
  <div id="aisw-results" class="aisw-results"></div>
  <div id="aisw-disclaimer" class="aisw-disclaimer"></div>
  <style>
    /* Minimal inline fallback if CSS not loaded */
    .aisw-search { max-width: 860px; margin: 2rem auto; padding: 1rem; border: 1px solid #eee; background: #fff; }
    .aisw-search-box { display:flex; gap:.5rem; align-items:center; }
    .aisw-search-box input[type=search]{ flex:1; padding:.5rem; }
    .aisw-results .aisw-item{ padding:.75rem 0; border-bottom:1px solid #f0f0f0; }
    .aisw-item a{ font-weight:600; text-decoration:none; }
    .aisw-disclaimer{ margin-top:1rem; color:#666; font-size:.9rem; }
  </style>
</div>

