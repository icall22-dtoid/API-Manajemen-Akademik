# API Sistem Informasi Akademik

**Proyek Pengembangan Web Berbasis API (PHP Native)**

## 1. Pendahuluan
Sistem ini adalah aplikasi web sederhana untuk pengelolaan data akademik yang terdiri dari Backend (RESTful API) dan Frontend (Single Page Application-like). Proyek ini dibangun untuk mendemonstrasikan implementasi **REST API** menggunakan **PHP Native** tanpa framework, serta penggunaan **JWT (JSON Web Token)** untuk autentikasi yang aman.

## 2. Tujuan Proyek
- **Backend Mastery**: Memahami cara kerja core PHP, routing manual, dan koneksi PDO tanpa bantuan framework.
- **Security Awareness**: Implementasi autentikasi modern menggunakan Token (JWT) stateless.
- **Fullstack Integration**: Menghubungkan Frontend terpisah dengan Backend melalui Fetch API.

## 3. Arsitektur Sistem
Sistem menggunakan arsitektur **Client-Server** yang terpisah:
- **Backend**: Berperan sebagai penyedia data (JSON). Menggunakan `.htaccess` untuk routing semua request ke `index.php`.
- **Frontend**: Berjalan di browser, menggunakan JavaScript untuk melakukan HTTP Request (GET, POST, PUT, DELETE) ke Backend.
- **Database**: MySQL sebagai penyimpanan data relasional.

### Teknologi yang Digunakan
| Komponen | Teknologi | Keterangan |
| dest | dest | dest |
| **Backend** | PHP 8.x (Native) | Tanpa framework (Laravel/CI), murni logika PHP. |
| **Database** | MySQL | Menggunakan PDO Prepared Statement (Aman dari SQL Injection). |
| **Auth** | JWT (Manual Impl) | Class kustom untuk generate & validate token HS256. |
| **Frontend** | HTML5, Bootsrap 5 | UI responsif dan modern. |
| **Scripting** | Vanilla JS (ES6+) | Fetch API, Async/Await untuk komunikasi data. |

## 4. Fitur Utama
1.  **Autentikasi Aman**:
    - Login menggunakan username/password (hash bcrypt).
    - Mendapatkan **JWT Token** yang harus dikirim di header `Authorization` untuk setiap request selanjutnya.
    
2.  **Manajemen Data (CRUD)**:
    - **Mahasiswa**: Create, Read, Update, Delete data mahasiswa.
    - **Mata Kuliah**: Manajemen data kurikulum.
    - **Nilai (Grades)**: Input nilai A-E, sistem otomatis menghitung bobot nilai.

3.  **Logika Bisnis**:
    - Validasi input (NIM unik, Kode MK unik).
    - Relasi integritas (Foreign Key) antar tabel.
    - **Perhitungan IPK**: Otomatis menghitung IPK (GPA) mahasiswa berdasarkan SKS dan nilai yang diperoleh.

4.  **Dashboard Interaktif**:
    - Statistik ringkas jumlah data.
    - Grafik visualisasi distribusi nilai (Chart.js).

## 5. Struktur Database
Relasi tabel dirancang untuk kebutuhan akademik standar:
- `users`: Admin/Dosen.
- `students`: Data diri mahasiswa.
- `courses`: Data mata kuliah dan SKS.
- `grades`: Tabel penghubung (Many-to-Many) antara Students dan Courses dengan atribut nilai.

## 6. Instalasi & Demo
1.  **Persiapan**: Pastikan Web Server (Apache) dan MySQL berjalan (via Laragon/XAMPP).
2.  **Database**: Import file `database.sql` ke database baru bernama `academic_system`.
3.  **Konfigurasi**: Sesuaikan `config/database.php` jika ada password database.
4.  **Akses**: Buka `frontend/index.html` di browser.

## 7. Cara Tes Menggunakan Postman
Berikut langkah-langkah pengujian API menggunakan Postman:

### A. Setup Environment
1.  Buka Postman, buat Collection baru misal "Academic API".
2.  Set variable global atau collection variable: `url` = `http://localhost/API-Manajemen-Akademik/api`.

### B. Skenario Tes
#### 1. Login (Mendapatkan Token)
-   **Method**: `POST`
-   **URL**: `{{url}}/login`
-   **Body** (Raw JSON):
    ```json
    {
        "username": "admin",
        "password": "password123"
    }
    ```
-   **Response**: Salin kode `token` yang muncul di respon JSON.

#### 2. Request Data (Dengan Token)
Untuk mengakses endpoint lain (misal: GET Students), Anda harus menyertakan token.
-   **Method**: `GET`
-   **URL**: `{{url}}/students`
-   **Auth**:
    -   Pilih tab **Authorization**.
    -   Type: **Bearer Token**.
    -   Paste token yang didapat dari langkah Login.
-   **Send**: Anda akan mendapatkan daftar mahasiswa.

#### 3. Tambah Data (POST)
-   **Method**: `POST`
-   **URL**: `{{url}}/students`
-   **Auth**: Bearer Token (sama seperti di atas).
-   **Body** (Raw JSON):
    ```json
    {
        "nim": "2024001",
        "name": "Mahasiswa Baru",
        "email": "maba@example.com"
    }
    ```

---
*Dibuat untuk tugas proyek pengembangan web API.*
