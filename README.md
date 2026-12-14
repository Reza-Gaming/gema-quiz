<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Periode akademik

Data kelas dan kuis dipisahkan berdasarkan tahun ajaran dan semester aktif. Setelah skema diterapkan, Admin dapat:

1. Membuat tahun ajaran dan semester melalui menu **Tahun & semester**, lalu mengaktifkan satu semester.
2. Membuat kelas untuk tahun ajaran tersebut dan menempatkan siswa pada semester aktif.
3. Mengatur guru pengampu mata pelajaran pada menu **Mapel per kelas**. Guru membuat kuis dari penugasan yang tersedia untuk semester aktif.

Daftar kuis, jadwal, dashboard, pengerjaan, dan laporan menggunakan kelas/semester terkait. Riwayat nilai semester sebelumnya tetap tersedia dengan memilih semesternya di halaman **Hasil & Nilai**.

Migrasi akademik menyiapkan `2026/2027 – Ganjil` sebagai periode aktif awal dan memetakan kelas, penempatan, serta kuis lama ke semester pertama tahun ajaran kelas masing-masing. Di instalasi XAMPP, cadangkan database terlebih dahulu lalu jalankan `php artisan migrate` menggunakan koneksi database yang ditujukan untuk aplikasi. Jangan gunakan `migrate:fresh` pada database yang berisi data.

Untuk membuat dataset demonstrasi pada environment non-production setelah migrasi, jalankan `php artisan db:seed --class=AcademicDemoDataSeeder`. Seeder ini mempertahankan akun yang ada, melengkapi jumlah siswa menjadi 75, membuat tiga kelas dengan semester 2 aktif, dan menyiapkan kuis serta nilai dummy untuk kedua semester. Seeder juga menambahkan tahun ajaran 2025/2026 dengan semester Ganjil/Genap, empat mata pelajaran (PWPB, PBO, BD, MAT), serta ujian Kuis/UTS/UAS per semester untuk menguji filter periode ajaran pada halaman Kuis Saya siswa. Akun siswa baru menggunakan kata sandi sementara `password123`.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
