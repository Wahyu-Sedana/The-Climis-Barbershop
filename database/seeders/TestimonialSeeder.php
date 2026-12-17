<?php

namespace Database\Seeders;

use App\Models\Testimonial;
use Illuminate\Database\Seeder;

class TestimonialSeeder extends Seeder
{
    public function run(): void
    {
        $testimonials = [
            ['name' => 'Dimas Pratama', 'subtitle' => 'Mahasiswa', 'rating' => 5, 'content' => 'Reservasi online-nya ngebantu banget. Datang jam yang dipilih, langsung dicukur tanpa nunggu. Hasil skin fade-nya rapi parah.'],
            ['name' => 'Fajar Nugroho', 'subtitle' => 'Karyawan Swasta', 'rating' => 5, 'content' => 'Sudah langganan hampir setahun. Kapsternya teliti dan selalu nanya dulu mau model apa. Tempatnya juga bersih dan nyaman.'],
            ['name' => 'Rendi Saputra', 'subtitle' => 'Pelanggan sejak 2024', 'rating' => 5, 'content' => 'Haircut Premium worth it banget. Ada hot towel sama pijat kepala, keluar dari sini rasanya segar lagi.'],
            ['name' => 'Arif Hidayat', 'subtitle' => 'Wiraswasta', 'rating' => 4, 'content' => 'Pelayanan cepat dan ramah. Harga masih masuk akal untuk kualitas segini. Semoga parkirnya ditambah ya.'],
            ['name' => 'Bayu Setiawan', 'subtitle' => 'Mahasiswa', 'rating' => 5, 'content' => 'Coloring di sini hasilnya rata dan nggak bikin rambut kering. Mas Bima jago banget soal warna.'],
            ['name' => 'Yoga Permana', 'subtitle' => 'Content Creator', 'rating' => 5, 'content' => 'Suka sama vibe barbershop-nya. Pompadour dari Mas Andi tahan seharian, cocok buat yang sering shooting.'],
            ['name' => 'Ilham Ramadhan', 'subtitle' => 'Ayah dua anak', 'rating' => 5, 'content' => 'Bawa anak potong rambut di sini, kapsternya sabar banget. Anak saya jadi nggak takut lagi buat cukur.'],
            ['name' => 'Galih Kurniawan', 'subtitle' => 'Pegawai Bank', 'rating' => 4, 'content' => 'Sistem reservasinya praktis, tinggal pilih kapster dan jam. Cocok buat yang jadwalnya padat seperti saya.'],
            ['name' => 'Rizal Maulana', 'subtitle' => 'Pelanggan sejak 2023', 'rating' => 5, 'content' => 'Beard trim-nya presisi, garis jenggot jadi tegas dan rapi. Pakai hot towel juga jadi nggak perih.'],
            ['name' => 'Teguh Wibowo', 'subtitle' => 'Guru', 'rating' => 5, 'content' => 'Konsistensi hasilnya yang bikin balik terus. Mau ganti kapster pun hasilnya tetap bagus. Recommended!'],
        ];

        foreach ($testimonials as $testimonial) {
            Testimonial::updateOrCreate(['name' => $testimonial['name']], $testimonial);
        }
    }
}
