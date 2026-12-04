---
name: Baca skill dulu sebelum proses request
description: Sebelum menulis/mengubah kode, baca skill relevan di C:\xampp\htdocs\skills dan kutip prinsipnya
type: feedback
---

Sebelum memproses sebuah request (terutama yang menyentuh UI/desain, animasi, copywriting, kode, keamanan, atau dokumen), WAJIB membaca dulu skill yang relevan dari `C:\xampp\htdocs\skills`, baru kemudian memproses request tersebut.

**Why:** `C:\xampp\htdocs\skills` adalah direktori skill global (122 skill) dengan `AGENTS.md` sebagai router. Setiap skill berisi `SKILL.md` berisi standar/prinsip (mis. anti-slop UI, humanizer copywriting, karpathy-guidelines untuk edit kode, dll). Pengguna ingin hasil mengikuti standar itu, bukan asumsi AI. Konvensi di `AGENTS.md`/`PROMPT_GENERATOR_RULES.md` mewajibkan membaca skill sebelum menulis kode.

**How to apply:** Saat menerima request: cocokkan kata kunci ke peta klasifikasi di `skills\AGENTS.md`; pilih 2–3 skill paling relevan; baca `SKILL.md`-nya pakai read_file; kutip 2–3 poin prinsip kunci sebagai bukti sebelum mengubah kode. Skill yang sering relevan untuk proyek ini: desain/UI (`hallmark`, `impeccable`, `design-taste-frontend`, `antislop-ui`, `antislop-layoutmobile`), animasi (`animate`, `emil-design-eng`, `gsap-scrolltrigger`), copywriting (`antislop-copywriting`, `humanizer`), kode (`karpathy-guidelines`, `antislop-code`, `expert-code-reviewer`), keamanan (`bug-bounty`, `bug-remediation-architect`), dokumen (`pdf`, `docx`, `xlsx`), browser (`playwright`). Patuhi juga aturan dev-mode: saat `npm run dev` aktif, jangan jalankan `npm run build` (lihat memory feedback_dev_no_build).
