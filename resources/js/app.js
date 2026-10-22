import './bootstrap';

// Reverb + Echo hanya dipakai halaman yang membutuhkan antrian realtime.
// Diimpor di sini supaya bundle tunggal tetap sederhana; listener-nya sendiri
// berada di antrian.js dan tidak melakukan apa pun bila Echo tidak tersedia.
import './echo';
import './antrian';
