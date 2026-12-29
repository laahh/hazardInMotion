{{-- urutan JS sama dengan index.html di template asli; edudash.js menggantikan app.js dan logika Vue --}}
<script src="{{ asset('edudash-assets/js/lib/jquery-3.7.1.min.js') }}"></script>
<script src="{{ asset('edudash-assets/js/lib/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('edudash-assets/js/lib/apexcharts.min.js') }}"></script>
<script src="{{ asset('edudash-assets/js/lib/iconify-icon.min.js') }}"></script>
<script src="{{ asset('edudash-assets/js/lib/dataTables.min.js') }}"></script>
<script src="{{ asset('edudash-assets/js/lib/jquery-ui.min.js') }}"></script>
<script src="{{ asset('edudash-assets/js/full-calendar.js') }}"></script>
<script src="{{ asset('edudash-assets/js/flatpickr.js') }}"></script>
<script src="{{ asset('edudash-assets/js/edudash.js') }}"></script>
@stack('scripts')
