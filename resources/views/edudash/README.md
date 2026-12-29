# Template EduDash (Blade)

Hasil konversi template Vue EduDash ke Blade. Markup, kelas, teks, dan data contohnya sama dengan aslinya.
Buka `/edudash` setelah login; alamat halaman lain sama dengan versi Vue, dengan awalan `/edudash`.

## Susunan folder

```
resources/views/edudash/
  layouts/app.blade.php         kerangka halaman: sidebar, navbar, isi, footer
  layouts/auth.blade.php        kerangka login, register, lupa/reset password
  partials/                     sidebar, navbar, footer, theme-customizer, head (CSS), scripts (JS)
  pages/<modul>/<halaman>       satu berkas per rute; hanya menyusun komponen
  components/<modul>/<halaman>/ potongan isi halaman: breadcrumb, tabel, form, kartu, grafik

public/edudash-assets/          css, fonts, webfonts, images, js/lib (salinan dari template)
public/edudash-assets/js/edudash.js   pengganti logika Vue dan app.js
routes/Edudash/edudash.php      rute, bernama edudash.<halaman>
```

Nama berkas Vue `StudentList/StudentTable.vue` menjadi `student-list/student-table.blade.php`.

## Membuat halaman baru

```blade
@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.students.student-list.breadcrumb')
    {{-- isi halaman --}}
@endsection

{{-- opsional: sidebar form dan modal --}}
@section('overlays')
@endsection

{{-- opsional: panel yang harus berada di dalam <main>, lihat guardian-details --}}
@section('main-overlays')
@endsection

@push('styles') <style></style> @endpush
@push('scripts') <script></script> @endpush
```

Menu ditambah di `partials/sidebar.blade.php`. Menu yang aktif ditandai dari nama rute lewat `$isRoute('nama')`.

## Mengganti data contoh

Setiap komponen menyimpan data contoh dengan `??=`, jadi data contoh hanya dipakai bila variabelnya belum dikirim:

```php
return view('edudash.pages.students.student-category', ['categories' => $categories]);
```

Bentuk tiap baris mengikuti array contoh di bagian atas berkas komponennya.

## Atribut data-* (edudash.js)

| Atribut | Fungsi |
|---|---|
| `data-datatable`, `data-nonsortable="0,3"` | tabel dengan cari, urut, dan halaman |
| `data-select-all`, `data-select-item` | centang semua baris |
| `data-delete-open="#modal"`, `data-delete-confirm` | konfirmasi lalu hapus baris (hanya di layar) |
| `data-sidebar="nama"`, `data-sidebar-open`, `data-sidebar-close`, `data-sidebar-overlay` | panel form di samping |
| `data-item='{json}'` dengan `data-field`, `data-text`, `data-class` | mengisi panel dari baris yang diklik |
| `data-fill="#target"` | mengisi modal dari `data-item` |
| `data-format="date\|time\|first"` | mengubah format saat mengisi input |
| `data-password-toggle` | tampil/sembunyi password |
| `.drop-zone`, `.drop-zone__input` | unggah berkas dengan pratinjau |
| `data-calendar` | kalender kecil |
| `data-toggle-theme`, `data-set-theme`, `data-set-direction`, `data-set-color` | tema |

## Yang perlu diganti saat dipakai sungguhan

- Form belum menyimpan apa pun. Hapus `data-sidebar-submit`, `data-submit-href`, `data-submit-alert`, atau
  `data-prevent-submit`, lalu isi `action`, `method="POST"`, dan `@csrf`.
- Hapus baris hanya terjadi di layar.
- Ikon `<iconify-icon>` dan fon Inter diambil dari internet, sama seperti template aslinya.
- `components/settings/notification` memuat nilai Firebase contoh bawaan template; jangan diisi kunci asli.
