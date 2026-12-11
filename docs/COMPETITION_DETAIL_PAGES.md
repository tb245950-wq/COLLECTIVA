# Halaman detail kompetisi

Satu route publik dinamis `/competitions/{slug}` dipakai untuk empat identitas resmi:

- PLAITHON — Hackathon Competition
- PLAI FLAGHUNT — Capture The Flag Competition
- PLAI CLASH — Mobile Legends: Bang Bang
- PLAI SONIC — Band Competition

`Show.vue` memakai identitas visual bersama, ilustrasi SVG Phase 9.6, status pendaftaran dari resolver, ringkasan format, tanggal, persyaratan, jadwal, buku panduan jika file publik tersedia, dan kompetisi terkait. Preview kategori juga membuka detail dengan label pratinjau. Preview tidak membuat record kompetisi, tidak membuka pendaftaran, dan tidak mengekspos data draft.

Guidebook PLAITHON dan PLAI FLAGHUNT belum ada di workspace. Karena itu halaman memakai informasi terkonfirmasi dari model dan dokumentasi event, sementara subtema, equipment, assessment, FAQ, template, dan aturan yang hanya ada di PDF tetap menunggu sumber resmi.
