# Dokumentasi API GalleryOfKeyboard

Base URL: `http://127.0.0.1:8000/api/v1`
Header: `Accept: application/json`
Autentikasi: `Authorization: Bearer {token}`

## Auth

| Method | URL       | Akses  | Body                                                | Fungsi          |
| ------ | --------- | ------ | --------------------------------------------------- | --------------- |
| POST   | /register | Publik | name, email, phone, password, password_confirmation | Daftar customer |
| POST   | /login    | Publik | email, password                                     | Login           |
| GET    | /me       | Login  | -                                                   | Profil          |
| POST   | /logout   | Login  | -                                                   | Logout          |

## Kategori dan Produk

| Method | URL                            | Akses          | Parameter/Body                                                                                 | Fungsi           |
| ------ | ------------------------------ | -------------- | ---------------------------------------------------------------------------------------------- | ---------------- |
| GET    | /product-categories            | Login          | search, sort_by, sort_order, limit, page                                                       | Daftar kategori  |
| GET    | /product-categories/options    | Login          | search                                                                                         | Pilihan kategori |
| GET    | /product-categories/{id}       | Login          | -                                                                                              | Detail           |
| POST   | /product-categories            | Admin          | name, description                                                                              | Tambah           |
| PUT    | /product-categories/{id}       | Admin          | name, description                                                                              | Ubah             |
| DELETE | /product-categories/{id}       | Admin          | -                                                                                              | Hapus            |
| POST   | /product-categories/{id}/image | Admin          | image (form-data)                                                                              | Upload gambar    |
| GET    | /products                      | Login          | search, product_category_id, min_price, max_price, low_stock, sort_by, sort_order, limit, page | Daftar produk    |
| GET    | /products/options              | Login          | search, product_category_id                                                                    | Pilihan produk   |
| GET    | /products/{id}                 | Login          | -                                                                                              | Detail           |
| POST   | /products                      | Admin          | product_category_id, name, price, stock                                                        | Tambah           |
| PUT    | /products/{id}                 | Admin          | product_category_id, name, price, stock                                                        | Ubah             |
| DELETE | /products/{id}                 | Admin          | -                                                                                              | Hapus            |
| POST   | /products/{id}/image           | Admin          | image (form-data)                                                                              | Upload gambar    |
| PATCH  | /products/{id}/stock           | Admin, Pekerja | stock                                                                                          | Ubah stok        |

## Customer dan Pekerja

| Method | URL                   | Akses | Parameter/Body                           | Fungsi           |
| ------ | --------------------- | ----- | ---------------------------------------- | ---------------- |
| GET    | /customers            | Admin | search, sort_by, sort_order, limit, page | Daftar customer  |
| GET    | /customers/options    | Admin | search                                   | Pilihan customer |
| GET    | /customers/{id}       | Admin | -                                        | Detail           |
| POST   | /customers            | Admin | name, phone                              | Tambah           |
| PUT    | /customers/{id}       | Admin | name, phone                              | Ubah             |
| DELETE | /customers/{id}       | Admin | -                                        | Hapus            |
| POST   | /customers/{id}/image | Admin | image (form-data)                        | Upload foto      |
| GET    | /employees            | Admin | search, sort_by, sort_order, limit, page | Daftar pekerja   |
| GET    | /employees/{id}       | Admin | -                                        | Detail           |
| POST   | /employees            | Admin | name, email, password                    | Tambah           |
| PUT    | /employees/{id}       | Admin | name, email, password                    | Ubah             |
| DELETE | /employees/{id}       | Admin | -                                        | Hapus            |

## Alamat, Pesanan, Dashboard

| Method | URL                       | Akses          | Parameter/Body                                                                 | Fungsi                      |
| ------ | ------------------------- | -------------- | ------------------------------------------------------------------------------ | --------------------------- |
| GET    | /addresses                | Customer       | -                                                                              | Daftar alamat               |
| GET    | /addresses/{id}           | Customer       | -                                                                              | Detail                      |
| POST   | /addresses                | Customer       | label, recipient_name, phone, address, city, province, postal_code, is_default | Tambah                      |
| PUT    | /addresses/{id}           | Customer       | sama seperti tambah                                                            | Ubah                        |
| DELETE | /addresses/{id}           | Customer       | -                                                                              | Hapus                       |
| GET    | /checkout-options         | Customer       | -                                                                              | Ekspedisi dan pembayaran    |
| GET    | /transactions             | Login          | search, status, customer_id, sort_by, sort_order, limit, page                  | Daftar (customer: miliknya) |
| GET    | /transactions/{id}        | Login          | -                                                                              | Detail                      |
| POST   | /transactions             | Customer       | address_id, courier, payment_method, items[]                                   | Buat pesanan                |
| POST   | /transactions/{id}/pay    | Customer       | -                                                                              | Bayar (dummy)               |
| POST   | /transactions/{id}/cancel | Customer       | -                                                                              | Batalkan                    |
| PATCH  | /transactions/{id}/status | Admin, Pekerja | status                                                                         | Ubah status                 |
| GET    | /dashboard                | Admin          | -                                                                              | Statistik                   |

## Contoh Response

Berhasil:

```json
{
    "success": true,
    "message": "Login successful",
    "data": {
        "token": "1|xxxx",
        "user": {
            "id": 1,
            "name": "Admin",
            "email": "admin@admin.com",
            "role": "admin"
        }
    }
}
```

Ditolak (403):

```json
{ "success": false, "message": "Forbidden", "errors": [] }
```

Validasi gagal (422):

```json
{
    "message": "The name field is required.",
    "errors": { "name": ["The name field is required."] }
}
```
