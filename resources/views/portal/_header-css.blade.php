{{-- Header portal (index & halaman departemen): diubah lewat CSS supaya halaman lain yang memakai master-home tidak ikut berubah. --}}
<style>
  .top-header.mb-5 { margin-bottom: 0 !important; }
  .top-header .navbar { background: #faf8f3; border-bottom: 1px solid #e6e3da; min-height: 72px; }
  .top-header .btn-toggle img { height: 48px !important; filter: none !important; }
  .top-header .nav-right-links .nav-link { color: #2b332c; }
  .top-header .nav-right-links img[width="45"] { display: none; }
  .top-header .nav-right-links a.dropdown-toggle:has(> img)::after {
    content: 'account_circle';
    display: block !important;
    border: 0;
    margin: 0;
    font-family: 'Material Icons Outlined';
    font-size: 40px;
    line-height: 1;
    color: #2b332c;
  }
  @media (max-width: 767px) {
    header.top-header .navbar .btn-toggle { position: static !important; transform: none !important; left: auto !important; width: max-content !important; min-width: max-content !important; height: auto !important; margin: 0 !important; padding: 0 !important; justify-content: flex-start !important; }
    header.top-header .navbar .btn-toggle img { height: 38px !important; margin: 0 !important; }
    header.top-header .navbar .btn-toggle a { flex: none; width: max-content; height: auto; }
  }
</style>
